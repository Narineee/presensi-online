<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    /**
     * Nama tabel dalam basis data.
     */
    protected $table = 'pengaturan';

    /**
     * Atribut yang dapat diisi secara massal.
     */
    protected $fillable = [
        'nama_instansi',
        'nama_aplikasi',
        'nama_kepala_dinas',
        'nip_kepala_dinas',
        'jabatan_kepala_dinas',
        'pangkat_golongan',
        'kota_surat',
        'alamat_instansi',
        'telepon',
        'email',
        'website',
        'jam_masuk_mulai',
        'jam_masuk_selesai',
        'jam_pulang_mulai',
        'jam_pulang_selesai',
    ];

    /**
     * Mengambil data pengaturan sistem utama (singleton record).
     */
    public static function getPengaturan(): self
    {
        return static::firstOrCreate([], [
            'nama_instansi' => 'Dinas Komunikasi dan Informatika',
            'nama_aplikasi' => 'Sistem Presensi & Aktivitas Digital',
            'nama_kepala_dinas' => 'Dr. H. Asep Saepudin, M.Si',
            'nip_kepala_dinas' => '19720315 199803 1 004',
            'jabatan_kepala_dinas' => 'Kepala Dinas',
            'pangkat_golongan' => 'Pembina Utama Muda (IV/c)',
            'kota_surat' => 'Banjarbaru',
            'alamat_instansi' => 'Jl. Panglima Batur No. 1, Kota Banjarbaru, Kalimantan Selatan',
            'telepon' => '(0511) 4772555',
            'email' => 'diskominfo@banjarbarukota.go.id',
            'website' => 'https://diskominfo.banjarbarukota.go.id',
            'jam_masuk_mulai' => '07:30:00',
            'jam_masuk_selesai' => '08:00:00',
            'jam_pulang_mulai' => '16:00:00',
            'jam_pulang_selesai' => '18:30:00',
        ]);
    }

    /**
     * Format jam (H:i) dari kolom waktu tertentu.
     */
    public function formatJam(string $field, string $separator = ':'): string
    {
        $val = $this->{$field} ?? null;
        if (! $val) {
            return match ($field) {
                'jam_masuk_mulai' => '07'.$separator.'30',
                'jam_masuk_selesai' => '08'.$separator.'00',
                'jam_pulang_mulai' => '16'.$separator.'00',
                'jam_pulang_selesai' => '18'.$separator.'30',
                default => '00'.$separator.'00',
            };
        }

        $formatted = substr((string) $val, 0, 5);
        if ($separator !== ':') {
            $formatted = str_replace(':', $separator, $formatted);
        }

        return $formatted;
    }

    public function getJamMasukMulaiFormat(string $separator = ':'): string
    {
        return $this->formatJam('jam_masuk_mulai', $separator);
    }

    public function getJamMasukSelesaiFormat(string $separator = ':'): string
    {
        return $this->formatJam('jam_masuk_selesai', $separator);
    }

    public function getJamPulangMulaiFormat(string $separator = ':'): string
    {
        return $this->formatJam('jam_pulang_mulai', $separator);
    }

    public function getJamPulangSelesaiFormat(string $separator = ':'): string
    {
        return $this->formatJam('jam_pulang_selesai', $separator);
    }

    /**
     * Mengonversi string waktu (H:i atau H:i:s) menjadi objek Carbon pada tanggal tertentu.
     */
    public function parseTimeToCarbon(string $field, ?Carbon $baseDate = null, string $fallback = '00:00:00'): Carbon
    {
        $base = $baseDate ? $baseDate->copy() : Carbon::now();
        $timeStr = (string) ($this->{$field} ?? $fallback);

        $parts = explode(':', $timeStr);
        $hour = isset($parts[0]) ? (int) $parts[0] : 0;
        $minute = isset($parts[1]) ? (int) $parts[1] : 0;
        $second = isset($parts[2]) ? (int) $parts[2] : 0;

        return $base->setTime($hour, $minute, $second);
    }

    public function getBukaMasukCarbon(?Carbon $baseDate = null): Carbon
    {
        return $this->parseTimeToCarbon('jam_masuk_mulai', $baseDate, '07:30:00');
    }

    public function getBatasMasukCarbon(?Carbon $baseDate = null): Carbon
    {
        return $this->parseTimeToCarbon('jam_masuk_selesai', $baseDate, '08:00:00');
    }

    public function getBukaPulangCarbon(?Carbon $baseDate = null): Carbon
    {
        return $this->parseTimeToCarbon('jam_pulang_mulai', $baseDate, '16:00:00');
    }

    public function getTutupPresensiCarbon(?Carbon $baseDate = null): Carbon
    {
        return $this->parseTimeToCarbon('jam_pulang_selesai', $baseDate, '18:30:00');
    }
}
