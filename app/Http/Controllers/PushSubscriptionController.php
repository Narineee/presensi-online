<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Services\WebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PushSubscriptionController extends Controller
{
    /**
     * Mengembalikan VAPID Public Key untuk pendaftaran Service Worker browser.
     */
    public function vapidPublicKey(WebPushService $webPush): JsonResponse
    {
        return response()->json([
            'publicKey' => $webPush->getPublicKey(),
        ]);
    }

    /**
     * Mengecek status apakah akun pengguna saat ini memiliki langganan notifikasi aktif.
     */
    public function status(Request $request): JsonResponse
    {
        $user = Auth::user();
        $count = $user ? $user->pushSubscriptions()->count() : 0;

        return response()->json([
            'subscribed' => $count > 0,
            'devices_count' => $count,
        ]);
    }

    /**
     * Menyimpan atau memperbarui langganan push dari browser pengguna.
     */
    public function subscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => 'required|string',
            'keys.p256dh' => 'required|string',
            'keys.auth' => 'required|string',
            'contentEncoding' => 'nullable|string',
        ]);

        $endpointHash = hash('sha256', $validated['endpoint']);

        $subscription = PushSubscription::updateOrCreate(
            [
                'pengguna_id' => Auth::id(),
                'endpoint_hash' => $endpointHash,
            ],
            [
                'endpoint' => $validated['endpoint'],
                'public_key' => $validated['keys']['p256dh'],
                'auth_token' => $validated['keys']['auth'],
                'content_encoding' => $validated['contentEncoding'] ?? 'aes128gcm',
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Perangkat browser berhasil didaftarkan untuk notifikasi web!',
            'subscription_id' => $subscription->id,
        ]);
    }

    /**
     * Menghapus langganan push (pengguna mematikan notifikasi di perangkat ini).
     */
    public function unsubscribe(Request $request): JsonResponse
    {
        $request->validate([
            'endpoint' => 'required|string',
        ]);

        $endpointHash = hash('sha256', $request->endpoint);

        PushSubscription::where('pengguna_id', Auth::id())
            ->where('endpoint_hash', $endpointHash)
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi browser untuk perangkat ini telah dinonaktifkan.',
        ]);
    }

    /**
     * Mengirimkan notifikasi tes ke akun pengguna yang sedang login.
     */
    public function testNotification(WebPushService $webPush): JsonResponse
    {
        $user = Auth::user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesi login tidak valid.'], 401);
        }

        $subscriptionsCount = $user->pushSubscriptions()->count();
        if ($subscriptionsCount === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Perangkat ini belum mengaktifkan izin notifikasi browser.',
            ], 422);
        }

        $result = $webPush->notifyUser(
            $user,
            '🔔 Uji Coba Web Push Berhasil!',
            'Notifikasi browser Anda berhasil terhubung dengan sistem Presensi Digital.',
            route('profil.edit')
        );

        if ($result['sent'] > 0) {
            return response()->json([
                'success' => true,
                'message' => 'Pesan uji coba berhasil dikirim ke perangkat browser Anda!',
                'stats' => $result,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Gagal mengirimkan pesan uji coba ke browser. Pastikan browser tidak memblokir notifikasi.',
            'stats' => $result,
        ], 500);
    }
}
