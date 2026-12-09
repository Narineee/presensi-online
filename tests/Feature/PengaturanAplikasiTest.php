<?php

namespace Tests\Feature;

use App\Models\Divisi;
use App\Models\Magang;
use App\Models\Pembimbing;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\RiwayatKepalaDinas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengaturanAplikasiTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): Pengguna
    {
        return Pengguna::create([
            'username' => 'admin_test',
            'password' => 'password123',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function createMagangUser(): Pengguna
    {
        return Pengguna::create([
            'username' => 'magang_test',
            'password' => 'password123',
            'role' => 'magang',
            'is_active' => true,
        ]);
    }

    private function createPembimbingUser(): Pengguna
    {
        return Pengguna::create([
            'username' => 'pembimbing_test',
            'password' => 'password123',
            'role' => 'pembimbing',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_view_pengaturan_page(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAs($admin)->get(route('admin.pengaturan.index'));

        $response->assertStatus(200);
        $response->assertSee('Pengaturan Aplikasi');
        $response->assertSee('Data Ketua / Kepala Dinas');
        $response->assertSee('Pratinjau Tanda Tangan');
    }

    public function test_admin_can_update_nama_ketua_dinas_and_settings(): void
    {
        $admin = $this->createAdminUser();

        $payload = [
            'nama_kepala_dinas' => 'Prof. Dr. Ir. H. Muhammad Ridwan, M.Eng.',
            'nip_kepala_dinas' => '196805121993031002',
            'jabatan_kepala_dinas' => 'Kepala Dinas Komunikasi, Informatika, dan Statistik',
            'pangkat_golongan' => 'Pembina Utama (IV/d)',
            'nama_instansi' => 'Dinas Komunikasi, Informatika, dan Statistik',
            'nama_aplikasi' => 'Portal Presensi Digital Terpadu',
            'kota_surat' => 'Kota Banjarbaru',
            'alamat_instansi' => 'Jl. Panglima Batur Timur No. 12, Banjarbaru',
            'telepon' => '(0511) 4771234',
            'email' => 'diskominfostatistik@banjarbarukota.go.id',
            'website' => 'https://diskominfostatistik.banjarbarukota.go.id',
        ];

        $response = $this->actingAs($admin)
            ->put(route('admin.pengaturan.update'), $payload);

        $response->assertRedirect(route('admin.pengaturan.index'));
        $response->assertSessionHas('success', 'Pengaturan aplikasi dan data Ketua / Kepala Dinas berhasil disimpan!');

        $this->assertDatabaseHas('pengaturan', [
            'nama_kepala_dinas' => 'Prof. Dr. Ir. H. Muhammad Ridwan, M.Eng.',
            'nip_kepala_dinas' => '196805121993031002',
            'jabatan_kepala_dinas' => 'Kepala Dinas Komunikasi, Informatika, dan Statistik',
            'pangkat_golongan' => 'Pembina Utama (IV/d)',
            'nama_instansi' => 'Dinas Komunikasi, Informatika, dan Statistik',
            'nama_aplikasi' => 'Portal Presensi Digital Terpadu',
            'kota_surat' => 'Kota Banjarbaru',
        ]);
    }

    public function test_update_pengaturan_requires_nama_kepala_dinas(): void
    {
        $admin = $this->createAdminUser();

        $payload = [
            'nama_kepala_dinas' => '', // Kosong (invalid)
            'nip_kepala_dinas' => '196805121993031002',
            'jabatan_kepala_dinas' => 'Kepala Dinas',
            'nama_instansi' => 'Dinas Komunikasi dan Informatika',
            'nama_aplikasi' => 'Presensi Digital',
            'kota_surat' => 'Banjarbaru',
        ];

        $response = $this->actingAs($admin)
            ->put(route('admin.pengaturan.update'), $payload);

        $response->assertSessionHasErrors(['nama_kepala_dinas']);
    }

    public function test_guest_cannot_access_pengaturan(): void
    {
        $response = $this->get(route('admin.pengaturan.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_magang_user_cannot_access_pengaturan(): void
    {
        $magang = $this->createMagangUser();

        $response = $this->actingAs($magang)->get(route('admin.pengaturan.index'));

        $response->assertStatus(403);
    }

    public function test_pembimbing_user_cannot_access_pengaturan(): void
    {
        $pembimbing = $this->createPembimbingUser();

        $response = $this->actingAs($pembimbing)->get(route('admin.pengaturan.index'));

        $response->assertStatus(403);
    }

    public function test_pengaturan_records_kepala_dinas_history_and_allows_reactivating_or_deleting(): void
    {
        $admin = $this->createAdminUser();

        $pengaturan = Pengaturan::getPengaturan();
        $pengaturan->update([
            'nama_kepala_dinas' => 'Dr. H. Pejabat Pertama, M.Si.',
            'nip_kepala_dinas' => '197001011990011001',
            'jabatan_kepala_dinas' => 'Kepala Dinas Kominfo',
            'pangkat_golongan' => 'Pembina Utama Muda (IV/c)',
        ]);

        // Ganti ke Pejabat Kedua
        $this->actingAs($admin)->put(route('admin.pengaturan.update'), [
            'nama_kepala_dinas' => 'Ir. Hj. Pejabat Kedua, M.T.',
            'nip_kepala_dinas' => '198002022005012002',
            'jabatan_kepala_dinas' => 'Kepala Dinas Kominfo',
            'pangkat_golongan' => 'Pembina Utama Madya (IV/d)',
            'nama_instansi' => 'Dinas Komunikasi dan Informatika',
            'nama_aplikasi' => 'SEIRAMA',
            'kota_surat' => 'Banjarbaru',
        ])->assertRedirect(route('admin.pengaturan.index'));

        $riwayatLama = RiwayatKepalaDinas::where('nama_kepala_dinas', 'Dr. H. Pejabat Pertama, M.Si.')->first();
        $riwayatBaru = RiwayatKepalaDinas::where('nama_kepala_dinas', 'Ir. Hj. Pejabat Kedua, M.T.')->first();

        $this->assertNotNull($riwayatLama);
        $this->assertFalse($riwayatLama->is_aktif);
        $this->assertNotNull($riwayatLama->selesai_menjabat_at);

        $this->assertNotNull($riwayatBaru);
        $this->assertTrue($riwayatBaru->is_aktif);
        $this->assertNull($riwayatBaru->selesai_menjabat_at);

        // Tidak boleh menghapus pejabat yang sedang aktif
        $this->actingAs($admin)
            ->delete(route('admin.pengaturan.riwayat.destroy', $riwayatBaru))
            ->assertRedirect(route('admin.pengaturan.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('riwayat_kepala_dinas', ['id' => $riwayatBaru->id]);

        // Aktifkan kembali Pejabat Pertama via riwayat
        $this->actingAs($admin)
            ->post(route('admin.pengaturan.riwayat.aktifkan', $riwayatLama))
            ->assertRedirect(route('admin.pengaturan.index'))
            ->assertSessionHas('success');

        $this->assertTrue($riwayatLama->fresh()->is_aktif);
        $this->assertFalse($riwayatBaru->fresh()->is_aktif);
        $this->assertEquals('Dr. H. Pejabat Pertama, M.Si.', $pengaturan->fresh()->nama_kepala_dinas);

        // Sekarang Pejabat Kedua yang nonaktif boleh dihapus
        $this->actingAs($admin)
            ->delete(route('admin.pengaturan.riwayat.destroy', $riwayatBaru))
            ->assertRedirect(route('admin.pengaturan.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('riwayat_kepala_dinas', ['id' => $riwayatBaru->id]);
    }

    public function test_admin_can_choose_previous_kepala_dinas_when_approving_participant_certificate(): void
    {
        $admin = $this->createAdminUser();

        $pengaturan = Pengaturan::getPengaturan();
        $pengaturan->update([
            'nama_kepala_dinas' => 'Dr. H. Pejabat Lama, M.Kes.',
            'nip_kepala_dinas' => '196803111989031003',
            'jabatan_kepala_dinas' => 'Kepala Dinas Kominfo Kalsel',
            'pangkat_golongan' => 'Pembina Utama Madya (IV/d)',
        ]);

        // Ganti ke Pejabat Baru
        $this->actingAs($admin)->put(route('admin.pengaturan.update'), [
            'nama_kepala_dinas' => 'Dr. H. Pejabat Baru, M.T.',
            'nip_kepala_dinas' => '197905052003121005',
            'jabatan_kepala_dinas' => 'Kepala Dinas Kominfo Kalsel',
            'pangkat_golongan' => 'Pembina Utama Muda (IV/c)',
            'nama_instansi' => 'Dinas Komunikasi dan Informatika',
            'nama_aplikasi' => 'SEIRAMA',
            'kota_surat' => 'Banjarbaru',
        ])->assertRedirect();

        $riwayatLama = RiwayatKepalaDinas::where('nama_kepala_dinas', 'Dr. H. Pejabat Lama, M.Kes.')->firstOrFail();

        // Buat peserta aktif yang tanggal selesainya belum lewat (sehingga belum otomatis dikunci saat pergantian)
        $pembimbingUser = Pengguna::create([
            'username' => 'pem_riwayat',
            'password' => 'secret123',
            'role' => 'pembimbing',
            'is_active' => true,
        ]);
        $pembimbing = Pembimbing::create([
            'pengguna_id' => $pembimbingUser->id,
            'nip' => '198501012010011001',
            'nama_lengkap' => 'Pembimbing Test',
            'jabatan' => 'Pembimbing',
            'no_hp' => '08123456789',
        ]);
        $divisi = Divisi::create([
            'nama_divisi' => 'Divisi Test',
            'nama_pimpinan' => 'Kadiv Test',
            'nip_pimpinan' => '198001012005011001',
            'jabatan_pimpinan' => 'Kadiv',
            'latitude' => -3.4893886,
            'longitude' => 114.8252584,
            'radius_meter' => 40,
        ]);
        $internUser = Pengguna::create([
            'username' => 'intern_riwayat',
            'password' => 'secret123',
            'role' => 'magang',
            'is_active' => true,
        ]);
        $magang = Magang::create([
            'pengguna_id' => $internUser->id,
            'pembimbing_id' => $pembimbing->id,
            'divisi_id' => $divisi->id,
            'no_induk' => '2110817210099',
            'nama_lengkap' => 'Peserta Susulan',
            'instansi_pendidikan' => 'ULM',
            'jurusan' => 'TI',
            'tanggal_mulai' => now()->subMonths(2)->toDateString(),
            'tanggal_selesai' => now()->addDays(10)->toDateString(),
            'status' => 'aktif',
        ]);

        // Sahkan peserta dengan memilih pejabat periode sebelumnya
        $this->actingAs($admin)
            ->post(route('admin.sertifikat.sahkan', $magang), [
                'riwayat_kepala_dinas_id' => $riwayatLama->id,
            ])
            ->assertRedirect();

        $magang->refresh();
        $this->assertTrue($magang->isSertifikatDisahkan());
        $this->assertEquals('Dr. H. Pejabat Lama, M.Kes.', $magang->penandatangan_nama);
        $this->assertEquals('196803111989031003', $magang->penandatangan_nip);
    }
}
