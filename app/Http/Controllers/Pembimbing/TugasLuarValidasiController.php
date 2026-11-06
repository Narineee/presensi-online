<?php

namespace App\Http\Controllers\Pembimbing;

use App\Http\Controllers\Controller;
use App\Models\PengajuanTugasLuar;
use App\Models\Presensi;
use App\Services\WebPushService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class TugasLuarValidasiController extends Controller
{
    /**
     * Mendapatkan daftar ID akun anak magang binaan.
     */
    private function getSupervisedUserIds()
    {
        $pembimbing = Auth::user()->pembimbing;
        if (! $pembimbing) {
            return collect();
        }

        return $pembimbing->getSupervisedMagangQuery()->pluck('pengguna_id');
    }

    /**
     * Menampilkan daftar permohonan Tugas Luar anak magang binaan untuk diproses.
     */
    public function index(Request $request)
    {
        $pembimbing = Auth::user()->pembimbing;
        $magangList = $pembimbing
            ? $pembimbing->getSupervisedMagangQuery()->with('divisi')->orderBy('nama_lengkap', 'asc')->get()
            : collect();

        $supervisedIds = $this->getSupervisedUserIds();

        $query = PengajuanTugasLuar::whereIn('pengguna_id', $supervisedIds)
            ->with(['pengguna.magang.divisi', 'presensi', 'validator.pembimbing']);

        if ($pembimbing) {
            $pembimbing->applyPeriodConstraint($query, 'pengajuan_tugas_luar.tanggal', 'pengajuan_tugas_luar.pengguna_id');
        }

        // Filter peserta magang tertentu
        if ($request->filled('magang_id')) {
            $selectedMagang = $magangList->firstWhere('id', (int) $request->magang_id);
            if ($selectedMagang && $selectedMagang->pengguna_id) {
                $query->where('pengguna_id', $selectedMagang->pengguna_id);
            }
        }

        // Filter pencarian nama / no induk / keperluan / tujuan
        if ($request->filled('q')) {
            $keyword = '%'.$request->q.'%';
            $query->where(function ($q) use ($keyword) {
                $q->where('tujuan', 'like', $keyword)
                    ->orWhere('keperluan', 'like', $keyword)
                    ->orWhereHas('pengguna.magang', function ($m) use ($keyword) {
                        $m->where('nama_lengkap', 'like', $keyword)
                            ->orWhere('no_induk', 'like', $keyword);
                    });
            });
        }

        // Filter tanggal tunggal atau rentang tanggal
        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal', $request->tanggal);
        }
        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('tanggal', '>=', $request->tanggal_mulai);
        }
        if ($request->filled('tanggal_akhir')) {
            $query->whereDate('tanggal', '<=', $request->tanggal_akhir);
        }

        $status = $request->input('status_verifikasi', $request->input('status'));

        $menunggu = collect();
        if (! $status || $status === 'menunggu') {
            $menunggu = (clone $query)->where('status_verifikasi', 'menunggu')
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->get();
        }

        $keputusanQuery = clone $query;
        // Riwayat validasi tugas luar hanya menampilkan keputusan yang dibuat oleh pembimbing yang sedang login
        $keputusanQuery->where('verified_by', Auth::id());
        if ($status === 'disetujui' || $status === 'ditolak') {
            $keputusanQuery->where('status_verifikasi', $status);
        } elseif ($status === 'menunggu') {
            $keputusanQuery->whereRaw('1 = 0');
        } else {
            $keputusanQuery->whereIn('status_verifikasi', ['disetujui', 'ditolak']);
        }

        $keputusan = $keputusanQuery
            ->orderBy('verified_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('pembimbing.tugas-luar.index', compact('menunggu', 'keputusan', 'magangList'));
    }

    /**
     * Memproses keputusan verifikasi (Setujui / Tolak) permohonan Tugas Luar.
     */
    public function validasi(Request $request, $id)
    {
        $pembimbing = Auth::user()->pembimbing;
        abort_if(! $pembimbing, 403, 'Akses khusus pembimbing lapangan.');

        $query = PengajuanTugasLuar::where('id', $id);
        $pembimbing->applyPeriodConstraint($query, 'pengajuan_tugas_luar.tanggal', 'pengajuan_tugas_luar.pengguna_id');

        $tugasLuar = $query->firstOrFail();

        $request->validate([
            'status_verifikasi' => 'required|in:disetujui,ditolak',
            'catatan_pembimbing' => 'nullable|string|max:500',
        ], [
            'status_verifikasi.required' => 'Pilih keputusan verifikasi (Setujui atau Tolak).',
            'status_verifikasi.in' => 'Status verifikasi tidak valid.',
            'catatan_pembimbing.max' => 'Catatan maksimal 500 karakter.',
        ]);

        $tugasLuar->update([
            'status_verifikasi' => $request->status_verifikasi,
            'catatan_pembimbing' => $request->catatan_pembimbing,
            'verified_by' => Auth::id(),
            'verified_at' => Carbon::now(),
        ]);

        $namaPembimbing = Auth::user()->pembimbing->nama_lengkap ?? Auth::user()->username;
        $tglMulai = $tugasLuar->tanggal_mulai ? Carbon::parse($tugasLuar->tanggal_mulai) : Carbon::parse($tugasLuar->tanggal);
        $tglSelesai = $tugasLuar->tanggal_selesai ? Carbon::parse($tugasLuar->tanggal_selesai) : Carbon::parse($tugasLuar->tanggal);

        // Jika disetujui, sinkronisasi otomatis ke presensi hari tersebut
        if ($request->status_verifikasi === 'disetujui') {
            $infoTugasLuar = 'Tugas Luar ('.$tugasLuar->tujuan.') disetujui oleh '.$namaPembimbing;
            $formatTime = fn (?string $t, string $default) => $t ? (strlen($t) === 5 ? $t.':00' : $t) : $default;
            $waktuMasukTL = $formatTime($tugasLuar->waktu_mulai, $tugasLuar->created_at ? $tugasLuar->created_at->format('H:i:s') : '08:00:00');
            $waktuPulangTL = $formatTime($tugasLuar->waktu_selesai, '16:00:00');

            $lastPresensi = null;
            $currentDate = $tglMulai->copy();
            while ($currentDate->lte($tglSelesai)) {
                if (! $currentDate->isWeekend()) {
                    $dateStr = $currentDate->toDateString();
                    $presensi = Presensi::where('pengguna_id', $tugasLuar->pengguna_id)
                        ->whereDate('tanggal', $dateStr)
                        ->first();

                    if ($presensi) {
                        // Skenario: Presensi sudah ada (misal sudah absen masuk pagi)
                        $keteranganUpdate = $presensi->keterangan;
                        if (! str_contains($keteranganUpdate ?? '', 'disetujui')) {
                            $keteranganUpdate = $keteranganUpdate
                                ? rtrim($keteranganUpdate).' | '.$infoTugasLuar
                                : $infoTugasLuar;
                        }

                        $jamKeluarSync = $presensi->jam_keluar;
                        if (! $jamKeluarSync) {
                            $jamKeluarSync = ($presensi->jam_masuk && $presensi->jam_masuk !== $waktuMasukTL)
                                ? $waktuMasukTL
                                : $waktuPulangTL;
                        }

                        $presensi->update([
                            'status' => 'hadir',
                            'mode_kerja' => 'tugas_luar',
                            'jam_masuk' => $presensi->jam_masuk ?: $waktuMasukTL,
                            'jam_keluar' => $jamKeluarSync,
                            'keterangan' => $keteranganUpdate,
                        ]);
                    } else {
                        // Jika belum ada record presensi, buat record baru yang telah disetujui
                        $presensi = Presensi::create([
                            'pengguna_id' => $tugasLuar->pengguna_id,
                            'tanggal' => $dateStr,
                            'jam_masuk' => $waktuMasukTL,
                            'jam_keluar' => $waktuPulangTL,
                            'status' => 'hadir',
                            'mode_kerja' => 'tugas_luar',
                            'keterangan' => $infoTugasLuar,
                        ]);
                    }
                    $lastPresensi = $presensi;
                }
                $currentDate->addDay();
            }

            // Pastikan relasi presensi_id tersambung
            if ($lastPresensi) {
                $tugasLuar->update([
                    'presensi_id' => $lastPresensi->id,
                ]);
            }
        } else {
            // Jika ditolak:
            // Cari presensi terkait (via presensi_id atau dalam rentang tanggal)
            $relatedPresensis = Presensi::where('pengguna_id', $tugasLuar->pengguna_id)
                ->where(function ($q) use ($tugasLuar, $tglMulai, $tglSelesai) {
                    if ($tugasLuar->presensi_id) {
                        $q->where('id', $tugasLuar->presensi_id);
                    }
                    $q->orWhereBetween('tanggal', [$tglMulai->toDateString(), $tglSelesai->toDateString()]);
                })
                ->get();

            foreach ($relatedPresensis as $presensi) {
                $hasRealMasuk = ! empty($presensi->foto_masuk) || ! empty($presensi->lokasi_masuk) || ! empty($presensi->face_distance_masuk);

                if (! $hasRealMasuk) {
                    // Jika peserta belum pernah presensi masuk nyata (dibuat otomatis oleh TL), hapus record presensi
                    $presensi->delete();
                } else {
                    // Jika peserta memang sudah presensi masuk pagi secara nyata:
                    // Kembalikan mode_kerja ke onsite dan reset jam_keluar jika belum presensi pulang nyata
                    $updateData = [];
                    if ($presensi->mode_kerja === 'tugas_luar') {
                        $updateData['mode_kerja'] = 'onsite';
                    }
                    if (empty($presensi->foto_keluar)) {
                        $updateData['jam_keluar'] = null;
                    }
                    if ($presensi->keterangan) {
                        $cleaned = preg_replace('/(\|?\s*Tugas Luar[^\n|]*)/i', '', $presensi->keterangan);
                        $cleaned = trim($cleaned, " | \t\n\r\0\x0B");
                        $updateData['keterangan'] = $cleaned ?: null;
                    }
                    if (! empty($updateData)) {
                        $presensi->update($updateData);
                    }
                }
            }

            $tugasLuar->update([
                'presensi_id' => null,
            ]);
        }

        // Notifikasi Web Push ke Magang atas Keputusan Validasi Tugas Luar
        try {
            $webPush = app(WebPushService::class);
            if ($webPush->isConfigured()) {
                $statusText = ($request->status_verifikasi === 'disetujui') ? 'DISETUJUI ✅' : 'DITOLAK ❌';
                $body = "Pengajuan tugas luar ke {$tugasLuar->tujuan} telah: {$statusText}";
                if ($request->status_verifikasi === 'ditolak' && ! empty($request->catatan_pembimbing)) {
                    $body .= ". Catatan: {$request->catatan_pembimbing}";
                }

                $webPush->notifyUser(
                    $tugasLuar->pengguna,
                    '🔔 Status Pengajuan Tugas Luar',
                    $body,
                    route('presensi.index')
                );
            }
        } catch (Throwable $e) {
            Log::warning('Gagal kirim Web Push validasi tugas luar: '.$e->getMessage());
        }

        $pesan = ($request->status_verifikasi === 'disetujui')
            ? 'Pengajuan Tugas Luar berhasil disetujui dan otomatis sinkron ke presensi!'
            : 'Pengajuan Tugas Luar telah ditolak.';

        return redirect()->back()->with('success', $pesan);
    }
}
