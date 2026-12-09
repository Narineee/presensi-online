<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class RiwayatKepalaDinas extends Model
{
    /**
     * Nama tabel dalam basis data.
     */
    protected $table = 'riwayat_kepala_dinas';

    /**
     * Atribut yang dapat diisi secara massal.
     */
    protected $fillable = [
        'nama_kepala_dinas',
        'nip_kepala_dinas',
        'jabatan_kepala_dinas',
        'pangkat_golongan',
        'mulai_menjabat_at',
        'selesai_menjabat_at',
        'is_aktif',
    ];

    /**
     * Tipe data atribut.
     */
    protected $casts = [
        'mulai_menjabat_at' => 'datetime',
        'selesai_menjabat_at' => 'datetime',
        'is_aktif' => 'boolean',
    ];

    /**
     * Menginisialisasi riwayat pimpinan dari pengaturan aktif dan snapshot magang terdahulu jika tabel masih kosong.
     */
    public static function ensureSynced(Pengaturan $pengaturan): void
    {
        if (static::count() > 0) {
            return;
        }

        $riwayatTerdahulu = Magang::query()
            ->select('penandatangan_nama', 'penandatangan_nip', 'penandatangan_jabatan', 'penandatangan_pangkat')
            ->whereNotNull('penandatangan_nama')
            ->where('penandatangan_nama', '!=', '')
            ->where('penandatangan_nama', '!=', (string) $pengaturan->nama_kepala_dinas)
            ->distinct()
            ->get();

        $waktuTutup = $pengaturan->updated_at ?? Carbon::now();

        foreach ($riwayatTerdahulu as $lama) {
            static::create([
                'nama_kepala_dinas' => $lama->penandatangan_nama,
                'nip_kepala_dinas' => $lama->penandatangan_nip,
                'jabatan_kepala_dinas' => $lama->penandatangan_jabatan ?: 'Kepala '.($pengaturan->nama_instansi ?? 'Dinas Komunikasi dan Informatika'),
                'pangkat_golongan' => $lama->penandatangan_pangkat,
                'mulai_menjabat_at' => null,
                'selesai_menjabat_at' => $waktuTutup,
                'is_aktif' => false,
            ]);
        }

        if (! empty($pengaturan->nama_kepala_dinas)) {
            static::create([
                'nama_kepala_dinas' => $pengaturan->nama_kepala_dinas,
                'nip_kepala_dinas' => $pengaturan->nip_kepala_dinas,
                'jabatan_kepala_dinas' => $pengaturan->jabatan_kepala_dinas ?: 'Kepala Dinas',
                'pangkat_golongan' => $pengaturan->pangkat_golongan,
                'mulai_menjabat_at' => $pengaturan->updated_at ?? $pengaturan->created_at ?? Carbon::now(),
                'selesai_menjabat_at' => null,
                'is_aktif' => true,
            ]);
        }
    }

    /**
     * Mencatat pergantian kepala dinas saat pengaturan diperbarui.
     *
     * @param  array<string, mixed>  $dataBaru
     */
    public static function catatPergantian(Pengaturan $pengaturanLama, array $dataBaru): self
    {
        static::ensureSynced($pengaturanLama);

        $now = Carbon::now();

        static::where('is_aktif', true)->update([
            'is_aktif' => false,
            'selesai_menjabat_at' => $now,
        ]);

        return static::create([
            'nama_kepala_dinas' => $dataBaru['nama_kepala_dinas'],
            'nip_kepala_dinas' => $dataBaru['nip_kepala_dinas'] ?? null,
            'jabatan_kepala_dinas' => $dataBaru['jabatan_kepala_dinas'],
            'pangkat_golongan' => $dataBaru['pangkat_golongan'] ?? null,
            'mulai_menjabat_at' => $now,
            'selesai_menjabat_at' => null,
            'is_aktif' => true,
        ]);
    }
}
