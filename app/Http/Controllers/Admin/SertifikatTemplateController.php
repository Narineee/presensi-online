<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Magang;
use App\Models\Pengaturan;
use App\Models\RiwayatKepalaDinas;
use App\Models\SertifikatTemplate;
use App\Services\PdfService;
use App\Services\QrCodeService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SertifikatTemplateController extends Controller
{
    public function __construct(
        private PdfService $pdfService
    ) {}

    /**
     * Menampilkan daftar template background sertifikat per periode / per tahun.
     */
    public function index(): View
    {
        $templates = SertifikatTemplate::orderBy('tahun', 'desc')->get();
        $currentYear = (int) date('Y');

        return view('admin.sertifikat.index', compact('templates', 'currentYear'));
    }

    /**
     * Menampilkan formulir penambahan template sertifikat untuk tahun / periode baru.
     */
    public function create(): View
    {
        $usedYears = SertifikatTemplate::pluck('tahun')->toArray();
        $suggestedYear = (int) date('Y');
        while (in_array($suggestedYear, $usedYears, true)) {
            $suggestedYear++;
        }
        $pengaturan = Pengaturan::getPengaturan();

        return view('admin.sertifikat.create', compact('suggestedYear', 'usedYears', 'pengaturan'));
    }

    /**
     * Menyimpan template background sertifikat periode baru ke basis data.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun' => 'required|integer|min:2000|max:2100|unique:sertifikat_template,tahun',
            'nama_periode' => 'required|string|max:100',
            'tipe_layout' => 'required|in:penuh,kartu',
            'posisi_vertikal' => 'nullable|in:tengah,atas,bawah,kustom',
            'margin_atas_mm' => 'nullable|integer|min:-25|max:40',
            'nama_penandatangan' => 'nullable|string|max:255',
            'nip_penandatangan' => 'nullable|string|max:50',
            'jabatan_penandatangan' => 'nullable|string|max:150',
            'pangkat_penandatangan' => 'nullable|string|max:100',
            'nomor_surat_format' => 'nullable|string|max:150',
            'is_aktif' => 'nullable|boolean',
            'keterangan' => 'nullable|string|max:500',
            'background' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:2048',
        ], [
            'tahun.required' => 'Tahun periode sertifikat wajib diisi.',
            'tahun.unique' => 'Template sertifikat untuk tahun ini sudah terdaftar. Silakan edit template yang ada.',
            'nama_periode.required' => 'Nama periode sertifikat wajib diisi.',
            'tipe_layout.required' => 'Pilih tipe layout tampilan sertifikat.',
            'background.required' => 'Berkas gambar background sertifikat wajib diunggah.',
            'background.image' => 'Berkas background harus berupa gambar valid.',
            'background.mimes' => 'Format gambar yang didukung: JPG, PNG, atau WebP.',
            'background.max' => 'Ukuran gambar maksimal 5 MB.',
            'logo.image' => 'Berkas logo harus berupa gambar valid.',
            'logo.mimes' => 'Format logo yang didukung: PNG, JPG, WebP, atau SVG.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
        ]);

        $backgroundPath = null;
        if ($request->hasFile('background')) {
            $file = $request->file('background');
            $ext = $file->getClientOriginalExtension();
            $filename = 'sertifikat_'.$validated['tahun'].'_'.time().'.'.$ext;
            $destinationDir = public_path('images/sertifikat/templates');

            if (! file_exists($destinationDir)) {
                mkdir($destinationDir, 0755, true);
            }

            $file->move($destinationDir, $filename);
            $backgroundPath = 'images/sertifikat/templates/'.$filename;
        }

        $logoPath = null;
        if ($request->hasFile('logo')) {
            $logoFile = $request->file('logo');
            $extLogo = $logoFile->getClientOriginalExtension();
            $logoFilename = 'logo_'.$validated['tahun'].'_'.time().'.'.$extLogo;
            $logoDir = public_path('images/sertifikat/logos');

            if (! file_exists($logoDir)) {
                mkdir($logoDir, 0755, true);
            }

            $logoFile->move($logoDir, $logoFilename);
            $logoPath = 'images/sertifikat/logos/'.$logoFilename;
        }

        SertifikatTemplate::create([
            'tahun' => $validated['tahun'],
            'nama_periode' => $validated['nama_periode'],
            'background_path' => $backgroundPath,
            'logo_path' => $logoPath,
            'tipe_layout' => $validated['tipe_layout'],
            'posisi_vertikal' => $validated['posisi_vertikal'] ?? 'tengah',
            'margin_atas_mm' => (int) ($validated['margin_atas_mm'] ?? 0),
            'nama_penandatangan' => $validated['nama_penandatangan'] ?? null,
            'nip_penandatangan' => $validated['nip_penandatangan'] ?? null,
            'jabatan_penandatangan' => $validated['jabatan_penandatangan'] ?? null,
            'pangkat_penandatangan' => $validated['pangkat_penandatangan'] ?? null,
            'nomor_surat_format' => $validated['nomor_surat_format'] ?? null,
            'is_aktif' => $request->boolean('is_aktif', true),
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        return redirect()->route('admin.sertifikat.index')
            ->with('success', 'Template background sertifikat tahun '.$validated['tahun'].' berhasil ditambahkan!');
    }

    /**
     * Menampilkan formulir edit template background sertifikat.
     */
    public function edit(SertifikatTemplate $sertifikat): View
    {
        $pengaturan = Pengaturan::getPengaturan();

        return view('admin.sertifikat.edit', compact('sertifikat', 'pengaturan'));
    }

    /**
     * Memperbarui template background sertifikat tahun tertentu.
     */
    public function update(Request $request, SertifikatTemplate $sertifikat): RedirectResponse
    {
        $validated = $request->validate([
            'tahun' => 'required|integer|min:2000|max:2100|unique:sertifikat_template,tahun,'.$sertifikat->id,
            'nama_periode' => 'required|string|max:100',
            'tipe_layout' => 'required|in:penuh,kartu',
            'posisi_vertikal' => 'nullable|in:tengah,atas,bawah,kustom',
            'margin_atas_mm' => 'nullable|integer|min:-25|max:40',
            'nama_penandatangan' => 'nullable|string|max:255',
            'nip_penandatangan' => 'nullable|string|max:50',
            'jabatan_penandatangan' => 'nullable|string|max:150',
            'pangkat_penandatangan' => 'nullable|string|max:100',
            'nomor_surat_format' => 'nullable|string|max:150',
            'is_aktif' => 'nullable|boolean',
            'keterangan' => 'nullable|string|max:500',
            'background' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:2048',
            'hapus_logo' => 'nullable|boolean',
        ], [
            'tahun.required' => 'Tahun periode sertifikat wajib diisi.',
            'tahun.unique' => 'Tahun ini sudah digunakan oleh template sertifikat lain.',
            'nama_periode.required' => 'Nama periode sertifikat wajib diisi.',
            'tipe_layout.required' => 'Pilih tipe layout tampilan sertifikat.',
            'background.image' => 'Berkas background harus berupa gambar valid.',
            'background.mimes' => 'Format gambar yang didukung: JPG, PNG, atau WebP.',
            'background.max' => 'Ukuran gambar maksimal 5 MB.',
            'logo.image' => 'Berkas logo harus berupa gambar valid.',
            'logo.mimes' => 'Format logo yang didukung: PNG, JPG, WebP, atau SVG.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
        ]);

        $backgroundPath = $sertifikat->background_path;

        if ($request->hasFile('background')) {
            // Hapus berkas lama jika ada di images/sertifikat/templates
            if ($sertifikat->background_path) {
                $oldFile = public_path($sertifikat->background_path);
                if (file_exists($oldFile) && is_file($oldFile) && str_contains($oldFile, 'templates')) {
                    unlink($oldFile);
                }
            }

            $file = $request->file('background');
            $ext = $file->getClientOriginalExtension();
            $filename = 'sertifikat_'.$validated['tahun'].'_'.time().'.'.$ext;
            $destinationDir = public_path('images/sertifikat/templates');

            if (! file_exists($destinationDir)) {
                mkdir($destinationDir, 0755, true);
            }

            $file->move($destinationDir, $filename);
            $backgroundPath = 'images/sertifikat/templates/'.$filename;
        }

        $logoPath = $sertifikat->logo_path;

        // Opsi hapus logo yang sudah ada
        if ($request->boolean('hapus_logo')) {
            if ($sertifikat->logo_path) {
                $oldLogo = public_path($sertifikat->logo_path);
                if (file_exists($oldLogo) && is_file($oldLogo) && str_contains($oldLogo, 'logos')) {
                    unlink($oldLogo);
                }
            }
            $logoPath = null;
        }

        // Upload logo baru jika disertakan
        if ($request->hasFile('logo')) {
            if ($sertifikat->logo_path) {
                $oldLogo = public_path($sertifikat->logo_path);
                if (file_exists($oldLogo) && is_file($oldLogo) && str_contains($oldLogo, 'logos')) {
                    unlink($oldLogo);
                }
            }

            $logoFile = $request->file('logo');
            $extLogo = $logoFile->getClientOriginalExtension();
            $logoFilename = 'logo_'.$validated['tahun'].'_'.time().'.'.$extLogo;
            $logoDir = public_path('images/sertifikat/logos');

            if (! file_exists($logoDir)) {
                mkdir($logoDir, 0755, true);
            }

            $logoFile->move($logoDir, $logoFilename);
            $logoPath = 'images/sertifikat/logos/'.$logoFilename;
        }

        $sertifikat->update([
            'tahun' => $validated['tahun'],
            'nama_periode' => $validated['nama_periode'],
            'background_path' => $backgroundPath,
            'logo_path' => $logoPath,
            'tipe_layout' => $validated['tipe_layout'],
            'posisi_vertikal' => $validated['posisi_vertikal'] ?? 'tengah',
            'margin_atas_mm' => (int) ($validated['margin_atas_mm'] ?? 0),
            'nama_penandatangan' => $validated['nama_penandatangan'] ?? null,
            'nip_penandatangan' => $validated['nip_penandatangan'] ?? null,
            'jabatan_penandatangan' => $validated['jabatan_penandatangan'] ?? null,
            'pangkat_penandatangan' => $validated['pangkat_penandatangan'] ?? null,
            'nomor_surat_format' => $validated['nomor_surat_format'] ?? null,
            'is_aktif' => $request->boolean('is_aktif', true),
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        return redirect()->route('admin.sertifikat.index')
            ->with('success', 'Template background sertifikat tahun '.$validated['tahun'].' berhasil diperbarui!');
    }

    /**
     * Menghapus template background sertifikat.
     */
    public function destroy(SertifikatTemplate $sertifikat): RedirectResponse
    {
        $tahun = $sertifikat->tahun;

        if ($sertifikat->background_path) {
            $oldFile = public_path($sertifikat->background_path);
            if (file_exists($oldFile) && is_file($oldFile) && str_contains($oldFile, 'templates')) {
                unlink($oldFile);
            }
        }

        if ($sertifikat->logo_path) {
            $oldLogo = public_path($sertifikat->logo_path);
            if (file_exists($oldLogo) && is_file($oldLogo) && str_contains($oldLogo, 'logos')) {
                unlink($oldLogo);
            }
        }

        $sertifikat->delete();

        return redirect()->route('admin.sertifikat.index')
            ->with('success', 'Template background sertifikat tahun '.$tahun.' berhasil dihapus.');
    }

    /**
     * Mengesahkan sertifikat peserta magang secara resmi oleh Admin.
     */
    public function sahkanPeserta(Magang $magang, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_sertifikat' => 'nullable|string|max:100',
            'riwayat_kepala_dinas_id' => 'nullable|integer|exists:riwayat_kepala_dinas,id',
        ]);

        $pejabatDipilih = ! empty($validated['riwayat_kepala_dinas_id'])
            ? RiwayatKepalaDinas::find($validated['riwayat_kepala_dinas_id'])
            : null;

        $magang->sahkanSertifikat(auth()->user(), $validated['nomor_sertifikat'] ?? null, $pejabatDipilih);

        return redirect()->back()->with('success', 'Sertifikat untuk '.$magang->nama_lengkap.' berhasil disahkan secara resmi!');
    }

    /**
     * Mengunduh / mencetak sertifikat resmi peserta magang dari sisi Admin.
     */
    public function cetakPeserta(Magang $magang, Request $request): Response|View|RedirectResponse
    {
        $magang->load([
            'divisi',
            'pengguna',
            'pembimbing',
            'penilaians.pembimbing',
            'penilaians.detail.kriteria',
        ]);

        $penilaian = $magang->getPenilaianAkumulasi();

        if (! $penilaian) {
            return redirect()->back()->with('error', 'Peserta belum memiliki evaluasi nilai akhir sehingga sertifikat belum dapat diterbitkan.');
        }

        $pengaturan = Pengaturan::getPengaturan();

        $tanggalMulai = $magang->tanggal_mulai
            ? Carbon::parse($magang->tanggal_mulai)->locale('id')->isoFormat('D MMMM Y')
            : '-';
        $tanggalSelesai = $magang->tanggal_selesai
            ? Carbon::parse($magang->tanggal_selesai)->locale('id')->isoFormat('D MMMM Y')
            : '-';
        $tanggalCetak = $magang->tanggal_selesai
            ? Carbon::parse($magang->tanggal_selesai)->locale('id')->isoFormat('D MMMM Y')
            : Carbon::now()->locale('id')->isoFormat('D MMMM Y');

        $bahan1Path = public_path('images/sertifikat/bahan-1.png');
        $bahan2Path = public_path('images/sertifikat/bahan-2.png');

        $bahan1Base64 = file_exists($bahan1Path)
            ? 'data:image/png;base64,'.base64_encode(file_get_contents($bahan1Path))
            : null;
        $bahan2Base64 = file_exists($bahan2Path)
            ? 'data:image/png;base64,'.base64_encode(file_get_contents($bahan2Path))
            : null;

        $template = $magang->getSertifikatTemplate();
        $customBackgroundBase64 = $template?->background_base64;
        $customBackgroundUrl = $template?->background_url;
        $customLogoBase64 = $template?->logo_base64;
        $customLogoUrl = $template?->logo_url;
        $verificationUrl = $magang->isSertifikatDisahkan() ? $magang->verification_url : null;
        $qrCodeDataUri = $verificationUrl ? QrCodeService::generateSvgDataUri($verificationUrl) : null;

        $viewData = compact(
            'magang',
            'penilaian',
            'pengaturan',
            'template',
            'tanggalMulai',
            'tanggalSelesai',
            'tanggalCetak',
            'bahan1Base64',
            'bahan2Base64',
            'customBackgroundBase64',
            'customBackgroundUrl',
            'customLogoBase64',
            'customLogoUrl',
            'verificationUrl',
            'qrCodeDataUri'
        );

        if ($request->input('format') === 'html') {
            return view('magang.sertifikat.cetak', $viewData);
        }

        $cleanNama = str_replace([' ', '/', '\\'], '-', $magang->nama_lengkap ?? 'Peserta');
        $filename = 'Sertifikat-Kelulusan-Magang-'.$cleanNama.'.pdf';

        return $this->pdfService->renderView(
            'magang.sertifikat.cetak',
            $viewData,
            $filename,
            'L',
            [
                'format' => 'A4-L',
                'margin_left' => 0,
                'margin_right' => 0,
                'margin_top' => 0,
                'margin_bottom' => 0,
                'margin_header' => 0,
                'margin_footer' => 0,
                'autoPageBreak' => true,
            ]
        );
    }

    /**
     * Menampilkan pratinjau live sertifikat untuk template tahun tertentu.
     */
    public function preview(SertifikatTemplate $sertifikat, Request $request): View|Response
    {
        $template = $sertifikat;

        // Cari peserta magang contoh dari tahun tersebut, atau peserta pertama
        $magang = Magang::whereYear('tanggal_selesai', $template->tahun)->first()
            ?? Magang::whereYear('tanggal_mulai', $template->tahun)->first()
            ?? Magang::first();

        // Jika tidak ada data magang di database sama sekali, buat objek mockup
        if (! $magang) {
            $magang = new Magang([
                'nama_lengkap' => 'Ahmad Fathoni, S.Kom.',
                'no_induk' => '2110817210001',
                'jurusan' => 'Teknologi Informasi',
                'instansi_pendidikan' => 'Universitas Lambung Mangkurat',
                'tanggal_mulai' => $template->tahun.'-07-01',
                'tanggal_selesai' => $template->tahun.'-10-31',
            ]);
        }

        $penilaian = (object) [
            'magang' => $magang,
            'keterangan_predikat' => 'Sangat Memuaskan (A)',
        ];

        $pengaturan = Pengaturan::getPengaturan();

        $tanggalMulai = $magang->tanggal_mulai
            ? Carbon::parse($magang->tanggal_mulai)->locale('id')->isoFormat('D MMMM Y')
            : '1 Juli '.$template->tahun;
        $tanggalSelesai = $magang->tanggal_selesai
            ? Carbon::parse($magang->tanggal_selesai)->locale('id')->isoFormat('D MMMM Y')
            : '31 Oktober '.$template->tahun;
        $tanggalCetak = $magang->tanggal_selesai
            ? Carbon::parse($magang->tanggal_selesai)->locale('id')->isoFormat('D MMMM Y')
            : '31 Oktober '.$template->tahun;

        $bahan1Path = public_path('images/sertifikat/bahan-1.png');
        $bahan2Path = public_path('images/sertifikat/bahan-2.png');

        $bahan1Base64 = file_exists($bahan1Path)
            ? 'data:image/png;base64,'.base64_encode(file_get_contents($bahan1Path))
            : null;
        $bahan2Base64 = file_exists($bahan2Path)
            ? 'data:image/png;base64,'.base64_encode(file_get_contents($bahan2Path))
            : null;

        $customBackgroundBase64 = $template->background_base64;
        $customBackgroundUrl = $template->background_url;
        $customLogoBase64 = $template->logo_base64;
        $customLogoUrl = $template->logo_url;
        $verificationUrl = $magang->verification_url ?? route('dokumen.verifikasi', ['kode' => 'CONTOH-'.$template->tahun]);
        $qrCodeDataUri = $verificationUrl ? QrCodeService::generateSvgDataUri($verificationUrl) : null;

        $viewData = compact(
            'magang',
            'penilaian',
            'pengaturan',
            'template',
            'tanggalMulai',
            'tanggalSelesai',
            'tanggalCetak',
            'bahan1Base64',
            'bahan2Base64',
            'customBackgroundBase64',
            'customBackgroundUrl',
            'customLogoBase64',
            'customLogoUrl',
            'verificationUrl',
            'qrCodeDataUri'
        );

        if ($request->input('format') === 'html') {
            return view('magang.sertifikat.cetak', $viewData);
        }

        if ($request->input('format') === 'pdf') {
            $filename = 'Pratinjau-Sertifikat-'.$template->tahun.'.pdf';

            return $this->pdfService->renderView(
                'magang.sertifikat.cetak',
                $viewData,
                $filename,
                'L',
                [
                    'format' => 'A4-L',
                    'margin_left' => 0,
                    'margin_right' => 0,
                    'margin_top' => 0,
                    'margin_bottom' => 0,
                ]
            );
        }

        return view('admin.sertifikat.preview', $viewData);
    }
}
