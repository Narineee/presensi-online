<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Magang;
use App\Models\Pengaturan;
use App\Models\RiwayatKepalaDinas;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    /**
     * Menampilkan halaman formulir pengaturan aplikasi dan identitas pimpinan dinas.
     */
    public function index(): View
    {
        $pengaturan = Pengaturan::getPengaturan();
        RiwayatKepalaDinas::ensureSynced($pengaturan);
        $riwayatPimpinan = RiwayatKepalaDinas::orderByDesc('is_aktif')->orderByDesc('id')->get();

        return view('admin.pengaturan.index', compact('pengaturan', 'riwayatPimpinan'));
    }

    /**
     * Memperbarui data pengaturan aplikasi dan identitas pimpinan dinas.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kepala_dinas' => 'required|string|max:150',
            'nip_kepala_dinas' => 'nullable|string|max:50',
            'jabatan_kepala_dinas' => 'required|string|max:150',
            'pangkat_golongan' => 'nullable|string|max:100',
            'nama_instansi' => 'required|string|max:150',
            'nama_aplikasi' => 'required|string|max:150',
            'kota_surat' => 'required|string|max:100',
            'alamat_instansi' => 'nullable|string|max:500',
            'telepon' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'website' => 'nullable|string|max:150',
        ], [
            'nama_kepala_dinas.required' => 'Nama Kepala / Ketua Dinas wajib diisi.',
            'jabatan_kepala_dinas.required' => 'Jabatan Kepala Dinas wajib diisi.',
            'nama_instansi.required' => 'Nama instansi / dinas wajib diisi.',
            'nama_aplikasi.required' => 'Nama aplikasi wajib diisi.',
            'kota_surat.required' => 'Kota penandatanganan surat wajib diisi.',
            'email.email' => 'Format email instansi tidak valid.',
        ]);

        $pengaturan = Pengaturan::getPengaturan();

        $pimpinanBerubah = (
            $pengaturan->nama_kepala_dinas !== $validated['nama_kepala_dinas']
            || (string) $pengaturan->nip_kepala_dinas !== (string) ($validated['nip_kepala_dinas'] ?? '')
            || $pengaturan->jabatan_kepala_dinas !== $validated['jabatan_kepala_dinas']
            || (string) $pengaturan->pangkat_golongan !== (string) ($validated['pangkat_golongan'] ?? '')
        );

        DB::transaction(function () use ($pengaturan, $validated, $pimpinanBerubah) {
            if ($pimpinanBerubah && ! empty($pengaturan->nama_kepala_dinas)) {
                $this->kunciPesertaTerdahulu($pengaturan);
                RiwayatKepalaDinas::catatPergantian($pengaturan, $validated);
            } else {
                RiwayatKepalaDinas::ensureSynced($pengaturan);
            }

            $pengaturan->update($validated);
        });

        return redirect()->route('admin.pengaturan.index')
            ->with('success', 'Pengaturan aplikasi dan data Ketua / Kepala Dinas berhasil disimpan!');
    }

    /**
     * Mengaktifkan kembali pejabat dari riwayat sebagai Kepala Dinas aktif saat ini.
     */
    public function aktifkanRiwayat(RiwayatKepalaDinas $riwayat): RedirectResponse
    {
        $pengaturan = Pengaturan::getPengaturan();

        DB::transaction(function () use ($pengaturan, $riwayat) {
            $pimpinanBerubah = (
                $pengaturan->nama_kepala_dinas !== $riwayat->nama_kepala_dinas
                || (string) $pengaturan->nip_kepala_dinas !== (string) ($riwayat->nip_kepala_dinas ?? '')
                || $pengaturan->jabatan_kepala_dinas !== $riwayat->jabatan_kepala_dinas
                || (string) $pengaturan->pangkat_golongan !== (string) ($riwayat->pangkat_golongan ?? '')
            );

            if ($pimpinanBerubah && ! empty($pengaturan->nama_kepala_dinas)) {
                $this->kunciPesertaTerdahulu($pengaturan);
            }

            RiwayatKepalaDinas::where('is_aktif', true)->update([
                'is_aktif' => false,
                'selesai_menjabat_at' => Carbon::now(),
            ]);

            $riwayat->update([
                'is_aktif' => true,
                'selesai_menjabat_at' => null,
            ]);

            $pengaturan->update([
                'nama_kepala_dinas' => $riwayat->nama_kepala_dinas,
                'nip_kepala_dinas' => $riwayat->nip_kepala_dinas,
                'jabatan_kepala_dinas' => $riwayat->jabatan_kepala_dinas,
                'pangkat_golongan' => $riwayat->pangkat_golongan,
            ]);
        });

        return redirect()->route('admin.pengaturan.index')
            ->with('success', 'Kepala Dinas aktif diubah ke '.$riwayat->nama_kepala_dinas.'.');
    }

    /**
     * Menghapus data riwayat kepala dinas yang tidak sedang aktif.
     */
    public function destroyRiwayat(RiwayatKepalaDinas $riwayat): RedirectResponse
    {
        if ($riwayat->is_aktif) {
            return redirect()->route('admin.pengaturan.index')
                ->with('error', 'Kepala Dinas yang sedang aktif tidak dapat dihapus dari riwayat.');
        }

        $riwayat->delete();

        return redirect()->route('admin.pengaturan.index')
            ->with('success', 'Data riwayat Kepala Dinas berhasil dihapus.');
    }

    /**
     * Mengunci snapshot pimpinan lama pada peserta yang telah selesai atau disahkan.
     */
    private function kunciPesertaTerdahulu(Pengaturan $pengaturan): void
    {
        $oldPengaturanSnapshot = $pengaturan->replicate();
        $today = Carbon::today()->toDateString();

        Magang::whereNull('penandatangan_nama')
            ->where(function ($query) use ($today) {
                $query->where('status_sertifikat', 'disahkan')
                    ->orWhere('status', 'selesai')
                    ->orWhereDate('tanggal_selesai', '<', $today);
            })
            ->each(function (Magang $magang) use ($oldPengaturanSnapshot) {
                $magang->kunciPenandatanganDariPengaturan($oldPengaturanSnapshot);
            });
    }
}
