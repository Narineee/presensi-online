<?php

namespace App\Http\Controllers;

use App\Models\Magang;
use App\Models\PengajuanIzin;
use App\Models\PengajuanTugasLuar;
use App\Models\Pengguna;
use App\Models\Presensi;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DokumenController extends Controller
{
    /**
     * Memeriksa apakah pengguna memiliki hak akses melihat berkas magang.
     */
    private function checkAccess(Pengguna $user, int $targetPenggunaId): bool
    {
        // 1. Admin memiliki hak akses penuh
        if ($user->role === 'admin') {
            return true;
        }

        // 2. Pemilik berkas itu sendiri
        if ($user->id === $targetPenggunaId) {
            return true;
        }

        // 3. Pembimbing yang membina peserta magang tersebut
        if ($user->role === 'pembimbing' && $user->pembimbing) {
            $targetMagang = Magang::where('pengguna_id', $targetPenggunaId)->first();
            if ($targetMagang) {
                return $user->pembimbing->getSupervisedMagangQuery()
                    ->where('magang.id', $targetMagang->id)
                    ->exists();
            }
        }

        return false;
    }

    /**
     * Mengembalikan response file dari disk local (private) dengan fallback public jika berkas legacy.
     */
    private function serveFile(string $path): StreamedResponse
    {
        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->response($path);
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->response($path);
        }

        abort(404, 'Berkas dokumen tidak ditemukan di server.');
    }

    /**
     * Menampilkan/mengunduh bukti surat izin / sakit (hanya bagi yang berhak).
     */
    public function buktiIzin(int $id)
    {
        /** @var Pengguna|null $user */
        $user = Auth::user();
        abort_unless($user, 401);

        $izin = PengajuanIzin::findOrFail($id);

        if (! $this->checkAccess($user, $izin->pengguna_id)) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat dokumen izin ini.');
        }

        if (empty($izin->bukti_file)) {
            abort(404, 'Tidak ada berkas bukti yang dilampirkan.');
        }

        return $this->serveFile($izin->bukti_file);
    }

    /**
     * Menampilkan/mengunduh bukti penugasan tugas luar (hanya bagi yang berhak).
     */
    public function buktiTugasLuar(int $id)
    {
        /** @var Pengguna|null $user */
        $user = Auth::user();
        abort_unless($user, 401);

        $tl = PengajuanTugasLuar::findOrFail($id);

        if (! $this->checkAccess($user, $tl->pengguna_id)) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat dokumen tugas luar ini.');
        }

        if (empty($tl->bukti)) {
            abort(404, 'Tidak ada berkas bukti penugasan yang dilampirkan.');
        }

        return $this->serveFile($tl->bukti);
    }

    /**
     * Menampilkan foto selfie presensi masuk/pulang (hanya bagi yang berhak).
     */
    public function fotoPresensi(int $id, string $jenis)
    {
        /** @var Pengguna|null $user */
        $user = Auth::user();
        abort_unless($user, 401);

        if (! in_array($jenis, ['masuk', 'keluar'], true)) {
            abort(404);
        }

        $presensi = Presensi::findOrFail($id);

        if (! $this->checkAccess($user, $presensi->pengguna_id)) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat foto presensi ini.');
        }

        $path = ($jenis === 'keluar') ? $presensi->foto_keluar : $presensi->foto_masuk;

        if (empty($path)) {
            abort(404, 'Foto presensi tidak ditemukan.');
        }

        return $this->serveFile($path);
    }
}
