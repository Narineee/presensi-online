<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class SertifikatTemplate extends Model
{
    /**
     * Nama tabel dalam basis data.
     */
    protected $table = 'sertifikat_template';

    /**
     * Atribut yang dapat diisi secara massal.
     */
    protected $fillable = [
        'tahun',
        'nama_periode',
        'background_path',
        'logo_path',
        'tipe_layout',
        'posisi_vertikal',
        'margin_atas_mm',
        'nama_penandatangan',
        'nip_penandatangan',
        'jabatan_penandatangan',
        'pangkat_penandatangan',
        'nomor_surat_format',
        'is_aktif',
        'keterangan',
    ];

    /**
     * Tipe data atribut.
     */
    protected $casts = [
        'tahun' => 'integer',
        'is_aktif' => 'boolean',
        'margin_atas_mm' => 'integer',
    ];

    /**
     * Relasi ke peserta magang yang di-assign secara manual ke template ini.
     */
    public function magangs(): HasMany
    {
        return $this->hasMany(Magang::class, 'sertifikat_template_id');
    }

    /**
     * Mendapatkan posisi margin atas (mm) untuk kartu/konten teks sertifikat.
     * Base default: 22mm (seimbang pas di tengah kanvas A4 Landscape 210mm).
     */
    public function getCardTopMmAttribute(): float
    {
        $baseTop = 22.0;
        $offset = match ($this->posisi_vertikal) {
            'atas' => -10.0,
            'bawah' => 10.0,
            'kustom' => (float) ($this->margin_atas_mm ?? 0),
            default => (float) ($this->margin_atas_mm ?? 0),
        };

        return (float) max(5.0, min(45.0, $baseTop + $offset));
    }

    /**
     * Mendapatkan label ramah pengguna untuk posisi vertikal teks.
     */
    public function getLabelPosisiVertikalAttribute(): string
    {
        return match ($this->posisi_vertikal) {
            'atas' => 'Naik ke Atas (-10 mm)',
            'bawah' => 'Turun ke Bawah (+10 mm)',
            'kustom' => 'Kustom ('.($this->margin_atas_mm >= 0 ? '+' : '').$this->margin_atas_mm.' mm)',
            default => 'Pas di Tengah (Standar)',
        };
    }

    /**
     * Mendapatkan nama penandatangan efektif untuk periode ini.
     */
    public function getEffectiveNamaPenandatanganAttribute(): string
    {
        if (! empty($this->nama_penandatangan)) {
            return $this->nama_penandatangan;
        }

        return Pengaturan::getPengaturan()->nama_kepala_dinas ?? 'Kepala Dinas';
    }

    /**
     * Mendapatkan NIP penandatangan efektif untuk periode ini.
     */
    public function getEffectiveNipPenandatanganAttribute(): string
    {
        if (! empty($this->nip_penandatangan)) {
            return (string) $this->nip_penandatangan;
        }

        return (string) (Pengaturan::getPengaturan()->nip_kepala_dinas ?? '-');
    }

    /**
     * Mendapatkan jabatan penandatangan efektif untuk periode ini.
     */
    public function getEffectiveJabatanPenandatanganAttribute(): string
    {
        if (! empty($this->jabatan_penandatangan)) {
            return $this->jabatan_penandatangan;
        }

        $pengaturan = Pengaturan::getPengaturan();

        return ($pengaturan->jabatan_kepala_dinas && $pengaturan->jabatan_kepala_dinas !== 'Kepala Dinas')
            ? $pengaturan->jabatan_kepala_dinas
            : 'Kepala '.($pengaturan->nama_instansi ?? 'Dinas Komunikasi dan Informatika');
    }

    /**
     * Mendapatkan pangkat / golongan penandatangan efektif untuk periode ini.
     */
    public function getEffectivePangkatPenandatanganAttribute(): string
    {
        if (! empty($this->pangkat_penandatangan)) {
            return $this->pangkat_penandatangan;
        }

        return Pengaturan::getPengaturan()->pangkat_golongan ?? 'Pembina Utama Muda';
    }

    /**
     * Memeriksa apakah template memiliki gambar background kustom.
     */
    public function hasCustomBackground(): bool
    {
        return ! empty($this->background_path) && ! empty($this->background_absolute_path);
    }

    /**
     * Memeriksa apakah template memiliki gambar logo kustom.
     */
    public function hasCustomLogo(): bool
    {
        return ! empty($this->logo_path) && ! empty($this->logo_absolute_path);
    }

    /**
     * Mendapatkan path absolut berkas logo di server.
     */
    public function getLogoAbsolutePathAttribute(): ?string
    {
        if (empty($this->logo_path)) {
            return null;
        }

        $publicPath = public_path($this->logo_path);
        if (file_exists($publicPath)) {
            return $publicPath;
        }

        $storagePath = storage_path('app/public/'.$this->logo_path);
        if (file_exists($storagePath)) {
            return $storagePath;
        }

        return null;
    }

    /**
     * Mendapatkan URL publik logo untuk tampilan web.
     */
    public function getLogoUrlAttribute(): ?string
    {
        if (empty($this->logo_path)) {
            return null;
        }

        $publicPath = public_path($this->logo_path);
        if (file_exists($publicPath)) {
            return asset($this->logo_path);
        }

        if (Storage::disk('public')->exists($this->logo_path)) {
            return asset('storage/'.$this->logo_path);
        }

        return asset($this->logo_path);
    }

    /**
     * Mendapatkan representasi Base64 logo untuk rendering PDF mPDF.
     */
    public function getLogoBase64Attribute(): ?string
    {
        $absPath = $this->logo_absolute_path;
        if (! $absPath || ! file_exists($absPath)) {
            return null;
        }

        $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            default => 'image/png',
        };

        $data = file_get_contents($absPath);
        if ($data === false) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($data);
    }

    /**
     * Mendapatkan path absolut berkas background di server.
     */
    public function getBackgroundAbsolutePathAttribute(): ?string
    {
        if (empty($this->background_path)) {
            return null;
        }

        // 1. Cek di direktori public (misal images/sertifikat/templates/...)
        $publicPath = public_path($this->background_path);
        if (file_exists($publicPath)) {
            return $publicPath;
        }

        // 2. Cek di storage/app/public
        $storagePath = storage_path('app/public/'.$this->background_path);
        if (file_exists($storagePath)) {
            return $storagePath;
        }

        return null;
    }

    /**
     * Mendapatkan URL publik untuk tampilan web.
     */
    public function getBackgroundUrlAttribute(): ?string
    {
        if (empty($this->background_path)) {
            return null;
        }

        $publicPath = public_path($this->background_path);
        if (file_exists($publicPath)) {
            return asset($this->background_path);
        }

        if (Storage::disk('public')->exists($this->background_path)) {
            return asset('storage/'.$this->background_path);
        }

        return asset($this->background_path);
    }

    /**
     * Mendapatkan representasi Base64 untuk rendering PDF mPDF yang aman dan bebas kegagalan jaringan.
     */
    public function getBackgroundBase64Attribute(): ?string
    {
        $absPath = $this->background_absolute_path;
        if (! $absPath || ! file_exists($absPath)) {
            return null;
        }

        $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        $data = file_get_contents($absPath);
        if ($data === false) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($data);
    }

    /**
     * Menghitung perkiraan jumlah peserta magang pada tahun periode ini.
     */
    public function getJumlahPesertaAttribute(): int
    {
        return Magang::where(function ($query) {
            $query->where('sertifikat_template_id', $this->id)
                ->orWhere(function ($q) {
                    $q->whereNull('sertifikat_template_id')
                        ->where(function ($sub) {
                            $sub->whereYear('tanggal_selesai', $this->tahun)
                                ->orWhere(function ($fallback) {
                                    $fallback->whereNull('tanggal_selesai')
                                        ->whereYear('tanggal_mulai', $this->tahun);
                                });
                        });
                });
        })->count();
    }

    /**
     * Resolusi template terbaik untuk peserta magang tertentu berdasarkan tahun periodenya.
     * Peserta tahun A akan selalu mendapatkan template tahun A.
     */
    public static function resolveForMagang(Magang $magang): ?self
    {
        // 1. Prioritaskan jika peserta sudah dikunci ke template ID tertentu
        if ($magang->sertifikat_template_id) {
            $assigned = static::find($magang->sertifikat_template_id);
            if ($assigned) {
                return $assigned;
            }
        }

        // 2. Ambil tahun periode peserta magang (Tahun A)
        $tahun = null;
        if ($magang->tanggal_selesai) {
            $tahun = (int) Carbon::parse($magang->tanggal_selesai)->format('Y');
        } elseif ($magang->tanggal_mulai) {
            $tahun = (int) Carbon::parse($magang->tanggal_mulai)->format('Y');
        } elseif ($magang->created_at) {
            $tahun = (int) $magang->created_at->format('Y');
        } else {
            $tahun = (int) date('Y');
        }

        // 3. Cari template yang persis untuk tahun tersebut (Tahun A -> Template A)
        // Jangan mengambil template tahun lain (misal tahun B) agar peserta tahun A tetap terisolasi.
        return static::where('tahun', $tahun)->first();
    }
}
