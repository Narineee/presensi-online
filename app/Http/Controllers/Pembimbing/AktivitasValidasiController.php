<?php

namespace App\Http\Controllers\Pembimbing;

use App\Http\Controllers\Controller;
use App\Models\Aktivitas;
use App\Models\Divisi;
use App\Models\Pengaturan;
use App\Services\PdfService;
use App\Services\WebPushService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class AktivitasValidasiController extends Controller
{
    public function __construct(
        private PdfService $pdfService
    ) {}

    /**
     * Mendapatkan daftar ID akun pengguna magang yang dibimbing oleh pembimbing yang sedang login.
     */
    private function getSupervisedUserIds()
    {
        $pembimbing = Auth::user()->pembimbing;
        if (! $pembimbing) {
            return collect();
        }

        return $pembimbing->magang()->pluck('pengguna_id');
    }

    /**
     * Menampilkan daftar aktivitas anak magang yang perlu divalidasi pembimbing.
     */
    public function index(Request $request)
    {
        $pembimbing = Auth::user()->pembimbing;
        if (! $pembimbing) {
            return redirect()->route('pembimbing.dashboard')->with('error', 'Profil pembimbing tidak ditemukan.');
        }

        $query = Aktivitas::query()
            ->with(['pengguna.magang.divisi', 'details.rencanaKerja', 'pekerjaan', 'validator.pembimbing']);

        // Batasi aktivitas hanya pada tanggal saat peserta dibina oleh pembimbing ini (sesuai periode unit)
        $pembimbing->applyPeriodConstraint($query, 'aktivitas.tanggal', 'aktivitas.pengguna_id');

        // Filter pencarian nama / no induk
        if ($request->filled('q')) {
            $keyword = '%'.$request->q.'%';
            $query->whereHas('pengguna.magang', function ($q) use ($keyword) {
                $q->where('nama_lengkap', 'like', $keyword)
                    ->orWhere('no_induk', 'like', $keyword);
            });
        }

        // Filter pekerjaan
        if ($request->filled('pekerjaan_id')) {
            $query->where('pekerjaan_id', $request->pekerjaan_id);
        }

        // Filter peserta magang tertentu
        if ($request->filled('magang_id')) {
            $magangId = $request->magang_id;
            $query->whereHas('pengguna.magang', function ($q) use ($magangId) {
                $q->where('id', $magangId);
            });
        }

        // Filter tanggal tunggal atau rentang tanggal
        if ($request->filled('tanggal')) {
            $query->where('tanggal', $request->tanggal);
        }
        if ($request->filled('tanggal_mulai')) {
            $query->where('tanggal', '>=', $request->tanggal_mulai);
        }
        if ($request->filled('tanggal_akhir')) {
            $query->where('tanggal', '<=', $request->tanggal_akhir);
        }

        $status = $request->input('status');

        $menunggu = collect();
        if (! $status || $status === 'pending') {
            $menunggu = (clone $query)->where('status', 'pending')
                ->orderBy('tanggal', 'desc')
                ->orderBy('id', 'desc')
                ->get();
        }

        $keputusanQuery = clone $query;
        // Riwayat validasi hanya menampilkan keputusan yang dibuat oleh pembimbing yang sedang login
        $keputusanQuery->where('validated_by', Auth::id());
        if ($status === 'approve' || $status === 'revisi') {
            $keputusanQuery->where('status', $status);
        } elseif ($status === 'pending') {
            $keputusanQuery->whereRaw('1 = 0');
        } else {
            $keputusanQuery->whereIn('status', ['approve', 'revisi']);
        }

        $keputusan = $keputusanQuery
            ->orderBy('validated_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        $magangList = $pembimbing->getSupervisedMagangQuery()
            ->with('divisi')
            ->orderBy('nama_lengkap', 'asc')
            ->get();

        return view('pembimbing.aktivitas.index', compact('menunggu', 'keputusan', 'magangList'));
    }

    /**
     * Memproses validasi (Setujui / Minta Revisi) terhadap aktivitas yang diajukan.
     */
    public function validasi(Request $request, $id)
    {
        $pembimbing = Auth::user()->pembimbing;
        if (! $pembimbing) {
            abort(403, 'Profil pembimbing tidak ditemukan.');
        }

        $query = Aktivitas::where('id', $id)->with(['pekerjaan', 'pengguna.magang', 'details.rencanaKerja']);
        $pembimbing->applyPeriodConstraint($query, 'aktivitas.tanggal', 'aktivitas.pengguna_id');

        $aktivitas = $query->firstOrFail();

        $rules = [
            'status' => 'required|in:approve,revisi',
            'catatan_validasi' => 'required_if:status,revisi|nullable|string|max:500',
        ];

        // Jika pekerjaan bertipe proyek dan disetujui, pembimbing wajib/dapat menentukan progres baru
        $isProyek = $aktivitas->pekerjaan && $aktivitas->pekerjaan->isProyek();
        if ($isProyek && $request->status === 'approve') {
            $rules['progress'] = 'required|integer|min:0|max:100';
        }

        $request->validate($rules, [
            'status.required' => 'Keputusan validasi wajib dipilih.',
            'catatan_validasi.required_if' => 'Catatan revisi wajib diisi jika meminta revisi kepada peserta.',
            'catatan_validasi.max' => 'Catatan maksimal 500 karakter.',
            'progress.required' => 'Progres capaian pekerjaan proyek wajib ditentukan.',
            'progress.integer' => 'Progres harus berupa angka bulat 0 - 100.',
            'progress.min' => 'Progres minimal 0%.',
            'progress.max' => 'Progres maksimal 100%.',
        ]);

        $updateData = [
            'status' => $request->status,
            'catatan_validasi' => $request->catatan_validasi,
            'validated_by' => Auth::id(),
            'validated_at' => Carbon::now(),
        ];

        // Jika disetujui dan merupakan pekerjaan proyek, perbarui progress pekerjaan
        if ($request->status === 'approve') {
            if ($isProyek) {
                $newProgress = (int) $request->progress;
                $updateData['progress'] = $newProgress;

                $pekerjaan = $aktivitas->pekerjaan;
                $pekerjaanUpdate = ['progress' => $newProgress];
                if ($newProgress >= 100) {
                    $pekerjaanUpdate['status'] = 'selesai';
                }
                $pekerjaan->update($pekerjaanUpdate);
            }
        }

        $aktivitas->update($updateData);

        // Notifikasi Web Push ke Magang jika Aktivitas Ditolak / Diminta Revisi
        if ($request->status === 'revisi') {
            try {
                $webPush = app(WebPushService::class);
                if ($webPush->isConfigured()) {
                    $tglAktivitas = Carbon::parse($aktivitas->tanggal)->translatedFormat('d F Y');
                    $catatan = ! empty($request->catatan_validasi) ? ': '.$request->catatan_validasi : '.';
                    $webPush->notifyUser(
                        $aktivitas->pengguna,
                        '⚠️ Aktivitas Perlu Perbaikan',
                        "Laporan aktivitas harian tanggal {$tglAktivitas} diminta perbaikan{$catatan}",
                        route('aktivitas.index')
                    );
                }
            } catch (Throwable $e) {
                Log::warning('Gagal kirim Web Push revisi aktivitas: '.$e->getMessage());
            }
        }

        $pesan = ($request->status === 'approve')
            ? 'Aktivitas berhasil disetujui (Approved)!'
            : 'Aktivitas dikembalikan ke peserta dengan status Permintaan Revisi.';

        return redirect()->back()->with('success', $pesan);
    }

    /**
     * Cetak rekapitulasi aktivitas harian peserta magang binaan (dikelompokkan per Rencana Kerja sesuai alur-rekap.md).
     */
    public function cetak(Request $request)
    {
        $pembimbing = Auth::user()->pembimbing;
        if (! $pembimbing) {
            return redirect()->route('pembimbing.dashboard')->with('error', 'Profil pembimbing tidak ditemukan.');
        }

        $magangList = $pembimbing->getSupervisedMagangQuery()
            ->with(['divisi', 'pengguna'])
            ->orderBy('nama_lengkap', 'asc')
            ->get();

        $query = Aktivitas::query()
            ->with(['pengguna.magang.divisi', 'details.rencanaKerja', 'pekerjaan', 'validator.pembimbing']);

        // Terapkan batas periode binaan
        $pembimbing->applyPeriodConstraint($query, 'aktivitas.tanggal', 'aktivitas.pengguna_id');

        $selectedMagang = null;
        if ($request->filled('magang_id')) {
            $selectedMagang = $magangList->firstWhere('id', (int) $request->magang_id);
            if ($selectedMagang && $selectedMagang->pengguna_id) {
                $query->where('pengguna_id', $selectedMagang->pengguna_id);
            }
        }

        $tanggalMulai = $request->input('tanggal_mulai') ?: $request->input('tanggal_awal');
        $tanggalAkhir = $request->input('tanggal_akhir') ?: $request->input('tanggal_selesai');
        $singleTanggal = $request->input('tanggal');
        $bulan = $request->input('bulan');

        if ($tanggalMulai && $tanggalAkhir && strtotime($tanggalMulai) && strtotime($tanggalAkhir)) {
            $query->whereBetween('tanggal', [$tanggalMulai, $tanggalAkhir]);
            $d1 = Carbon::parse($tanggalMulai)->locale('id');
            $d2 = Carbon::parse($tanggalAkhir)->locale('id');
            if ($d1->isSameDay($d2)) {
                $periodeText = $d1->isoFormat('D MMMM Y');
            } else {
                $periodeText = $d1->isoFormat('D MMMM Y').' s/d '.$d2->isoFormat('D MMMM Y');
            }
        } elseif ($tanggalMulai && strtotime($tanggalMulai)) {
            $query->where('tanggal', '>=', $tanggalMulai);
            $periodeText = 'Mulai '.Carbon::parse($tanggalMulai)->locale('id')->isoFormat('D MMMM Y');
        } elseif ($tanggalAkhir && strtotime($tanggalAkhir)) {
            $query->where('tanggal', '<=', $tanggalAkhir);
            $periodeText = 'Sampai '.Carbon::parse($tanggalAkhir)->locale('id')->isoFormat('D MMMM Y');
        } elseif ($singleTanggal && strtotime($singleTanggal)) {
            $query->whereDate('tanggal', $singleTanggal);
            $periodeText = Carbon::parse($singleTanggal)->locale('id')->isoFormat('dddd, D MMMM Y');
        } elseif ($bulan && preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $query->whereYear('tanggal', substr($bulan, 0, 4))->whereMonth('tanggal', substr($bulan, 5, 2));
            $bDate = Carbon::createFromFormat('Y-m-d', $bulan.'-01')->locale('id');
            $periodeText = $bDate->startOfMonth()->isoFormat('D MMMM Y').' s/d '.$bDate->endOfMonth()->isoFormat('D MMMM Y');
        } else {
            $query->whereYear('tanggal', Carbon::today()->year)->whereMonth('tanggal', Carbon::today()->month);
            $tglAwal = Carbon::today()->startOfMonth()->locale('id')->isoFormat('D MMMM Y');
            $tglAkhir = Carbon::today()->endOfMonth()->locale('id')->isoFormat('D MMMM Y');
            $periodeText = $tglAwal.' s/d '.$tglAkhir;
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $aktivitas = $query->orderBy('tanggal', 'asc')->orderBy('id', 'asc')->get();

        if (! $selectedMagang) {
            $aktivitas = $aktivitas->sortBy([
                fn ($a, $b) => strcasecmp($a->pengguna?->magang?->nama_lengkap ?? '', $b->pengguna?->magang?->nama_lengkap ?? ''),
                fn ($a, $b) => strcmp($a->tanggal->toDateString(), $b->tanggal->toDateString()),
            ])->values();
        }

        $stats = [
            'total' => $aktivitas->count(),
            'approve' => $aktivitas->where('status', 'approve')->count(),
            'pending' => $aktivitas->where('status', 'pending')->count(),
            'revisi' => $aktivitas->where('status', 'revisi')->count(),
        ];

        // Kelompokkan per Rencana Kerja sesuai alur-rekap.md
        $groupedByRencana = Aktivitas::groupByRencana($aktivitas);

        $groupedByPeserta = [];
        $rekapPeserta = [];

        if ($selectedMagang) {
            $userObj = $selectedMagang->pengguna;
            $userAktivitas = $aktivitas;
            $rkList = Aktivitas::groupByRencana($userAktivitas);

            usort($rkList, function ($a, $b) {
                return ($a['id'] ?? 999999) <=> ($b['id'] ?? 999999);
            });

            $totalRowspan = 0;
            foreach ($rkList as &$rk) {
                $rk['rowspan'] = max(1, count($rk['items']));
                $totalRowspan += $rk['rowspan'];
            }
            unset($rk);

            if (! empty($rkList)) {
                $rekapPeserta[] = [
                    'magang' => $selectedMagang,
                    'user' => $userObj,
                    'nama_lengkap' => $selectedMagang->nama_lengkap ?? ($userObj?->username ?? 'Peserta'),
                    'no_induk' => $selectedMagang->no_induk ?? '-',
                    'divisi' => $selectedMagang->divisi->nama_divisi ?? '-',
                    'instansi' => $selectedMagang->instansi_pendidikan ?? '-',
                    'rencana_kerja_list' => $rkList,
                    'total_rowspan' => max(1, $totalRowspan),
                    'total' => $userAktivitas->count(),
                ];
            }
        } else {
            $byUser = $aktivitas->groupBy('pengguna_id');
            foreach ($byUser as $userId => $userAktivitas) {
                $userObj = $userAktivitas->first()->pengguna;
                $magangObj = $userObj?->magang;
                $rkList = Aktivitas::groupByRencana($userAktivitas);

                usort($rkList, function ($a, $b) {
                    return ($a['id'] ?? 999999) <=> ($b['id'] ?? 999999);
                });

                $totalRowspan = 0;
                foreach ($rkList as &$rk) {
                    $rk['rowspan'] = max(1, count($rk['items']));
                    $totalRowspan += $rk['rowspan'];
                }
                unset($rk);

                $pesertaData = [
                    'magang' => $magangObj,
                    'user' => $userObj,
                    'nama_lengkap' => $magangObj->nama_lengkap ?? ($userObj->username ?? 'Peserta'),
                    'no_induk' => $magangObj->no_induk ?? '-',
                    'divisi' => $magangObj->divisi->nama_divisi ?? '-',
                    'instansi' => $magangObj->instansi_pendidikan ?? '-',
                    'grouped_rencana' => $rkList,
                    'rencana_kerja_list' => $rkList,
                    'total_rowspan' => max(1, $totalRowspan),
                    'total' => $userAktivitas->count(),
                ];

                $groupedByPeserta[] = $pesertaData;
                $rekapPeserta[] = $pesertaData;
            }

            usort($rekapPeserta, function ($a, $b) {
                return strcasecmp((string) $a['nama_lengkap'], (string) $b['nama_lengkap']);
            });
        }

        $divisi = $selectedMagang?->divisi ?? $magangList->first()?->divisi ?? Divisi::first();
        $pengaturan = Pengaturan::getPengaturan();

        $viewData = compact(
            'pembimbing',
            'magangList',
            'selectedMagang',
            'aktivitas',
            'groupedByRencana',
            'groupedByPeserta',
            'rekapPeserta',
            'stats',
            'periodeText',
            'divisi',
            'pengaturan'
        );

        if ($request->input('format') === 'html') {
            return view('pembimbing.aktivitas.cetak', $viewData);
        }

        $cleanPeriode = str_replace([' ', '/', '\\'], '-', $periodeText);
        $filename = 'Laporan-Aktivitas-Magang-'.$cleanPeriode.'.pdf';

        return $this->pdfService->renderView('pembimbing.aktivitas.cetak', $viewData, $filename, 'P');
    }
}
