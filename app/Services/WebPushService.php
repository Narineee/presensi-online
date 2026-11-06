<?php

namespace App\Services;

use App\Models\Pembimbing;
use App\Models\Pengguna;
use App\Models\PushSubscription;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

class WebPushService
{
    /**
     * Konfigurasi VAPID untuk Web Push.
     *
     * @var array{subject: string, publicKey: ?string, privateKey: ?string}
     */
    protected array $vapid = [];

    public function __construct()
    {
        $this->ensureOpenSSLConfigured();

        $this->vapid = [
            'subject' => config('webpush.vapid.subject', 'mailto:admin@presensi.local'),
            'publicKey' => config('webpush.vapid.public_key'),
            'privateKey' => config('webpush.vapid.private_key'),
        ];
    }

    /**
     * Memastikan konfigurasi OpenSSL aktif pada environment Windows (khususnya Laragon).
     */
    protected function ensureOpenSSLConfigured(): void
    {
        if (! getenv('OPENSSL_CONF') && strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $candidates = [
                'D:/laragon/bin/php/php-8.3.31-nts-Win32-vs16-x64/extras/ssl/openssl.cnf',
                'C:/laragon/bin/php/php-8.3.31-nts-Win32-vs16-x64/extras/ssl/openssl.cnf',
            ];
            foreach ($candidates as $cand) {
                if (file_exists($cand)) {
                    putenv('OPENSSL_CONF='.$cand);
                    break;
                }
            }
        }
    }

    /**
     * Cek apakah konfigurasi kunci VAPID sudah terisi lengkap.
     */
    public function isConfigured(): bool
    {
        return ! empty($this->vapid['publicKey']) && ! empty($this->vapid['privateKey']);
    }

    /**
     * Mendapatkan VAPID Public Key untuk dikirim ke frontend browser.
     */
    public function getPublicKey(): ?string
    {
        return $this->vapid['publicKey'];
    }

    /**
     * Mengirim notifikasi ke akun Pengguna (berdasarkan seluruh device push_subscriptions miliknya).
     *
     * @return array{total: int, sent: int, failed: int}
     */
    public function notifyUser(
        Pengguna|int|null $pengguna,
        string $title,
        string $body,
        ?string $url = null,
        ?string $icon = null
    ): array {
        if (! $this->isConfigured()) {
            return ['total' => 0, 'sent' => 0, 'failed' => 0];
        }

        if (is_numeric($pengguna)) {
            $pengguna = Pengguna::find($pengguna);
        }

        if (! $pengguna) {
            return ['total' => 0, 'sent' => 0, 'failed' => 0];
        }

        $subscriptions = $pengguna->pushSubscriptions;
        if ($subscriptions->isEmpty()) {
            return ['total' => 0, 'sent' => 0, 'failed' => 0];
        }

        $payload = json_encode([
            'title' => $title,
            'body' => $body,
            'icon' => $icon ?: asset('images/logo-kalsel.png'),
            'badge' => asset('images/logo-kalsel.png'),
            'data' => [
                'url' => $url ?: url('/'),
                'timestamp' => now()->timestamp,
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return $this->sendToSubscriptions($subscriptions, $payload);
    }

    /**
     * Mengirim notifikasi ke akun Pembimbing.
     *
     * @return array{total: int, sent: int, failed: int}
     */
    public function notifyPembimbing(
        Pembimbing|int|null $pembimbing,
        string $title,
        string $body,
        ?string $url = null
    ): array {
        if (is_numeric($pembimbing)) {
            $pembimbing = Pembimbing::with('pengguna')->find($pembimbing);
        }

        if (! $pembimbing || ! $pembimbing->pengguna) {
            return ['total' => 0, 'sent' => 0, 'failed' => 0];
        }

        return $this->notifyUser($pembimbing->pengguna, $title, $body, $url);
    }

    /**
     * Mengirim payload ke koleksi PushSubscription dan membersihkan subscription yang sudah kedaluwarsa.
     *
     * @param  Collection<int, PushSubscription>  $subscriptions
     * @return array{total: int, sent: int, failed: int}
     */
    protected function sendToSubscriptions($subscriptions, string $payload): array
    {
        $sentCount = 0;
        $failedCount = 0;

        try {
            $webPush = new WebPush([
                'VAPID' => [
                    'subject' => $this->vapid['subject'],
                    'publicKey' => $this->vapid['publicKey'],
                    'privateKey' => $this->vapid['privateKey'],
                ],
            ]);

            $subMap = [];

            foreach ($subscriptions as $sub) {
                if (empty($sub->endpoint) || empty($sub->public_key) || empty($sub->auth_token)) {
                    continue;
                }

                $webPushSub = Subscription::create([
                    'endpoint' => $sub->endpoint,
                    'publicKey' => $sub->public_key,
                    'authToken' => $sub->auth_token,
                    'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
                ]);

                $webPush->queueNotification($webPushSub, $payload);
                $subMap[$sub->endpoint] = $sub;
            }

            foreach ($webPush->flush() as $report) {
                $endpoint = $report->getRequest()->getUri()->__toString();
                $subscriptionModel = $subMap[$endpoint] ?? null;

                if ($report->isSuccess()) {
                    $sentCount++;
                } else {
                    $failedCount++;
                    Log::warning('Web Push gagal terkirim', [
                        'endpoint' => substr($endpoint, 0, 50).'...',
                        'reason' => $report->getReason(),
                        'is_expired' => $report->isSubscriptionExpired(),
                    ]);

                    // Jika token browser sudah tidak berlaku (404/410), hapus dari database
                    if ($report->isSubscriptionExpired() && $subscriptionModel) {
                        $subscriptionModel->delete();
                    }
                }
            }
        } catch (Throwable $e) {
            Log::error('Terjadi pengecualian pada WebPushService: '.$e->getMessage());
        }

        return [
            'total' => count($subscriptions),
            'sent' => $sentCount,
            'failed' => $failedCount,
        ];
    }
}
