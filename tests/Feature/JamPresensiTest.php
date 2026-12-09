<?php

namespace Tests\Feature;

use App\Models\Pengaturan;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JamPresensiTest extends TestCase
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

    public function test_admin_can_view_jam_presensi_page(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAs($admin)->get(route('admin.jam-presensi.index'));

        $response->assertStatus(200);
        $response->assertSee('Ketentuan Jam Presensi');
        $response->assertSee('Jam Buka Presensi Masuk');
        $response->assertSee('Batas Masuk Tepat Waktu');
        $response->assertSee('Jam Buka Presensi Pulang Normal');
        $response->assertSee('Jam Tutup Presensi (Batas Akhir Hari)');
    }

    public function test_admin_can_update_jam_presensi_settings(): void
    {
        $admin = $this->createAdminUser();

        $payload = [
            'jam_masuk_mulai' => '07:00',
            'jam_masuk_selesai' => '07:45',
            'jam_pulang_mulai' => '15:30',
            'jam_pulang_selesai' => '18:00',
        ];

        $response = $this->actingAs($admin)
            ->put(route('admin.jam-presensi.update'), $payload);

        $response->assertRedirect(route('admin.jam-presensi.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('pengaturan', [
            'jam_masuk_mulai' => '07:00:00',
            'jam_masuk_selesai' => '07:45:00',
            'jam_pulang_mulai' => '15:30:00',
            'jam_pulang_selesai' => '18:00:00',
        ]);
    }

    public function test_update_jam_presensi_validates_chronological_order(): void
    {
        $admin = $this->createAdminUser();

        // Kasus 1: Batas masuk sebelum jam buka masuk
        $response = $this->actingAs($admin)
            ->from(route('admin.jam-presensi.index'))
            ->put(route('admin.jam-presensi.update'), [
                'jam_masuk_mulai' => '08:00',
                'jam_masuk_selesai' => '07:30', // Invalid: sebelum 08:00
                'jam_pulang_mulai' => '16:00',
                'jam_pulang_selesai' => '18:30',
            ]);

        $response->assertRedirect(route('admin.jam-presensi.index'));
        $response->assertSessionHasErrors('jam_masuk_selesai');

        // Kasus 2: Jam pulang sebelum jam masuk selesai
        $response2 = $this->actingAs($admin)
            ->from(route('admin.jam-presensi.index'))
            ->put(route('admin.jam-presensi.update'), [
                'jam_masuk_mulai' => '07:30',
                'jam_masuk_selesai' => '08:00',
                'jam_pulang_mulai' => '07:45', // Invalid: sebelum 08:00
                'jam_pulang_selesai' => '18:30',
            ]);

        $response2->assertRedirect(route('admin.jam-presensi.index'));
        $response2->assertSessionHasErrors('jam_pulang_mulai');

        // Kasus 3: Jam tutup sebelum jam pulang mulai
        $response3 = $this->actingAs($admin)
            ->from(route('admin.jam-presensi.index'))
            ->put(route('admin.jam-presensi.update'), [
                'jam_masuk_mulai' => '07:30',
                'jam_masuk_selesai' => '08:00',
                'jam_pulang_mulai' => '16:00',
                'jam_pulang_selesai' => '15:00', // Invalid: sebelum 16:00
            ]);

        $response3->assertRedirect(route('admin.jam-presensi.index'));
        $response3->assertSessionHasErrors('jam_pulang_selesai');
    }

    public function test_non_admin_cannot_access_or_update_jam_presensi(): void
    {
        $magang = $this->createMagangUser();
        $pembimbing = $this->createPembimbingUser();

        // Unauthenticated
        $this->get(route('admin.jam-presensi.index'))->assertRedirect(route('login'));
        $this->put(route('admin.jam-presensi.update'), [])->assertRedirect(route('login'));

        // Magang (403 forbidden)
        $this->actingAs($magang)->get(route('admin.jam-presensi.index'))->assertForbidden();
        $this->actingAs($magang)->put(route('admin.jam-presensi.update'), [])->assertForbidden();

        // Pembimbing (403 forbidden)
        $this->actingAs($pembimbing)->get(route('admin.jam-presensi.index'))->assertForbidden();
        $this->actingAs($pembimbing)->put(route('admin.jam-presensi.update'), [])->assertForbidden();
    }

    public function test_pengaturan_model_provides_formatted_hours(): void
    {
        $pengaturan = Pengaturan::getPengaturan();
        $pengaturan->update([
            'jam_masuk_mulai' => '07:30:00',
            'jam_masuk_selesai' => '08:00:00',
            'jam_pulang_mulai' => '16:00:00',
            'jam_pulang_selesai' => '18:30:00',
        ]);

        $this->assertEquals('07:30', $pengaturan->getJamMasukMulaiFormat(':'));
        $this->assertEquals('07.30', $pengaturan->getJamMasukMulaiFormat('.'));
        $this->assertEquals('08:00', $pengaturan->getJamMasukSelesaiFormat(':'));
        $this->assertEquals('16:00', $pengaturan->getJamPulangMulaiFormat(':'));
        $this->assertEquals('18:30', $pengaturan->getJamPulangSelesaiFormat(':'));
        $this->assertEquals('18.30', $pengaturan->getJamPulangSelesaiFormat('.'));
    }
}
