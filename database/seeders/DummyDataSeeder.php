<?php

namespace Database\Seeders;

use App\Models\Aktivitas;
use App\Models\AktivitasDetail;
use App\Models\Magang;
use App\Models\Pembimbing;
use App\Models\PenempatanMagang;
use App\Models\Presensi;
use App\Models\RencanaKerja;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DummyDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function () {
            $this->seedData();
        });
    }

    private function seedData(): void
    {
        // 1. Update Unit Kerja Pembimbing agar sesuai bidang masing-masing
        // Pembimbing 1 (Adam): Sub Bagian Umum & Kepegawaian (Divisi ID 3, Sekretariat)
        // Pembimbing 2 (Fauzi): Seksi Pengembangan Aplikasi (Divisi ID 12, Bidang Aplikasi Informatika)
        $pembimbing1 = Pembimbing::find(1);
        $pembimbing2 = Pembimbing::find(2);

        if (! $pembimbing1 || ! $pembimbing2) {
            $this->command?->error('Kedua pembimbing (ID 1 & 2) harus ada di database.');

            return;
        }

        $pembimbing1->update([
            'divisi_id' => 3, // Sub Bagian Umum & Kepegawaian
            'jabatan' => 'Kepala Sub Bagian Umum & Kepegawaian',
        ]);

        $pembimbing2->update([
            'divisi_id' => 12, // Seksi Pengembangan Aplikasi (Bidang Aplikasi Informatika)
            'jabatan' => 'Pranata Komputer Ahli Muda / Pembimbing Aplikasi',
        ]);

        // 2. Setup Peserta Magang & Penempatan
        // ATURAN BAKU: Pembimbing dan Unit Kerja SELALU BERELASI.
        // Binaan Adam otomatis di Sub Bagian Umum & Kepegawaian (Divisi ID 3).
        // Binaan Fauzi otomatis di Seksi Pengembangan Aplikasi (Divisi ID 12).
        $periodeMulai = '2026-09-01';
        $periodeSelesai = '2026-11-30';

        // Bersihkan data lama peserta agar tidak ada data rencana/aktivitas yang bentrok
        $targetMagangIds = [1, 3, 7, 8, 9];
        $targetPenggunaIds = [3, 5, 9, 10, 12];

        $oldAktivitasIds = Aktivitas::whereIn('pengguna_id', $targetPenggunaIds)->pluck('id');
        AktivitasDetail::whereIn('aktivitas_id', $oldAktivitasIds)->delete();
        Aktivitas::whereIn('id', $oldAktivitasIds)->delete();
        RencanaKerja::whereIn('magang_id', $targetMagangIds)->delete();
        PenempatanMagang::whereIn('magang_id', $targetMagangIds)->delete();

        $internsConfig = [
            // ==========================================
            // KELOMPOK PEMBIMBING 1: ADAM
            // UNIT KERJA: Sub Bagian Umum & Kepegawaian (ID: 3)
            // ==========================================
            1 => [
                'nama' => 'Hasnia',
                'pembimbing_id' => 1,
                'divisi_id' => 3, // Sub Bagian Umum & Kepegawaian
                'rencana_kerja' => [
                    [
                        'judul' => 'Digitalisasi dan Penataan Arsip Berkas Kepegawaian',
                        'deskripsi' => 'Melakukan pemindaian, verifikasi kelengkapan berkas fisik, dan pengarsipan digital SK serta dokumen kepegawaian ASN dinas.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Pengelolaan Registrasi Surat Masuk dan Disposisi Surat Keluar',
                        'deskripsi' => 'Mencatat agenda surat dinas masuk, verifikasi lembar disposisi pimpinan, dan pengiriman surat resmi ke instansi terkait.',
                        'status' => 'aktif',
                    ],
                    [
                        'judul' => 'Rekapitulasi Presensi Mingguan dan Layanan Administrasi Kantor',
                        'deskripsi' => 'Menghimpun daftar kehadiran harian, pemeriksaan form ketidakhadiran pegawai, dan rekap laporan berkala mingguan.',
                        'status' => 'aktif',
                    ],
                    [
                        'judul' => 'Penyusunan Format Draf Surat Tugas dan Keputusan (SK) Kedinasan',
                        'deskripsi' => 'Menyusun draf surat perintah tugas koordinasi dan template format keputusan dinas sesuai tata naskah dinas.',
                        'status' => 'aktif',
                    ],
                    [
                        'judul' => 'Pendampingan Layanan Informasi Tamu Dinas dan Front Office',
                        'deskripsi' => 'Melayani registrasi buku tamu kedinasan, penyerahan identitas tamu, dan pengisian survei kepuasan pelayanan kantor.',
                        'status' => 'aktif',
                    ],
                ],
                'aktivitas_list' => [
                    [
                        'tgl' => '2026-10-05',
                        'rk_idx' => 0,
                        'deskripsi' => 'Scanning dan input metadata arsip SK kenaikan pangkat pegawai dinas ke sistem digital.',
                        'catatan' => 'Pekerjaan rapi, pastikan nomor SK tercatat jelas.',
                    ],
                    [
                        'tgl' => '2026-10-06',
                        'rk_idx' => 0,
                        'deskripsi' => 'Melakukan verifikasi kelengkapan berkas digital permohonan cuti tahunan pegawai.',
                        'catatan' => 'Bagus, teruskan pengarsipan berkas lainnya.',
                    ],
                    [
                        'tgl' => '2026-10-07',
                        'rk_idx' => 1,
                        'deskripsi' => 'Pencatatan 15 surat masuk dari instansi eksternal ke dalam buku agenda digital dinas.',
                        'catatan' => 'Data nomor surat dan asal instansi telah sesuai.',
                    ],
                    [
                        'tgl' => '2026-10-08',
                        'rk_idx' => 1,
                        'deskripsi' => 'Menyiapkan lembar disposisi pimpinan dinas untuk surat undangan koordinasi lintas OPD.',
                        'catatan' => 'Format lembar disposisi sudah tepat.',
                    ],
                    [
                        'tgl' => '2026-10-09',
                        'rk_idx' => 2,
                        'deskripsi' => 'Rekapitulasi absensi mingguan pegawai ASN dan tenaga kontrak bulan berjalan.',
                        'catatan' => 'Rekapitulasi akurat dan informatif.',
                    ],
                    [
                        'tgl' => '2026-10-12',
                        'rk_idx' => 2,
                        'deskripsi' => 'Pemeriksaan ulang berkas fisik surat keterangan sakit dan izin pegawai untuk arsip presensi.',
                        'catatan' => 'Berkas lampiran lengkap terarsip.',
                    ],
                    [
                        'tgl' => '2026-10-13',
                        'rk_idx' => 3,
                        'deskripsi' => 'Menyusun draf surat perintah tugas (SPT) kegiatan bimbingan teknis SPBE.',
                        'catatan' => 'Draf telah diperiksa dan disetujui.',
                    ],
                    [
                        'tgl' => '2026-10-14',
                        'rk_idx' => 3,
                        'deskripsi' => 'Finalisasi penomoran SPT dan koordinasi dengan kasubbag umum & kepegawaian.',
                        'catatan' => 'Koordinasi berjalan efektif.',
                    ],
                    [
                        'tgl' => '2026-10-15',
                        'rk_idx' => 4,
                        'deskripsi' => 'Pelayanan registrasi tamu kedinasan dan penyerahan tanda pengenal tamu kantor.',
                        'catatan' => 'Pelayanan front office sopan dan teratur.',
                    ],
                    [
                        'tgl' => '2026-10-16',
                        'rk_idx' => 4,
                        'deskripsi' => 'Pendataan kuesioner evaluasi kepuasan tamu terhadap pelayanan administrasi dinas.',
                        'catatan' => null, // Belum divalidasi / pending review
                    ],
                ],
            ],

            3 => [
                'nama' => 'Acha',
                'pembimbing_id' => 1,
                'divisi_id' => 3, // Sub Bagian Umum & Kepegawaian (Relasi dengan Pembimbing Adam)
                'rencana_kerja' => [
                    [
                        'judul' => 'Penataan dan Registrasi Berkas Kepegawaian Masuk',
                        'deskripsi' => 'Membantu inventarisasi data personalia pegawai dinas dan pemilahan berkas usulan kenaikan gaji berkala.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Pengelolaan Agenda Surat Dinas dan Distribusi Lembar Disposisi',
                        'deskripsi' => 'Pencatatan penomoran surat kedinasan keluar dan penyerahan surat ke masing-masing bidang terkait.',
                        'status' => 'aktif',
                    ],
                    [
                        'judul' => 'Verifikasi dan Rekapitulasi Presensi Kehadiran Harian ASN',
                        'deskripsi' => 'Membantu validasi data kehadiran pegawai pada aplikasi presensi terintegrasi subbag umum.',
                        'status' => 'aktif',
                    ],
                    [
                        'judul' => 'Digitalisasi Surat Masuk dan Berkas Administrasi Kantor',
                        'deskripsi' => 'Scanning dokumen fisik surat dinas untuk diunggah ke repositori digital kepegawaian.',
                        'status' => 'aktif',
                    ],
                    [
                        'judul' => 'Pelayanan Administrasi Persuratan dan Pelayanan Buku Tamu',
                        'deskripsi' => 'Melayani permohonan legalisir surat dan pengisian agenda kunjungan dinas.',
                        'status' => 'aktif',
                    ],
                ],
                'aktivitas_list' => [
                    [
                        'tgl' => '2026-10-05',
                        'rk_idx' => 0,
                        'deskripsi' => 'Pengecekan kelengkapan berkas usulan KGB (Kenaikan Gaji Berkala) 10 pegawai dinas.',
                        'catatan' => 'Berkas KGB lengkap dan sesuai syarat.',
                    ],
                    [
                        'tgl' => '2026-10-06',
                        'rk_idx' => 0,
                        'deskripsi' => 'Penataan fisik map berkas pegawai di ruang arsip kepegawaian subbag umum.',
                        'catatan' => 'Penyusunan berkas rapi memudahkan pencarian.',
                    ],
                    [
                        'tgl' => '2026-10-07',
                        'rk_idx' => 1,
                        'deskripsi' => 'Registrasi surat dinas keluar dan pembubuhan stempel dinas resmi.',
                        'catatan' => 'Nomor surat sudah sesuai buku register.',
                    ],
                    [
                        'tgl' => '2026-10-08',
                        'rk_idx' => 1,
                        'deskripsi' => 'Distribusi berkas surat edaran ke ruangan bidang dan sekretariat dinas.',
                        'catatan' => 'Distribusi surat terlaksana tepat waktu.',
                    ],
                    [
                        'tgl' => '2026-10-09',
                        'rk_idx' => 2,
                        'deskripsi' => 'Verifikasi data ketidakhadiran pegawai dan perekaman bukti izin dinas.',
                        'catatan' => 'Rekap data presensi valid.',
                    ],
                    [
                        'tgl' => '2026-10-12',
                        'rk_idx' => 2,
                        'deskripsi' => 'Membantu staf kepegawaian mencocokkan rekap presensi bulanan pegawai kontrak.',
                        'catatan' => 'Pencocokan data presensi teliti.',
                    ],
                    [
                        'tgl' => '2026-10-13',
                        'rk_idx' => 3,
                        'deskripsi' => 'Scanning surat keputusan (SK) mutasi pegawai dan pengelompokan folder PDF.',
                        'catatan' => 'Kualitas pindaian jernih dan terbaca.',
                    ],
                    [
                        'tgl' => '2026-10-14',
                        'rk_idx' => 3,
                        'deskripsi' => 'Upload arsip digital surat masuk ke google drive repositori kantor.',
                        'catatan' => 'Pemberian nama file konsisten.',
                    ],
                    [
                        'tgl' => '2026-10-15',
                        'rk_idx' => 4,
                        'deskripsi' => 'Pelayanan registrasi buku tamu dinas dan pengantaran tamu ke bidang tujuan.',
                        'catatan' => 'Pelayanan ramah dan komunikatif.',
                    ],
                    [
                        'tgl' => '2026-10-16',
                        'rk_idx' => 4,
                        'deskripsi' => 'Rekapitulasi daftar tamu kedinasan selama seminggu terakhir.',
                        'catatan' => null, // Pending review
                    ],
                ],
            ],

            // ==========================================
            // KELOMPOK PEMBIMBING 2: FAUZI
            // UNIT KERJA: Seksi Pengembangan Aplikasi (ID: 12, Bidang Aplikasi Informatika)
            // ==========================================
            8 => [
                'nama' => 'Subhan',
                'pembimbing_id' => 2,
                'divisi_id' => 12, // Seksi Pengembangan Aplikasi (Relasi dengan Pembimbing Fauzi)
                'rencana_kerja' => [
                    [
                        'judul' => 'Analisis Kebutuhan Sistem & Perancangan Desain UI/UX Presensi Digital',
                        'deskripsi' => 'Menganalisis alur bisnis presensi dinas, perancangan diagram alir, dan pembuatan desain antarmuka interaktif.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Pengembangan Modul Pelaporan Aktivitas & Validasi Pembimbing',
                        'deskripsi' => 'Implementasi form input aktivitas harian, relasi rencana kerja, dan panel persetujuan pembimbing.',
                        'status' => 'aktif',
                    ],
                    [
                        'judul' => 'Integrasi Pengenalan Wajah (Face Recognition) & Geolocation Mobile',
                        'deskripsi' => 'Pemasangan library biometrik wajah, perhitungan threshold kemiripan, dan validasi radius GPS kantor.',
                        'status' => 'aktif',
                    ],
                    [
                        'judul' => 'Pengujian Sistem (Black-box Testing) dan Optimasi Kinerja Database',
                        'deskripsi' => 'Uji coba skenario fungsionalitas aplikasi presensi, profiling kueri, dan perbaikan indeks basis data.',
                        'status' => 'aktif',
                    ],
                    [
                        'judul' => 'Penyusunan Dokumentasi API & Panduan Manual Penggunaan Sistem',
                        'deskripsi' => 'Menyusun dokumentasi teknis arsitektur sistem dan buku manual panduan operasional pengguna.',
                        'status' => 'aktif',
                    ],
                ],
                'aktivitas_list' => [
                    [
                        'tgl' => '2026-10-05',
                        'rk_idx' => 0,
                        'deskripsi' => 'Wawancara kebutuhan pengguna dan pembuatan wireframe antarmuka absensi digital.',
                        'catatan' => 'Desain wireframe sudah merefleksikan alur presensi dinas.',
                    ],
                    [
                        'tgl' => '2026-10-06',
                        'rk_idx' => 0,
                        'deskripsi' => 'Pembuatan mockup high-fidelity dashboard peserta magang menggunakan Tailwind CSS.',
                        'catatan' => 'Palet warna dan tata letak responsif sudah baik.',
                    ],
                    [
                        'tgl' => '2026-10-07',
                        'rk_idx' => 1,
                        'deskripsi' => 'Pembuatan form input rencana kerja dan rincian aktivitas harian peserta magang.',
                        'catatan' => 'Validasi form berjalan dengan sempurna.',
                    ],
                    [
                        'tgl' => '2026-10-08',
                        'rk_idx' => 1,
                        'deskripsi' => 'Implementasi alur validasi persetujuan dan catatan masukan aktivitas dari pembimbing.',
                        'catatan' => 'Fitur validasi interaktif dan user friendly.',
                    ],
                    [
                        'tgl' => '2026-10-09',
                        'rk_idx' => 2,
                        'deskripsi' => 'Integrasi library face-api.js untuk perekaman titik koordinat descriptor wajah.',
                        'catatan' => 'Deteksi wajah responsif di berbagai pencahayaan.',
                    ],
                    [
                        'tgl' => '2026-10-12',
                        'rk_idx' => 2,
                        'deskripsi' => 'Kalibrasi ambang batas Euclidean distance pencocokan wajah dan penanganan foto blur.',
                        'catatan' => 'Akurasi pencocokan wajah meningkat optimal.',
                    ],
                    [
                        'tgl' => '2026-10-13',
                        'rk_idx' => 2,
                        'deskripsi' => 'Implementasi penghitungan radius geofencing GPS terhadap titik koordinat kantor dinas.',
                        'catatan' => 'Radius toleransi lokasi 40 meter sudah sesuai aturan dinas.',
                    ],
                    [
                        'tgl' => '2026-10-14',
                        'rk_idx' => 3,
                        'deskripsi' => 'Pengujian fungsionalitas alur presensi masuk dan keluar pada perangkat mobile.',
                        'catatan' => 'Hasil pengujian black-box valid dan nihil error.',
                    ],
                    [
                        'tgl' => '2026-10-15',
                        'rk_idx' => 3,
                        'deskripsi' => 'Profiling query rekapitulasi presensi dan penambahan indeks foreign key.',
                        'catatan' => 'Kecepatan kueri laporan meningkat signifikan.',
                    ],
                    [
                        'tgl' => '2026-10-16',
                        'rk_idx' => 4,
                        'deskripsi' => 'Penyusunan kerangka buku panduan pengguna (user manual) aplikasi presensi digital.',
                        'catatan' => null, // Pending review
                    ],
                ],
            ],

            7 => [
                'nama' => 'Herli',
                'pembimbing_id' => 2,
                'divisi_id' => 12, // Seksi Pengembangan Aplikasi (Relasi dengan Pembimbing Fauzi)
                'rencana_kerja' => [
                    [
                        'judul' => 'Perancangan Struktur Basis Data & Relasi Multi-Pembimbing Magang',
                        'deskripsi' => 'Merancang skema tabel database, normalisasi relasi, dan isolasi riwayat penilaian per pembimbing.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Implementasi Modul Pengajuan Izin dan Validasi Lampiran Surat Dokter',
                        'deskripsi' => 'Membangun formulir permohonan izin/sakit, unggah bukti lampiran, dan verifikasi pembimbing.',
                        'status' => 'aktif',
                    ],
                    [
                        'judul' => 'Pengembangan Fitur Rekapitulasi Presensi & Cetak Dokumen PDF/Excel',
                        'deskripsi' => 'Membuat fitur filter tanggal presensi, kalkulasi akumulasi keterlambatan, dan ekspor laporan resmi.',
                        'status' => 'aktif',
                    ],
                    [
                        'judul' => 'Audit Keamanan Aplikasi (Role Authorization & Middleware Protection)',
                        'deskripsi' => 'Penguatan otentikasi sesi login, validasi otorisasi role pengguna, dan proteksi brute force.',
                        'status' => 'aktif',
                    ],
                    [
                        'judul' => 'Konfigurasi Environment Server Staging & Pemantauan Performa Web',
                        'deskripsi' => 'Penyiapan konfigurasi server lokal, migrasi database seeder, dan uji stres konkurensi.',
                        'status' => 'aktif',
                    ],
                ],
                'aktivitas_list' => [
                    [
                        'tgl' => '2026-10-05',
                        'rk_idx' => 0,
                        'deskripsi' => 'Perancangan skema relasi tabel penempatan_magang dan penyesuaian foreign key.',
                        'catatan' => 'Struktur ERD rapi dan sesuai kebutuhan multi-pembimbing.',
                    ],
                    [
                        'tgl' => '2026-10-06',
                        'rk_idx' => 0,
                        'deskripsi' => 'Penyusunan migration script Laravel dan pengujian integritas cascade database.',
                        'catatan' => 'Migration berjalan mulus tanpa error relasi.',
                    ],
                    [
                        'tgl' => '2026-10-07',
                        'rk_idx' => 1,
                        'deskripsi' => 'Pembuatan form pengajuan izin/sakit mandiri dengan upload berkas surat dokter.',
                        'catatan' => 'Validasi mime type dan limit ukuran berkas sudah tepat.',
                    ],
                    [
                        'tgl' => '2026-10-08',
                        'rk_idx' => 1,
                        'deskripsi' => 'Implementasi filter status verifikasi pengajuan izin pada dashboard pembimbing.',
                        'catatan' => 'Navigasi filter status izin mudah dioperasikan.',
                    ],
                    [
                        'tgl' => '2026-10-09',
                        'rk_idx' => 2,
                        'deskripsi' => 'Pembuatan template Blade cetak rekapitulasi presensi bulanan berformat resmi dinas.',
                        'catatan' => 'Kop dinas dan tata letak cetak rapi sesuai standar instansi.',
                    ],
                    [
                        'tgl' => '2026-10-12',
                        'rk_idx' => 2,
                        'deskripsi' => 'Penyesuaian tanda tangan elektronik dinamis pimpinan dinas dan pembimbing lapangan.',
                        'catatan' => 'Penempatan tanda tangan presisi.',
                    ],
                    [
                        'tgl' => '2026-10-13',
                        'rk_idx' => 3,
                        'deskripsi' => 'Review hak akses RoleMiddleware dan pencegahan direct URL traversal antar role.',
                        'catatan' => 'Proteksi middleware sangat ketat dan aman.',
                    ],
                    [
                        'tgl' => '2026-10-14',
                        'rk_idx' => 3,
                        'deskripsi' => 'Penerapan sanitasi input formulir dan penambahan rate limiter percobaan login.',
                        'catatan' => 'Keamanan formulir lolos uji penetrasi sederhana.',
                    ],
                    [
                        'tgl' => '2026-10-15',
                        'rk_idx' => 4,
                        'deskripsi' => 'Konfigurasi environment PHP dan penyesuaian parameter opcache web server.',
                        'catatan' => 'Waktu respons aplikasi terasa lebih kencang.',
                    ],
                    [
                        'tgl' => '2026-10-16',
                        'rk_idx' => 4,
                        'deskripsi' => 'Pengujian kompabilitas lintas browser (Chrome, Edge, Firefox) pada sistem operasi berbeda.',
                        'catatan' => null, // Pending review
                    ],
                ],
            ],

            9 => [
                'nama' => 'Meli',
                'pembimbing_id' => 2,
                'divisi_id' => 12, // Seksi Pengembangan Aplikasi (Relasi dengan Pembimbing Fauzi - Bidang Aplikasi Informatika)
                'rencana_kerja' => [
                    [
                        'judul' => 'Pengujian Fungsionalitas Modul Aplikasi & Pencatatan Bug (QA Testing)',
                        'deskripsi' => 'Melakukan pengujian skenario fungsional fitur presensi digital dan dokumentasi bug sistem.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Penyusunan Mock Data & Entri Data Master Sistem Informasi',
                        'deskripsi' => 'Menginput data konfigurasi master kriteria penilaian, struktur unit, dan akun uji coba.',
                        'status' => 'aktif',
                    ],
                    [
                        'judul' => 'Desain Tata Letak Antarmuka & Pembuatan Aset Visual Aplikasi',
                        'deskripsi' => 'Merancang layout mockup, ikon visual, dan penyesuaian estetika tema aplikasi web.',
                        'status' => 'aktif',
                    ],
                    [
                        'judul' => 'Penyusunan Dokumentasi Pengguna & Kamus Data Basis Data',
                        'deskripsi' => 'Menyusun dokumen panduan operasional alur persetujuan aktivitas dan kamus data tabel.',
                        'status' => 'aktif',
                    ],
                    [
                        'judul' => 'Pendampingan Teknis Uji Coba Pengguna (User Acceptance Test / UAT)',
                        'deskripsi' => 'Mendampingi pengguna saat uji coba alur presensi mobile dan rekapitulasi kendala teknis.',
                        'status' => 'aktif',
                    ],
                ],
                'aktivitas_list' => [
                    [
                        'tgl' => '2026-10-05',
                        'rk_idx' => 0,
                        'deskripsi' => 'Pengujian alur presensi masuk dan verifikasi pesan peringatan saat koordinat GPS di luar radius.',
                        'catatan' => 'Pengujian teliti, skenario error berhasil tertangkap.',
                    ],
                    [
                        'tgl' => '2026-10-06',
                        'rk_idx' => 0,
                        'deskripsi' => 'Pencatatan laporan bug respon kamera pada browser mobile dan verifikasi perbaikan.',
                        'catatan' => 'Laporan bug detail dan mempermudah perbaikan.',
                    ],
                    [
                        'tgl' => '2026-10-07',
                        'rk_idx' => 1,
                        'deskripsi' => 'Entri data master kriteria penilaian magang sesuai keputusan kepala dinas.',
                        'catatan' => 'Data kriteria penilaian sudah sinkron.',
                    ],
                    [
                        'tgl' => '2026-10-08',
                        'rk_idx' => 1,
                        'deskripsi' => 'Verifikasi sinkronisasi unit kerja pembimbing dan divisi peserta magang.',
                        'catatan' => 'Relasi penempatan pembimbing dan unit kerja telah valid.',
                    ],
                    [
                        'tgl' => '2026-10-09',
                        'rk_idx' => 2,
                        'deskripsi' => 'Merancang desain ikon status presensi dan penyesuaian badge warna status.',
                        'catatan' => 'Tampilan badge informatif dan rapi.',
                    ],
                    [
                        'tgl' => '2026-10-12',
                        'rk_idx' => 2,
                        'deskripsi' => 'Uji coba responsivitas layout kartu statistik pada layar berukuran kecil.',
                        'catatan' => 'Desain responsif berjalan baik.',
                    ],
                    [
                        'tgl' => '2026-10-13',
                        'rk_idx' => 3,
                        'deskripsi' => 'Menyusun draft panduan alur validasi aktivitas harian bagi pembimbing lapangan.',
                        'catatan' => 'Panduan singkat dan mudah dimengerti.',
                    ],
                    [
                        'tgl' => '2026-10-14',
                        'rk_idx' => 3,
                        'deskripsi' => 'Dokumentasi struktur tabel basis data dan tipe data setiap kolom aplikasi.',
                        'catatan' => 'Kamus data lengkap dan terstruktur.',
                    ],
                    [
                        'tgl' => '2026-10-15',
                        'rk_idx' => 4,
                        'deskripsi' => 'Mendampingi pengujian mandiri alur login dan rekam aktivitas oleh pengguna.',
                        'catatan' => 'Proses pendampingan berjalan lancar.',
                    ],
                    [
                        'tgl' => '2026-10-16',
                        'rk_idx' => 4,
                        'deskripsi' => 'Rekapitulasi catatan masukan pengguna selama sesi uji coba sistem aplikasi.',
                        'catatan' => null, // Pending review
                    ],
                ],
            ],
        ];

        // 3. Eksekusi Seeding Peserta Magang
        foreach ($internsConfig as $magangId => $cfg) {
            $magang = Magang::with('pengguna')->find($magangId);
            if (! $magang) {
                continue;
            }

            // Pastikan relasi pembimbing dan unit kerja selaras 100%
            $magang->update([
                'pembimbing_id' => $cfg['pembimbing_id'],
                'divisi_id' => $cfg['divisi_id'],
                'tanggal_mulai' => $periodeMulai,
                'tanggal_selesai' => $periodeSelesai,
                'status' => 'aktif',
            ]);

            // Aktifkan akun pengguna
            if ($magang->pengguna) {
                $magang->pengguna->update(['is_active' => true]);
            }

            // Catat riwayat penempatan resmi di tabel penempatan_magang
            PenempatanMagang::create([
                'magang_id' => $magang->id,
                'divisi_id' => $cfg['divisi_id'],
                'pembimbing_id' => $cfg['pembimbing_id'],
                'tanggal_mulai' => $periodeMulai,
                'tanggal_selesai' => $periodeSelesai,
            ]);

            // 4. Tambahkan 5 Rencana Kerja
            $createdRencanaIds = [];
            foreach ($cfg['rencana_kerja'] as $rkData) {
                $rk = RencanaKerja::create([
                    'magang_id' => $magang->id,
                    'pembimbing_id' => $cfg['pembimbing_id'],
                    'judul' => $rkData['judul'],
                    'deskripsi' => $rkData['deskripsi'],
                    'status' => $rkData['status'],
                ]);
                $createdRencanaIds[] = $rk;
            }

            // 5. Tambahkan 10 Aktivitas Harian
            $pembimbingObj = Pembimbing::find($cfg['pembimbing_id']);
            $validatorUserId = $pembimbingObj ? $pembimbingObj->pengguna_id : null;

            foreach ($cfg['aktivitas_list'] as $aktData) {
                $targetRk = $createdRencanaIds[$aktData['rk_idx']] ?? $createdRencanaIds[0];
                $isApproved = ! empty($aktData['catatan']);

                $ringkasanIsi = "• [{$targetRk->judul}]: Selesai\n\nDetail pengerjaan: {$aktData['deskripsi']}";

                $aktivitas = Aktivitas::create([
                    'pengguna_id' => $magang->pengguna_id,
                    'tanggal' => $aktData['tgl'],
                    'judul' => "Aktivitas Harian ({$targetRk->judul})",
                    'waktu_mulai' => '08:00:00',
                    'waktu_selesai' => '16:00:00',
                    'isi' => $ringkasanIsi,
                    'progress' => 100,
                    'status' => $isApproved ? 'approve' : 'pending',
                    'validated_by' => $isApproved ? $validatorUserId : null,
                    'validated_at' => $isApproved ? Carbon::parse($aktData['tgl'])->setTime(16, 30, 0) : null,
                    'catatan_validasi' => $aktData['catatan'],
                ]);

                // Buat rincian aktivitas detail
                AktivitasDetail::create([
                    'aktivitas_id' => $aktivitas->id,
                    'rencana_kerja_id' => $targetRk->id,
                    'rencana_kerja_snapshot' => $targetRk->judul,
                    'progres' => 'Selesai',
                    'alasan' => null,
                ]);
            }

            // 6. Data Presensi Realistis untuk Seluruh Hari Kerja di Bulan Oktober 2026 (22 Hari Kerja)
            $workdays = [
                '2026-10-01', '2026-10-02', '2026-10-05', '2026-10-06', '2026-10-07',
                '2026-10-08', '2026-10-09', '2026-10-12', '2026-10-13', '2026-10-14',
                '2026-10-15', '2026-10-16', '2026-10-19', '2026-10-20', '2026-10-21',
                '2026-10-22', '2026-10-23', '2026-10-26', '2026-10-27', '2026-10-28',
                '2026-10-29', '2026-10-30',
            ];

            foreach ($workdays as $index => $wDate) {
                $minuteIn = 35 + (($magangId * 3 + $index * 2) % 24);
                $secondIn = ($index * 7 + $magangId * 11) % 60;
                $jamMasuk = sprintf('07:%02d:%02d', $minuteIn, $secondIn);

                $minuteOut = 5 + (($magangId * 4 + $index * 3) % 24);
                $secondOut = ($index * 13 + $magangId * 5) % 60;
                $jamKeluar = sprintf('16:%02d:%02d', $minuteOut, $secondOut);

                $statusPresensi = 'hadir';
                $keteranganPresensi = null;
                if ($magangId === 3 && $wDate === '2026-10-21') {
                    $statusPresensi = 'izin';
                    $keteranganPresensi = 'Izin urusan administrasi (disetujui pembimbing)';
                } elseif ($magangId === 7 && $wDate === '2026-10-23') {
                    $statusPresensi = 'sakit';
                    $keteranganPresensi = 'Sakit demam (surat dokter terverifikasi)';
                }

                Presensi::updateOrCreate(
                    [
                        'pengguna_id' => $magang->pengguna_id,
                        'tanggal' => $wDate,
                    ],
                    [
                        'jam_masuk' => $statusPresensi === 'hadir' ? $jamMasuk : '08:00:00',
                        'jam_keluar' => $statusPresensi === 'hadir' ? $jamKeluar : null,
                        'status' => $statusPresensi,
                        'mode_kerja' => 'onsite',
                        'lokasi_masuk' => '-3.489268, 114.825181',
                        'lokasi_keluar' => $statusPresensi === 'hadir' ? '-3.489352, 114.825218' : null,
                        'face_distance_masuk' => 0.215,
                        'face_distance_keluar' => $statusPresensi === 'hadir' ? 0.228 : null,
                        'keterangan' => $keteranganPresensi,
                    ]
                );
            }
        }
    }
}
