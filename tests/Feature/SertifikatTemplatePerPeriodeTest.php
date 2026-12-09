<?php

namespace Tests\Feature;

use App\Models\Divisi;
use App\Models\Magang;
use App\Models\Pembimbing;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\Penilaian;
use App\Models\SertifikatTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SertifikatTemplatePerPeriodeTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): Pengguna
    {
        return Pengguna::create([
            'username' => 'admin_sertif',
            'password' => 'password123',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function createInternWithYear(int $year, string $nama = 'Peserta'): array
    {
        $pembimbingUser = Pengguna::create([
            'username' => 'pem_'.$year.'_'.rand(100, 999),
            'password' => 'secret123',
            'role' => 'pembimbing',
            'is_active' => true,
        ]);

        $pembimbing = Pembimbing::create([
            'pengguna_id' => $pembimbingUser->id,
            'nip' => '19800101'.rand(100000, 999999),
            'nama_lengkap' => 'Pembimbing '.$year,
            'jabatan' => 'Pembimbing Lapangan',
            'no_hp' => '08123456789',
        ]);

        $divisi = Divisi::create([
            'nama_divisi' => 'Divisi '.$year,
            'nama_pimpinan' => 'Kadiv '.$year,
            'nip_pimpinan' => '19750101'.rand(100000, 999999),
            'jabatan_pimpinan' => 'Kadiv',
            'latitude' => -3.4893886,
            'longitude' => 114.8252584,
            'radius_meter' => 40,
        ]);

        $internUser = Pengguna::create([
            'username' => 'intern_'.$year.'_'.rand(100, 999),
            'password' => 'secret123',
            'role' => 'magang',
            'is_active' => true,
        ]);

        $magang = Magang::create([
            'pengguna_id' => $internUser->id,
            'pembimbing_id' => $pembimbing->id,
            'divisi_id' => $divisi->id,
            'no_induk' => 'NIM_'.$year,
            'nama_lengkap' => $nama,
            'instansi_pendidikan' => 'Universitas Lambung Mangkurat',
            'jurusan' => 'Teknologi Informasi',
            'tanggal_mulai' => $year.'-07-01',
            'tanggal_selesai' => $year.'-10-31',
            'status' => 'selesai',
        ]);

        Penilaian::create([
            'magang_id' => $magang->id,
            'pembimbing_id' => $pembimbing->id,
            'total_nilai' => 95,
        ]);

        return [$internUser, $magang];
    }

    public function test_admin_can_view_sertifikat_template_list(): void
    {
        $admin = $this->createAdminUser();

        SertifikatTemplate::create([
            'tahun' => 2025,
            'nama_periode' => 'Sertifikat Angkatan 2025',
            'tipe_layout' => 'penuh',
            'is_aktif' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.sertifikat.index'));

        $response->assertStatus(200);
        $response->assertSee('Template Sertifikat Magang');
        $response->assertSee('Tahun 2025');
        $response->assertSee('Sertifikat Angkatan 2025');
    }

    public function test_admin_can_upload_and_create_sertifikat_template(): void
    {
        $admin = $this->createAdminUser();

        $file = UploadedFile::fake()->image('bg_2026.png', 1920, 1080);

        $response = $this->actingAs($admin)->post(route('admin.sertifikat.store'), [
            'tahun' => 2026,
            'nama_periode' => 'Sertifikat Angkatan 2026',
            'tipe_layout' => 'penuh',
            'is_aktif' => 1,
            'background' => $file,
        ]);

        $response->assertRedirect(route('admin.sertifikat.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('sertifikat_template', [
            'tahun' => 2026,
            'nama_periode' => 'Sertifikat Angkatan 2026',
            'tipe_layout' => 'penuh',
            'is_aktif' => true,
        ]);

        $template = SertifikatTemplate::where('tahun', 2026)->first();
        $this->assertNotNull($template->background_path);

        // Bersihkan berkas setelah pengujian
        $fullPath = public_path($template->background_path);
        if (file_exists($fullPath) && is_file($fullPath)) {
            unlink($fullPath);
        }
    }

    public function test_participant_from_year_a_gets_template_a_even_when_new_template_b_is_added(): void
    {
        // 1. Peserta A magang pada tahun 2024
        [$userA, $magangA] = $this->createInternWithYear(2024, 'Budi Santoso 2024');

        // 2. Peserta B magang pada tahun 2025
        [$userB, $magangB] = $this->createInternWithYear(2025, 'Dewi Lestari 2025');

        // 3. Buat template untuk Tahun 2024 (Template A)
        $templateA = SertifikatTemplate::create([
            'tahun' => 2024,
            'nama_periode' => 'Sertifikat Edisi Emas 2024',
            'tipe_layout' => 'penuh',
            'background_path' => 'images/sertifikat/bahan-1.png', // Gunakan aset yang ada
            'is_aktif' => true,
        ]);

        // 4. Buat template untuk Tahun 2025 (Template B)
        $templateB = SertifikatTemplate::create([
            'tahun' => 2025,
            'nama_periode' => 'Sertifikat Modern 2025',
            'tipe_layout' => 'kartu',
            'background_path' => 'images/sertifikat/bahan-2.png',
            'is_aktif' => true,
        ]);

        // Cek resolusi model:
        $resolvedA = $magangA->getSertifikatTemplate();
        $this->assertNotNull($resolvedA);
        $this->assertEquals(2024, $resolvedA->tahun);
        $this->assertEquals('Sertifikat Edisi Emas 2024', $resolvedA->nama_periode);

        $resolvedB = $magangB->getSertifikatTemplate();
        $this->assertNotNull($resolvedB);
        $this->assertEquals(2025, $resolvedB->tahun);
        $this->assertEquals('Sertifikat Modern 2025', $resolvedB->nama_periode);

        // 5. Sekarang admin menambahkan template terbaru untuk tahun 2026 (Template C)
        $templateC = SertifikatTemplate::create([
            'tahun' => 2026,
            'nama_periode' => 'Sertifikat Futuristik 2026',
            'tipe_layout' => 'penuh',
            'is_aktif' => true,
        ]);

        // Peserta A (2024) TETAP mendapatkan Template A (2024), TIDAK berubah ke Template B atau C!
        $resolvedAAfter = $magangA->fresh()->getSertifikatTemplate();
        $this->assertEquals(2024, $resolvedAAfter->tahun);
        $this->assertEquals('Sertifikat Edisi Emas 2024', $resolvedAAfter->nama_periode);

        // Peserta B (2025) TETAP mendapatkan Template B (2025), TIDAK berubah ke Template C!
        $resolvedBAfter = $magangB->fresh()->getSertifikatTemplate();
        $this->assertEquals(2025, $resolvedBAfter->tahun);
        $this->assertEquals('Sertifikat Modern 2025', $resolvedBAfter->nama_periode);

        // Verifikasi saat Peserta A mengakses halaman sertifikatnya via HTTP
        $responseA = $this->actingAs($userA)->get(route('magang.sertifikat.index'));
        $responseA->assertStatus(200);
        $responseA->assertSee('Budi Santoso 2024');

        // Verifikasi saat Peserta B mengakses halaman sertifikatnya via HTTP
        $responseB = $this->actingAs($userB)->get(route('magang.sertifikat.index'));
        $responseB->assertStatus(200);
        $responseB->assertSee('Dewi Lestari 2025');
    }

    public function test_non_admin_cannot_access_template_management(): void
    {
        [$magangUser] = $this->createInternWithYear(2025);

        // Tamu tidak terautentikasi dialihkan ke login
        $this->get(route('admin.sertifikat.index'))->assertRedirect(route('login'));
        $this->get(route('admin.sertifikat.create'))->assertRedirect(route('login'));
        $this->post(route('admin.sertifikat.store'), [])->assertRedirect(route('login'));

        // Peserta magang mendapatkan 403 Forbidden
        $this->actingAs($magangUser)->get(route('admin.sertifikat.index'))->assertForbidden();
        $this->actingAs($magangUser)->get(route('admin.sertifikat.create'))->assertForbidden();
        $this->actingAs($magangUser)->post(route('admin.sertifikat.store'), [])->assertForbidden();
    }

    public function test_admin_can_set_and_update_vertical_position(): void
    {
        $admin = $this->createAdminUser();

        $template = SertifikatTemplate::create([
            'tahun' => 2027,
            'nama_periode' => 'Sertifikat Angkatan 2027',
            'tipe_layout' => 'penuh',
            'posisi_vertikal' => 'tengah',
            'margin_atas_mm' => 0,
            'is_aktif' => true,
        ]);

        $this->assertEquals(22.0, $template->card_top_mm);
        $this->assertEquals('Pas di Tengah (Standar)', $template->label_posisi_vertikal);

        // Update ke posisi 'bawah' (turun 10mm untuk background dengan kop atas tebal)
        $response = $this->actingAs($admin)->put(route('admin.sertifikat.update', $template), [
            'tahun' => 2027,
            'nama_periode' => 'Sertifikat Angkatan 2027 Updated',
            'tipe_layout' => 'penuh',
            'posisi_vertikal' => 'bawah',
            'is_aktif' => 1,
        ]);

        $response->assertRedirect(route('admin.sertifikat.index'));
        $template->refresh();
        $this->assertEquals('bawah', $template->posisi_vertikal);
        $this->assertEquals(32.0, $template->card_top_mm);
        $this->assertEquals('Turun ke Bawah (+10 mm)', $template->label_posisi_vertikal);
    }

    public function test_admin_can_upload_and_manage_sertifikat_logo(): void
    {
        $admin = $this->createAdminUser();

        $bgFile = UploadedFile::fake()->image('bg_2028.png', 1920, 1080);
        $logoFile = UploadedFile::fake()->image('logo_instansi.png', 300, 300);

        // 1. Simpan template dengan logo
        $response = $this->actingAs($admin)->post(route('admin.sertifikat.store'), [
            'tahun' => 2028,
            'nama_periode' => 'Sertifikat Angkatan 2028',
            'tipe_layout' => 'penuh',
            'posisi_vertikal' => 'tengah',
            'is_aktif' => 1,
            'background' => $bgFile,
            'logo' => $logoFile,
        ]);

        $response->assertRedirect(route('admin.sertifikat.index'));
        $template = SertifikatTemplate::where('tahun', 2028)->first();
        $this->assertNotNull($template);
        $this->assertNotNull($template->logo_path);
        $this->assertTrue($template->hasCustomLogo());
        $this->assertNotNull($template->logo_url);

        // 2. Hapus logo via update
        $updateResponse = $this->actingAs($admin)->put(route('admin.sertifikat.update', $template), [
            'tahun' => 2028,
            'nama_periode' => 'Sertifikat Angkatan 2028',
            'tipe_layout' => 'penuh',
            'posisi_vertikal' => 'tengah',
            'is_aktif' => 1,
            'hapus_logo' => 1,
        ]);

        $updateResponse->assertRedirect(route('admin.sertifikat.index'));
        $template->refresh();
        $this->assertNull($template->logo_path);
        $this->assertFalse($template->hasCustomLogo());

        // Bersihkan berkas background jika ada
        if ($template->background_path) {
            $fullPath = public_path($template->background_path);
            if (file_exists($fullPath) && is_file($fullPath)) {
                unlink($fullPath);
            }
        }
    }

    public function test_pimpinan_periode_immutability_for_past_interns(): void
    {
        $admin = $this->createAdminUser();

        // 1. Tahun 2024: Buat template periode 2024 dengan Pimpinan A
        SertifikatTemplate::create([
            'tahun' => 2024,
            'nama_periode' => 'Sertifikat Angkatan 2024',
            'tipe_layout' => 'penuh',
            'nama_penandatangan' => 'Dr. H. Pimpinan Periode 2024, M.Kom.',
            'nip_penandatangan' => '197001011990011001',
            'jabatan_penandatangan' => 'Kepala Dinas Kominfo 2024',
            'pangkat_penandatangan' => 'Pembina Utama Muda (IV/c)',
            'is_aktif' => true,
        ]);

        // Peserta A magang tahun 2024
        [$intern2024User, $magang2024] = $this->createInternWithYear(2024, 'Peserta Angkatan 2024');

        // Sebelum diverifikasi admin, peserta tidak otomatis terverifikasi dan tidak memiliki QR Code
        $preVerifyResponse = $this->actingAs($intern2024User)->get(route('magang.sertifikat.index'));
        $preVerifyResponse->assertStatus(200);
        $preVerifyResponse->assertSee('Menunggu Verifikasi Admin');
        $preVerifyResponse->assertDontSee('data:image/svg+xml;base64,', false);
        $this->assertFalse($magang2024->fresh()->isSertifikatDisahkan());

        // Admin mengesahkan / verifikasi Peserta A pada masa Pimpinan A
        $this->actingAs($admin)->post(route('admin.sertifikat.sahkan', $magang2024))->assertRedirect();

        $magang2024->refresh();
        $this->assertTrue($magang2024->isSertifikatDisahkan());
        $this->assertEquals('Dr. H. Pimpinan Periode 2024, M.Kom.', $magang2024->penandatangan_nama);
        $this->assertNotNull($magang2024->kode_verifikasi);

        // 2. Tahun 2029 (5 Tahun Kemudian): Pimpinan instansi berganti menjadi Pimpinan B
        $this->actingAs($admin)->put(route('admin.pengaturan.update'), [
            'nama_kepala_dinas' => 'Ir. Hj. Pimpinan Baru 2029, M.T.',
            'nip_kepala_dinas' => '198505052010012005',
            'jabatan_kepala_dinas' => 'Kepala Dinas Kominfo 2029',
            'pangkat_golongan' => 'Pembina Tingkat I (IV/b)',
            'nama_instansi' => 'Dinas Komunikasi dan Informatika',
            'nama_aplikasi' => 'SEIRAMA',
            'kota_surat' => 'Banjarbaru',
        ])->assertRedirect();

        SertifikatTemplate::create([
            'tahun' => 2029,
            'nama_periode' => 'Sertifikat Angkatan 2029',
            'tipe_layout' => 'penuh',
            'nama_penandatangan' => 'Ir. Hj. Pimpinan Baru 2029, M.T.',
            'nip_penandatangan' => '198505052010012005',
            'jabatan_penandatangan' => 'Kepala Dinas Kominfo 2029',
            'pangkat_penandatangan' => 'Pembina Tingkat I (IV/b)',
            'is_aktif' => true,
        ]);

        // Peserta B magang tahun 2029 diverifikasi oleh Admin -> mendapat Pimpinan B
        [$intern2029User, $magang2029] = $this->createInternWithYear(2029, 'Peserta Angkatan 2029');
        $this->actingAs($admin)->post(route('admin.sertifikat.sahkan', $magang2029))->assertRedirect();

        $responseB = $this->actingAs($intern2029User)->get(route('magang.sertifikat.index'));
        $responseB->assertStatus(200);
        $responseB->assertSee('Ir. Hj. Pimpinan Baru 2029, M.T.');

        // 3. KUNCI PENTING: Peserta A (angkatan 2024) membuka & mencetak sertifikat dan lembar nilai di tahun 2029
        // Nama dan TTD/QR Peserta A HARUS TETAP Pimpinan A, TIDAK BOLEH BERUBAH ke Pimpinan B!
        $revisitResponseA = $this->actingAs($intern2024User)->get(route('magang.sertifikat.index'));
        $revisitResponseA->assertStatus(200);
        $revisitResponseA->assertSee('Dr. H. Pimpinan Periode 2024, M.Kom.');
        $revisitResponseA->assertDontSee('Ir. Hj. Pimpinan Baru 2029, M.T.');

        $cetakSertifA = $this->actingAs($intern2024User)->get(route('magang.sertifikat.cetak', ['format' => 'html']));
        $cetakSertifA->assertStatus(200);
        $cetakSertifA->assertSee('Dr. H. Pimpinan Periode 2024, M.Kom.');
        $cetakSertifA->assertDontSee('Ir. Hj. Pimpinan Baru 2029, M.T.');
        $cetakSertifA->assertSee('data:image/svg+xml;base64,', false);

        $cetakPenilaianA = $this->actingAs($intern2024User)->get(route('magang.penilaian.cetak', ['format' => 'html']));
        $cetakPenilaianA->assertStatus(200);
        $cetakPenilaianA->assertSee('Dr. H. Pimpinan Periode 2024, M.Kom.');
        $cetakPenilaianA->assertDontSee('Ir. Hj. Pimpinan Baru 2029, M.T.');
        $cetakPenilaianA->assertSee($magang2024->verification_url);
        $cetakPenilaianA->assertSee('data:image/svg+xml;base64,', false);

        // Scan QR Code Peserta A tetap mengarah ke pengesahan Pimpinan A
        $verifikasiA = $this->get($magang2024->verification_url);
        $verifikasiA->assertStatus(200);
        $verifikasiA->assertSee('Dr. H. Pimpinan Periode 2024, M.Kom.');
        $verifikasiA->assertDontSee('Ir. Hj. Pimpinan Baru 2029, M.T.');
    }

    public function test_unverified_intern_pdfs_have_no_qr_code_and_pengaturan_change_locks_old_pimpinan_for_past_interns(): void
    {
        $admin = $this->createAdminUser();

        // Pimpinan A aktif di Pengaturan (tanpa SertifikatTemplate tahun 2024)
        $pengaturan = Pengaturan::getPengaturan();
        $pengaturan->update([
            'nama_kepala_dinas' => 'Pimpinan Lama A, S.T.',
            'nip_kepala_dinas' => '197101011995011001',
            'jabatan_kepala_dinas' => 'Kepala Dinas Komunikasi dan Informatika',
            'pangkat_golongan' => 'Pembina Utama Muda (IV/c)',
        ]);

        // Peserta A lulus pada tahun 2024 (belum sempat diverifikasi admin)
        [$internAUser, $magangA] = $this->createInternWithYear(2024, 'Alumni Tahun 2024');

        // Sebelum verified: PDF Sertifikat dan Lembar Penilaian tidak boleh memiliki QR Code
        $sertifBefore = $this->actingAs($internAUser)->get(route('magang.sertifikat.cetak', ['format' => 'html']));
        $sertifBefore->assertStatus(200);
        $sertifBefore->assertDontSee('data:image/svg+xml;base64,', false);
        $sertifBefore->assertDontSee('/verifikasi/');

        $nilaiBefore = $this->actingAs($internAUser)->get(route('magang.penilaian.cetak', ['format' => 'html']));
        $nilaiBefore->assertStatus(200);
        $nilaiBefore->assertDontSee('data:image/svg+xml;base64,', false);
        $nilaiBefore->assertDontSee('/verifikasi/');

        // Admin mengganti pimpinan di Pengaturan menjadi Pimpinan B pada tahun 2027 dan membuat template 2027
        $this->actingAs($admin)->put(route('admin.pengaturan.update'), [
            'nama_kepala_dinas' => 'Pimpinan Baru B, M.Si.',
            'nip_kepala_dinas' => '198808082012011002',
            'jabatan_kepala_dinas' => 'Kepala Dinas Komunikasi dan Informatika',
            'pangkat_golongan' => 'Pembina (IV/a)',
            'nama_instansi' => 'Dinas Komunikasi dan Informatika',
            'nama_aplikasi' => 'SEIRAMA',
            'kota_surat' => 'Banjarbaru',
        ])->assertRedirect();

        SertifikatTemplate::create([
            'tahun' => 2027,
            'nama_periode' => 'Sertifikat Angkatan 2027',
            'tipe_layout' => 'penuh',
            'nama_penandatangan' => 'Pimpinan Baru B, M.Si.',
            'nip_penandatangan' => '198808082012011002',
            'is_aktif' => true,
        ]);

        // Alumni 2024 tetap menggunakan Pimpinan A (tidak mengikuti Pimpinan B) dan tetap belum verified
        $magangA->refresh();
        $this->assertFalse($magangA->isSertifikatDisahkan());
        $this->assertEquals('Pimpinan Lama A, S.T.', $magangA->penandatangan_nama_sertifikat);

        // Setelah Admin verifikasi Alumni 2024, QR Code muncul dan tetap memakai Pimpinan A
        $this->actingAs($admin)->post(route('admin.sertifikat.sahkan', $magangA))->assertRedirect();
        $magangA->refresh();
        $this->assertTrue($magangA->isSertifikatDisahkan());
        $this->assertEquals('Pimpinan Lama A, S.T.', $magangA->penandatangan_nama);

        // Uji PDF biner (mPDF) untuk Sertifikat dan Lembar Penilaian setelah verified
        $pdfSertif = $this->actingAs($internAUser)->get(route('magang.sertifikat.cetak'));
        $pdfSertif->assertStatus(200);
        $pdfSertif->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfSertif->getContent());

        $pdfPenilaian = $this->actingAs($internAUser)->get(route('magang.penilaian.cetak'));
        $pdfPenilaian->assertStatus(200);
        $pdfPenilaian->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfPenilaian->getContent());

        $htmlPenilaian = $this->actingAs($internAUser)->get(route('magang.penilaian.cetak', ['format' => 'html']));
        $htmlPenilaian->assertSee('Pimpinan Lama A, S.T.');
        $htmlPenilaian->assertDontSee('Pimpinan Baru B, M.Si.');
        $htmlPenilaian->assertSee('data:image/svg+xml;base64,', false);
        $htmlPenilaian->assertSee($magangA->verification_url);
    }

    public function test_public_verification_page_displays_valid_document_details(): void
    {
        // Setup template & peserta
        $template = SertifikatTemplate::create([
            'tahun' => 2026,
            'nama_periode' => 'Sertifikat Angkatan 2026',
            'tipe_layout' => 'penuh',
            'nama_penandatangan' => 'Drs. H. Pimpinan Sah, M.Si.',
            'nip_penandatangan' => '196812121992031003',
            'jabatan_penandatangan' => 'Kepala Dinas Komunikasi dan Informatika',
            'pangkat_penandatangan' => 'Pembina Utama Madya (IV/d)',
            'is_aktif' => true,
        ]);

        [$internUser, $magang] = $this->createInternWithYear(2026, 'Siti Nurhaliza');
        $magang->sahkanSertifikat(null, 'DISNAKER-2026/PKL/001');

        $kodeVerifikasi = $magang->kode_verifikasi;
        $this->assertNotEmpty($kodeVerifikasi);

        // Akses halaman publik verifikasi tanpa login (siapapun yang scan barcode)
        $publicResponse = $this->get(route('dokumen.verifikasi', ['kode' => $kodeVerifikasi]));

        $publicResponse->assertStatus(200);
        $publicResponse->assertSee('Verifikasi Keabsahan Dokumen');
        $publicResponse->assertSee('DOKUMEN ASLI &amp; TERVERIFIKASI RESMI', false);
        $publicResponse->assertSee('Siti Nurhaliza');
        $publicResponse->assertSee('DISNAKER-2026/PKL/001');
        $publicResponse->assertSee('Drs. H. Pimpinan Sah, M.Si.');
        $publicResponse->assertSee('196812121992031003');

        // Uji kode verifikasi palsu / ngawur
        $invalidResponse = $this->get(route('dokumen.verifikasi', ['kode' => 'KODE-PALSU-999']));
        $invalidResponse->assertStatus(404);
        $invalidResponse->assertSee('DOKUMEN TIDAK VALID / TIDAK TERDAFTAR');
    }

    public function test_admin_can_approve_and_print_participant_certificate(): void
    {
        $admin = $this->createAdminUser();

        $template = SertifikatTemplate::create([
            'tahun' => 2026,
            'nama_periode' => 'Sertifikat Angkatan 2026',
            'tipe_layout' => 'penuh',
            'nama_penandatangan' => 'Kepala Dinas Periode 2026',
            'nip_penandatangan' => '197501012000011001',
            'is_aktif' => true,
        ]);

        [$internUser, $magang] = $this->createInternWithYear(2026, 'Budi Santoso');

        $this->assertFalse($magang->isSertifikatDisahkan());

        // 1. Admin approve / sahkan sertifikat peserta
        $response = $this->actingAs($admin)->post(route('admin.sertifikat.sahkan', $magang), [
            'nomor_sertifikat' => 'KOMINFO/2026/007',
        ]);

        $response->assertRedirect();
        $magang->refresh();

        $this->assertTrue($magang->isSertifikatDisahkan());
        $this->assertEquals('KOMINFO/2026/007', $magang->nomor_sertifikat);
        $this->assertEquals('Kepala Dinas Periode 2026', $magang->penandatangan_nama);
        $this->assertNotNull($magang->kode_verifikasi);

        // 2. Admin membuka dan mencetak sertifikat peserta
        $cetakResponse = $this->actingAs($admin)->get(route('admin.sertifikat.cetak-peserta', [
            'magang' => $magang,
            'format' => 'html',
        ]));

        $cetakResponse->assertStatus(200);
        $cetakResponse->assertSee('Budi Santoso');
        $cetakResponse->assertSee('Kepala Dinas Periode 2026');
        $cetakResponse->assertSee('197501012000011001');
        $cetakResponse->assertSee('data:image/svg+xml;base64,', false);

        // 3. Admin melihat tampilan rekap penilaian yang memuat tombol/badge disahkan
        $penilaianIndex = $this->actingAs($admin)->get(route('admin.penilaian.index'));
        $penilaianIndex->assertStatus(200);
        $penilaianIndex->assertSee('KOMINFO/2026/007');
        $penilaianIndex->assertSee('Disahkan');

        // 4. Peserta membuka sertifikatnya dan melihat tanda tangan QR Code yang mengarah ke link verifikasi
        $pesertaResponse = $this->actingAs($internUser)->get(route('magang.sertifikat.index'));
        $pesertaResponse->assertStatus(200);
        $pesertaResponse->assertSee('data:image/svg+xml;base64,', false);
        $pesertaResponse->assertSee(route('dokumen.verifikasi', ['kode' => $magang->kode_verifikasi]));
    }

    public function test_certificate_views_and_pdf_render_cleanly_with_top_left_logo(): void
    {
        $admin = $this->createAdminUser();

        $template = SertifikatTemplate::create([
            'tahun' => 2026,
            'nama_periode' => 'Sertifikat Angkatan 2026',
            'tipe_layout' => 'penuh',
            'background_path' => 'images/sertifikat/bahan-1.png',
            'logo_path' => 'images/sertifikat/bahan-2.png',
            'is_aktif' => true,
        ]);

        [$internUser, $magang] = $this->createInternWithYear(2026, 'Siti Rahma');

        $previewHtml = $this->actingAs($admin)->get(route('admin.sertifikat.preview', $template));
        $previewHtml->assertStatus(200);
        $previewHtml->assertSee('alt="Logo Sertifikat"', false);
        $previewHtml->assertSee('left: 25mm', false);

        $previewPdf = $this->actingAs($admin)->get(route('admin.sertifikat.preview', ['sertifikat' => $template, 'format' => 'pdf']));
        $previewPdf->assertStatus(200);
        $previewPdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $previewPdf->getContent());

        $internIndex = $this->actingAs($internUser)->get(route('magang.sertifikat.index'));
        $internIndex->assertStatus(200);
        $internIndex->assertSee('alt="Logo Sertifikat"', false);
        $internIndex->assertSee('top: 5.5%; left: 5%', false);

        $internHtml = $this->actingAs($internUser)->get(route('magang.sertifikat.cetak', ['format' => 'html']));
        $internHtml->assertStatus(200);
        $internHtml->assertSee('alt="Logo Sertifikat"', false);
        $internHtml->assertSee('left: 25mm', false);

        $internPdf = $this->actingAs($internUser)->get(route('magang.sertifikat.cetak'));
        $internPdf->assertStatus(200);
        $internPdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $internPdf->getContent());
    }
}
