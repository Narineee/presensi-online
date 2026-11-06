<?php

namespace App\Http\Controllers;

use App\Models\PengajuanIzin;
use App\Models\PengajuanTugasLuar;
use App\Services\WebPushService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PengajuanIzinController extends Controller
{
    /**
     * Menampilkan riwayat permohonan izin/sakit milik pengguna yang login.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = PengajuanIzin::where('pengguna_id', $user->id);

        // Filter berdasarkan jenis izin (sakit, izin, cuti)
        if ($request->filled('jenis_izin')) {
            $query->where('jenis_izin', $request->jenis_izin);
        }

        // Filter status persetujuan (pending, disetujui, ditolak)
        if ($request->filled('status_approval')) {
            $query->where('status_approval', $request->status_approval);
        }

        $pengajuanIzin = $query->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        // Ringkasan metrik status permohonan
        $stats = [
            'total' => PengajuanIzin::where('pengguna_id', $user->id)->count(),
            'disetujui' => PengajuanIzin::where('pengguna_id', $user->id)->where('status_approval', 'disetujui')->count(),
            'pending' => PengajuanIzin::where('pengguna_id', $user->id)->where('status_approval', 'pending')->count(),
            'ditolak' => PengajuanIzin::where('pengguna_id', $user->id)->where('status_approval', 'ditolak')->count(),
        ];

        return view('izin.riwayat', compact('pengajuanIzin', 'stats'));
    }

    /**
     * Menampilkan riwayat permohonan ketidakhadiran magang.
     */
    public function riwayat(Request $request)
    {
        return $this->index($request);
    }

    /**
     * Menampilkan formulir layanan pengajuan (Tugas Luar & Izin/Sakit).
     */
    public function create()
    {
        $userId = Auth::id();

        $terakhir = PengajuanIzin::with('validator.pembimbing')
            ->where('pengguna_id', $userId)
            ->latest()
            ->take(3)
            ->get();

        $terakhirTL = PengajuanTugasLuar::with('validator.pembimbing')
            ->where('pengguna_id', $userId)
            ->latest()
            ->take(3)
            ->get();

        return view('izin.create', compact('terakhir', 'terakhirTL'));
    }

    /**
     * Menyimpan permohonan izin / sakit ke database.
     */
    public function store(Request $request)
    {
        $request->validate([
            'jenis_izin' => 'required|in:sakit,izin,cuti',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'alasan' => 'required|string|min:5',
            'bukti_file' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ], [
            'jenis_izin.required' => 'Pilih jenis permohonan (Sakit, Izin, atau Cuti).',
            'tanggal_mulai.required' => 'Tanggal mulai izin wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai izin wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'alasan.required' => 'Alasan permohonan izin wajib diisi.',
            'alasan.min' => 'Alasan permohonan minimal 5 karakter.',
            'bukti_file.required' => 'Bukti lampiran wajib diunggah.',
            'bukti_file.mimes' => 'File bukti harus berformat JPG, PNG, atau PDF.',
            'bukti_file.max' => 'Ukuran file bukti maksimal 2MB.',
        ]);

        // Upload berkas bukti (misal: surat dokter) ke private storage
        $buktiPath = null;
        if ($request->hasFile('bukti_file')) {
            $buktiPath = $request->file('bukti_file')->store('bukti-izin', 'local');
        }

        $izin = PengajuanIzin::create([
            'pengguna_id' => Auth::id(),
            'jenis_izin' => $request->jenis_izin,
            'tanggal_mulai' => $request->tanggal_mulai,
            'tanggal_selesai' => $request->tanggal_selesai,
            'alasan' => $request->alasan,
            'bukti_file' => $buktiPath,
            'status_approval' => 'pending',
        ]);

        // Notifikasi Web Push ke Pembimbing atas Pengajuan Izin Baru
        try {
            $webPush = app(WebPushService::class);
            if ($webPush->isConfigured()) {
                $user = Auth::user();
                $magang = $user->magang;
                $namaMagang = $magang->nama_lengkap ?? $user->username;
                $jenis = ucfirst($izin->jenis_izin);
                $tglMulai = Carbon::parse($izin->tanggal_mulai)->translatedFormat('d M Y');
                $tglSelesai = Carbon::parse($izin->tanggal_selesai)->translatedFormat('d M Y');

                if ($magang) {
                    $pembimbings = $magang->getSemuaPembimbing();
                    if ($pembimbings->isEmpty() && $magang->pembimbing) {
                        $pembimbings = collect([$magang->pembimbing]);
                    }
                    foreach ($pembimbings as $pembimbing) {
                        $webPush->notifyPembimbing(
                            $pembimbing,
                            "📩 Pengajuan {$jenis} Baru",
                            "{$namaMagang} mengajukan {$jenis} periode {$tglMulai} s/d {$tglSelesai}",
                            route('pembimbing.izin.index')
                        );
                    }
                }
            }
        } catch (Throwable $e) {
            Log::warning('Gagal kirim Web Push pengajuan izin baru: '.$e->getMessage());
        }

        return redirect()->route('izin.index')
            ->with('success', 'Permohonan izin/sakit berhasil diajukan dan menunggu persetujuan pembimbing.');
    }

    /**
     * Menampilkan detail permohonan izin beserta dokumen bukti.
     */
    public function show($id)
    {
        $izin = PengajuanIzin::where('pengguna_id', Auth::id())
            ->findOrFail($id);

        return view('izin.show', compact('izin'));
    }

    /**
     * Menampilkan formulir edit permohonan izin (hanya jika masih pending).
     */
    public function edit($id)
    {
        $izin = PengajuanIzin::where('pengguna_id', Auth::id())
            ->findOrFail($id);

        if (! $izin->canBeEdited()) {
            return redirect()->route('izin.index')
                ->with('error', 'Permohonan yang telah diverifikasi tidak dapat diubah lagi.');
        }

        return view('izin.edit', compact('izin'));
    }

    /**
     * Memperbarui data permohonan izin.
     */
    public function update(Request $request, $id)
    {
        $izin = PengajuanIzin::where('pengguna_id', Auth::id())
            ->findOrFail($id);

        if (! $izin->canBeEdited()) {
            return redirect()->route('izin.index')
                ->with('error', 'Permohonan yang telah diverifikasi tidak dapat diubah lagi.');
        }

        $request->validate([
            'jenis_izin' => 'required|in:sakit,izin,cuti',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'alasan' => 'required|string|min:5',
            'bukti_file' => [
                $izin->bukti_file ? 'nullable' : 'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:2048',
            ],
        ], [
            'jenis_izin.required' => 'Pilih jenis permohonan (Sakit, Izin, atau Cuti).',
            'tanggal_mulai.required' => 'Tanggal mulai izin wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai izin wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'alasan.required' => 'Alasan permohonan izin wajib diisi.',
            'alasan.min' => 'Alasan permohonan minimal 5 karakter.',
            'bukti_file.required' => 'Bukti lampiran wajib diunggah.',
            'bukti_file.mimes' => 'File bukti harus berformat JPG, PNG, atau PDF.',
            'bukti_file.max' => 'Ukuran file bukti maksimal 2MB.',
        ]);

        $buktiPath = $izin->bukti_file;
        if ($request->hasFile('bukti_file')) {
            // Hapus file lama jika ada (dari storage privat dan legacy public)
            if ($izin->bukti_file) {
                Storage::disk('local')->delete($izin->bukti_file);
                Storage::disk('public')->delete($izin->bukti_file);
            }
            $buktiPath = $request->file('bukti_file')->store('bukti-izin', 'local');
        }

        $izin->update([
            'jenis_izin' => $request->jenis_izin,
            'tanggal_mulai' => $request->tanggal_mulai,
            'tanggal_selesai' => $request->tanggal_selesai,
            'alasan' => $request->alasan,
            'bukti_file' => $buktiPath,
        ]);

        return redirect()->route('izin.index')
            ->with('success', 'Permohonan izin/sakit berhasil diperbarui!');
    }

    /**
     * Membatalkan / menghapus permohonan izin.
     */
    public function destroy($id)
    {
        $izin = PengajuanIzin::where('pengguna_id', Auth::id())
            ->findOrFail($id);

        if (! $izin->canBeEdited()) {
            return redirect()->route('izin.index')
                ->with('error', 'Permohonan yang telah diverifikasi tidak dapat dibatalkan.');
        }

        // Hapus file lampiran jika ada
        if ($izin->bukti_file) {
            Storage::disk('local')->delete($izin->bukti_file);
            Storage::disk('public')->delete($izin->bukti_file);
        }

        $izin->delete();

        return redirect()->route('izin.index')
            ->with('success', 'Permohonan izin berhasil dibatalkan.');
    }
}
