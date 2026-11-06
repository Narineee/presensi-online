<?php

namespace App\Console\Commands;

use App\Models\HariLibur;
use App\Models\Magang;
use App\Models\Presensi;
use App\Services\WebPushService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class KirimPengingatPresensiCommand extends Command
{
    /**
     * Nama dan tanda tangan perintah console.
     *
     * @var string
     */
    protected $signature = 'presensi:kirim-pengingat
                            {--force : Mengabaikan hari libur dan akhir pekan}
                            {--user= : ID pengguna magang spesifik untuk uji coba}';

    /**
     * Deskripsi perintah console.
     *
     * @var string
     */
    protected $description = 'Mengirimkan notifikasi Web Push pengingat presensi masuk kepada peserta magang yang belum absen';

    /**
     * Jalankan perintah console.
     */
    public function handle(WebPushService $webPush): int
    {
        if (! $webPush->isConfigured()) {
            $this->warn('Web Push VAPID belum dikonfigurasi. Silakan periksa kunci VAPID di .env.');

            return self::FAILURE;
        }

        $today = Carbon::today();

        // 1. Cek apakah hari ini hari libur atau akhir pekan (kecuali jika flag --force diaktifkan)
        if (! $this->option('force')) {
            if ($today->isWeekend() || HariLibur::isLibur($today)) {
                $this->info('Hari ini ('.$today->translatedFormat('l, d M Y').') adalah hari libur / akhir pekan. Pengingat tidak dikirim.');

                return self::SUCCESS;
            }
        }

        // 2. Ambil seluruh peserta magang aktif yang memiliki langganan Web Push aktif
        $query = Magang::query()
            ->where('status', 'aktif')
            ->where('diaktifkan_oleh_admin', true)
            ->whereHas('pengguna', function ($q) {
                $q->where('is_active', true)
                    ->whereHas('pushSubscriptions');
            })
            ->with(['pengguna.pushSubscriptions', 'divisi']);

        if ($userId = $this->option('user')) {
            $query->where('pengguna_id', $userId);
        }

        $magangList = $query->get();

        if ($magangList->isEmpty()) {
            $this->info('Tidak ada peserta magang aktif dengan notifikasi browser (Web Push) yang terdaftar.');

            return self::SUCCESS;
        }

        $waktuSekarang = Carbon::now()->translatedFormat('H:i');
        $terkirim = 0;
        $dilewati = 0;

        foreach ($magangList as $magang) {
            // Cek apakah peserta sudah memiliki presensi (hadir, izin, sakit, cuti) hari ini
            $presensi = Presensi::where('pengguna_id', $magang->pengguna_id)
                ->whereDate('tanggal', $today->toDateString())
                ->first();

            if ($presensi && ($presensi->jam_masuk || in_array($presensi->status, ['sakit', 'izin', 'cuti']))) {
                $dilewati++;

                continue;
            }

            $nama = $magang->nama_lengkap ?? $magang->pengguna->username;
            $divisi = $magang->divisi->nama_divisi ?? 'Dinas';

            $result = $webPush->notifyUser(
                $magang->pengguna,
                '⏰ Pengingat Presensi Masuk',
                "Halo {$nama} ({$divisi}), waktu menunjukkan pukul {$waktuSekarang}. Mohon lakukan presensi masuk sebelum batas waktu berakhir. Semangat! 💪",
                route('presensi.masuk.form')
            );

            if ($result['sent'] > 0) {
                $terkirim++;
                $this->line("  ✓ Terkirim ke {$nama} ({$result['sent']} perangkat)");
            } else {
                $this->error("  ✗ Gagal kirim ke {$nama}");
            }
        }

        $this->info("Selesai. Terkirim: {$terkirim}, Dilewati (sudah absen): {$dilewati}.");

        return self::SUCCESS;
    }
}
