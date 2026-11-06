<?php

namespace Tests\Feature;

use App\Models\Divisi;
use App\Models\Magang;
use App\Models\Pembimbing;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDivisiDanPlottingMagangTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Pengguna::create([
            'username' => 'admin_test',
            'password' => 'password123',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_admin_dapat_melihat_daftar_divisi_dengan_informasi_peserta_magang(): void
    {
        // 1. Buat Bidang Induk
        $bidang = Divisi::create([
            'nama_divisi' => 'Bidang Teknologi Informasi',
            'parent_id' => null,
            'nama_pimpinan' => 'Dr. Budi Santoso',
            'nip_pimpinan' => '198001012005011001',
            'jabatan_pimpinan' => 'Kepala Bidang TI',
        ]);

        // 2. Buat Seksi di bawah Bidang
        $seksi = Divisi::create([
            'nama_divisi' => 'Seksi Aplikasi Mobile',
            'parent_id' => $bidang->id,
            'nama_pimpinan' => 'Ahmad Dahlan',
            'nip_pimpinan' => '198502022008011002',
            'jabatan_pimpinan' => 'Kepala Seksi',
        ]);

        // 3. Buat Akun & Pembimbing di Seksi
        $userPem = Pengguna::create([
            'username' => 'pembimbing_test',
            'password' => 'secret123',
            'role' => 'pembimbing',
            'is_active' => true,
        ]);

        $pembimbing = Pembimbing::create([
            'pengguna_id' => $userPem->id,
            'nama_lengkap' => 'Pak Pembimbing Test',
            'divisi_id' => $seksi->id,
            'nip' => '199001012015011003',
            'jabatan' => 'Pranata Komputer',
        ]);

        // 4. Buat Akun & Peserta Magang
        $userMagang = Pengguna::create([
            'username' => 'magang_test',
            'password' => 'secret123',
            'role' => 'magang',
            'is_active' => true,
        ]);

        $magang = Magang::create([
            'pengguna_id' => $userMagang->id,
            'pembimbing_id' => $pembimbing->id,
            'divisi_id' => $seksi->id,
            'nama_lengkap' => 'Siswa Magang Hebat',
            'no_induk' => '2026001',
            'tanggal_mulai' => now()->subMonth(),
            'tanggal_selesai' => now()->addMonth(),
            'status' => 'aktif',
        ]);

        // Test halaman admin.divisi.index
        $response = $this->actingAs($this->admin)->get(route('admin.divisi.index'));

        $response->assertStatus(200);
        $response->assertSee('Data Unit Kerja &amp; Bidang', false);
        $response->assertSee('Bidang Teknologi Informasi');
        $response->assertSee('Seksi Aplikasi Mobile');
        $response->assertSee('Struktur Bidang &amp; Jumlah Peserta Magang pada Seksi', false);

        // Pastikan jumlah magang pada bidang terhitung (1 peserta dari seksi)
        $this->assertEquals(1, $bidang->fresh()->jumlah_magang_aktif);
        $this->assertEquals(1, $seksi->fresh()->jumlah_magang_aktif);

        // Test halaman admin.divisi.edit
        $editResponse = $this->actingAs($this->admin)->get(route('admin.divisi.edit', $bidang->id));
        $editResponse->assertStatus(200);
        $editResponse->assertSee('Informasi Peserta Magang di '.$bidang->nama_divisi);
        $editResponse->assertSee('Siswa Magang Hebat');
    }

    public function test_admin_dapat_melihat_plotting_magang_dengan_sebaran_bidang_dan_seksi(): void
    {
        $bidang = Divisi::create([
            'nama_divisi' => 'Bidang Komunikasi',
            'parent_id' => null,
            'nama_pimpinan' => 'Kadis Kominfo',
        ]);

        $seksi = Divisi::create([
            'nama_divisi' => 'Seksi Media Siber',
            'parent_id' => $bidang->id,
            'nama_pimpinan' => 'Kasie Media',
        ]);

        $userPem = Pengguna::create([
            'username' => 'pem_media',
            'password' => 'secret123',
            'role' => 'pembimbing',
            'is_active' => true,
        ]);

        $pembimbing = Pembimbing::create([
            'pengguna_id' => $userPem->id,
            'nama_lengkap' => 'Mentor Media',
            'divisi_id' => $seksi->id,
            'nip' => '199201012018011004',
        ]);

        $userMagang = Pengguna::create([
            'username' => 'magang_media',
            'password' => 'secret123',
            'role' => 'magang',
            'is_active' => true,
        ]);

        $magang = Magang::create([
            'pengguna_id' => $userMagang->id,
            'pembimbing_id' => $pembimbing->id,
            'divisi_id' => $seksi->id,
            'nama_lengkap' => 'Peserta Media',
            'no_induk' => '2026002',
            'tanggal_mulai' => now()->subMonth(),
            'tanggal_selesai' => now()->addMonth(),
            'status' => 'aktif',
        ]);

        // 1. Index Magang (Plotting)
        $response = $this->actingAs($this->admin)->get(route('admin.magang.index'));
        $response->assertStatus(200);
        $response->assertSee('Informasi Plotting Penempatan per Bidang &amp; Seksi', false);
        $response->assertSee('Bidang Komunikasi');
        $response->assertSee('Seksi Media Siber');
        $response->assertSee('Peserta Media');

        // Filter plotting berdasarkan seksi
        $filterResponse = $this->actingAs($this->admin)->get(route('admin.magang.index', ['divisi_id' => $seksi->id]));
        $filterResponse->assertStatus(200);
        $filterResponse->assertSee('Peserta Media');

        // 2. Create Magang
        $createResponse = $this->actingAs($this->admin)->get(route('admin.magang.create'));
        $createResponse->assertStatus(200);
        $createResponse->assertSee('Mentor Media');

        // 3. Edit Magang
        $editResponse = $this->actingAs($this->admin)->get(route('admin.magang.edit', $magang->id));
        $editResponse->assertStatus(200);
        $editResponse->assertSee('Peserta Media');

        // 4. Show Magang
        $showResponse = $this->actingAs($this->admin)->get(route('admin.magang.show', $magang->id));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Riwayat Penempatan Divisi');
    }
}
