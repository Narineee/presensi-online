<?php

namespace App\Http\Controllers\Pembimbing;

use App\Http\Controllers\Controller;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Services\WebPushService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class PengajuanIzinValidasiController extends Controller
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
     * Menampilkan daftar permohonan izin/sakit anak magang binaan untuk diproses.
     */
    public function index(Request $request)
    {
        $pembimbing = Auth::user()->pembimbing;
        $magangList = $pembimbing
            ? $pembimbing->getSupervisedMagangQuery()->with('divisi')->orderBy('nama_lengkap', 'asc')->get()
            : collect();

        $supervisedIds = $this->getSupervisedUserIds();

        $query = PengajuanIzin::whereIn('pengguna_id', $supervisedIds)
            ->with(['pengguna.magang.divisi', 'validator.pembimbing']);

        if ($pembimbing) {
            $pembimbing->applyPeriodConstraint($query, 'pengajuan_izin.tanggal_mulai', 'pengajuan_izin.pengguna_id');
        }

        // Filter peserta magang tertentu
        if ($request->filled('magang_id')) {
            $selectedMagang = $magangList->firstWhere('id', (int) $request->magang_id);
            if ($selectedMagang && $selectedMagang->pengguna_id) {
                $query->where('pengguna_id', $selectedMagang->pengguna_id);
            }
        }

        // Filter pencarian nama / no induk peserta
        if ($request->filled('q')) {
            $keyword = '%'.$request->q.'%';
            $query->whereHas('pengguna.magang', function ($q) use ($keyword) {
                $q->where('nama_lengkap', 'like', $keyword)
                    ->orWhere('no_induk', 'like', $keyword);
            });
        }

        // Filter rentang tanggal
        if ($request->filled('tanggal_mulai')) {
            $query->where('tanggal_selesai', '>=', $request->tanggal_mulai);
        }
        if ($request->filled('tanggal_akhir')) {
            $query->where('tanggal_mulai', '<=', $request->tanggal_akhir);
        }

        // Filter jenis izin
        if ($request->filled('jenis_izin')) {
            $query->where('jenis_izin', $request->jenis_izin);
        }

        $status = $request->input('status_approval', $request->input('status'));

        $menunggu = collect();
        if (! $status || $status === 'pending') {
            $menunggu = (clone $query)->where('status_approval', 'pending')
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->get();
        }

        $keputusanQuery = clone $query;
        // Riwayat validasi izin hanya menampilkan keputusan yang dibuat oleh pembimbing yang sedang login
        $keputusanQuery->where('validated_by', Auth::id());
        if ($status === 'disetujui' || $status === 'ditolak') {
            $keputusanQuery->where('status_approval', $status);
        } elseif ($status === 'pending') {
            $keputusanQuery->whereRaw('1 = 0');
        } else {
            $keputusanQuery->whereIn('status_approval', ['disetujui', 'ditolak']);
        }

        $keputusan = $keputusanQuery
            ->orderBy('validated_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('pembimbing.izin.index', compact('menunggu', 'keputusan', 'magangList'));
    }

    /**
     * Memproses keputusan persetujuan (Setujui / Tolak) permohonan izin/sakit.
     */
    public function validasi(Request $request, $id)
    {
        $pembimbing = Auth::user()->pembimbing;
        abort_if(! $pembimbing, 403, 'Akses khusus pembimbing lapangan.');

        $query = PengajuanIzin::where('id', $id);
        $pembimbing->applyPeriodConstraint($query, 'pengajuan_izin.tanggal_mulai', 'pengajuan_izin.pengguna_id');

        $izin = $query->firstOrFail();

        $request->validate([
            'status_approval' => 'required|in:disetujui,ditolak',
            'catatan_penolakan' => 'nullable|string|max:500',
        ], [
            'status_approval.required' => 'Keputusan validasi wajib ditentukan.',
            'catatan_penolakan.max' => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        $updateData = [
            'status_approval' => $request->status_approval,
            'validated_by' => Auth::id(),
            'validated_at' => Carbon::now(),
            'catatan_penolakan' => ($request->status_approval === 'ditolak') ? $request->catatan_penolakan : null,
        ];

        $izin->update($updateData);

        // Integrasi Otomatis ke Presensi jika Disetujui:
        // Setiap hari pada rentang tanggal mulai s/d selesai otomatis tercatat di tabel presensi
        if ($request->status_approval === 'disetujui') {
            $current = Carbon::parse($izin->tanggal_mulai);
            $end = Carbon::parse($izin->tanggal_selesai);

            $namaPembimbing = Auth::user()->pembimbing->nama_lengkap ?? Auth::user()->username;

            while ($current->lte($end)) {
                Presensi::updateOrCreate(
                    [
                        'pengguna_id' => $izin->pengguna_id,
                        'tanggal' => $current->toDateString(),
                    ],
                    [
                        'status' => $izin->jenis_izin, // 'sakit', 'izin', atau 'cuti'
                        'mode_kerja' => 'onsite',
                        'keterangan' => 'Permohonan '.ucfirst($izin->jenis_izin).' disetujui oleh '.$namaPembimbing.' ('.$izin->alasan.')',
                    ]
                );
                $current->addDay();
            }
        }

        // Notifikasi Web Push ke Magang atas Keputusan Validasi Izin
        try {
            $webPush = app(WebPushService::class);
            if ($webPush->isConfigured()) {
                $statusText = ($request->status_approval === 'disetujui') ? 'DISETUJUI ✅' : 'DITOLAK ❌';
                $jenis = ucfirst($izin->jenis_izin);
                $tglMulai = Carbon::parse($izin->tanggal_mulai)->translatedFormat('d M Y');
                $tglSelesai = Carbon::parse($izin->tanggal_selesai)->translatedFormat('d M Y');

                $body = "Permohonan {$jenis} ({$tglMulai} s/d {$tglSelesai}) telah: {$statusText}";
                if ($request->status_approval === 'ditolak' && ! empty($request->catatan_penolakan)) {
                    $body .= ". Catatan: {$request->catatan_penolakan}";
                }

                $webPush->notifyUser(
                    $izin->pengguna,
                    "🔔 Status Pengajuan {$jenis}",
                    $body,
                    route('izin.index')
                );
            }
        } catch (Throwable $e) {
            Log::warning('Gagal kirim Web Push validasi izin: '.$e->getMessage());
        }

        $pesan = ($request->status_approval === 'disetujui')
            ? 'Permohonan '.ucfirst($izin->jenis_izin).' berhasil disetujui dan otomatis sinkron ke presensi!'
            : 'Permohonan '.ucfirst($izin->jenis_izin).' telah ditolak.';

        return redirect()->back()->with('success', $pesan);
    }
}
