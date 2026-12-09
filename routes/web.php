<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DivisiController;
use App\Http\Controllers\Admin\HariLiburController;
use App\Http\Controllers\Admin\JamPresensiController;
use App\Http\Controllers\Admin\KriteriaPenilaianController;
use App\Http\Controllers\Admin\MagangController;
use App\Http\Controllers\Admin\MonitoringAktivitasController;
use App\Http\Controllers\Admin\MonitoringPengajuanIzinController;
use App\Http\Controllers\Admin\MonitoringPenilaianController;
use App\Http\Controllers\Admin\MonitoringPresensiController;
use App\Http\Controllers\Admin\MonitoringTugasLuarController;
use App\Http\Controllers\Admin\PembimbingController;
use App\Http\Controllers\Admin\PenempatanMagangController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\Admin\SertifikatTemplateController;
use App\Http\Controllers\AktivitasController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DokumenController;
use App\Http\Controllers\Magang\PenilaianSayaController;
use App\Http\Controllers\Magang\SertifikatSayaController;
use App\Http\Controllers\Pembimbing\AktivitasValidasiController;
use App\Http\Controllers\Pembimbing\BinaanController;
use App\Http\Controllers\Pembimbing\DashboardController as PembimbingDashboardController;
use App\Http\Controllers\Pembimbing\MonitoringPresensiController as PembimbingMonitoringPresensiController;
use App\Http\Controllers\Pembimbing\PengajuanIzinValidasiController;
use App\Http\Controllers\Pembimbing\PenilaianMagangController;
use App\Http\Controllers\Pembimbing\RencanaKerjaController as PembimbingRencanaKerjaController;
use App\Http\Controllers\Pembimbing\TugasLuarValidasiController;
use App\Http\Controllers\PengajuanIzinController;
use App\Http\Controllers\PresensiController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicVerifikasiController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\RencanaKerjaController;
use App\Http\Controllers\WajahController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

// ==============================
// AUTH
// ==============================

Route::get('/login', [
    AuthController::class,
    'showLogin',
])->name('login');

Route::post('/login', [
    AuthController::class,
    'login',
])->name('login.process');

Route::post('/logout', [
    AuthController::class,
    'logout',
])->name('logout');

// ==============================
// VERIFIKASI KEABSAHAN DOKUMEN PUBLIK (SCAN QR CODE)
// ==============================
Route::get('/verifikasi/{kode}', [PublicVerifikasiController::class, 'show'])->name('dokumen.verifikasi');

// ==============================
// ADMIN
// ==============================

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // CRUD Divisi
        Route::resource('divisi', DivisiController::class);

        // CRUD Pembimbing
        Route::resource('pembimbing', PembimbingController::class);

        Route::get('magang/{magang}/foto-wajah', [MagangController::class, 'fotoWajah'])->name('magang.wajah.foto');
        Route::post('magang/{magang}/reset-wajah', [MagangController::class, 'resetWajah'])->name('magang.wajah.reset');

        // Riwayat Penempatan Divisi Peserta Magang
        Route::post('magang/{magang}/penempatan', [PenempatanMagangController::class, 'store'])->name('magang.penempatan.store');
        Route::put('magang/{magang}/penempatan/{penempatan}', [PenempatanMagangController::class, 'update'])->name('magang.penempatan.update');
        Route::delete('magang/{magang}/penempatan/{penempatan}', [PenempatanMagangController::class, 'destroy'])->name('magang.penempatan.destroy');

        // Toggle Status Aktif Akun Magang
        Route::post('magang/{magang}/toggle-status', [MagangController::class, 'toggleStatus'])->name('magang.toggle-status');

        // CRUD Magang & Plotting
        Route::resource('magang', MagangController::class);

        // CRUD Master Kriteria Penilaian
        Route::resource('kriteria', KriteriaPenilaianController::class);

        // CRUD & Sinkronisasi Master Hari Libur
        Route::post('hari-libur/sync', [HariLiburController::class, 'sync'])->name('hari-libur.sync');
        Route::resource('hari-libur', HariLiburController::class);

        // Monitoring Presensi Magang
        Route::get('presensi/cetak', [MonitoringPresensiController::class, 'cetak'])->name('presensi.cetak');
        Route::get('presensi', [MonitoringPresensiController::class, 'index'])->name('presensi.index');

        // Monitoring Aktivitas Harian Magang
        Route::get('aktivitas/cetak', [MonitoringAktivitasController::class, 'cetak'])->name('aktivitas.cetak');
        Route::get('aktivitas', [MonitoringAktivitasController::class, 'index'])->name('aktivitas.index');

        // Monitoring Pengajuan Izin & Sakit
        Route::get('izin', [MonitoringPengajuanIzinController::class, 'index'])->name('izin.index');

        // Monitoring Pengajuan Tugas Luar
        Route::get('tugas-luar', [MonitoringTugasLuarController::class, 'index'])->name('tugas-luar.index');

        // Monitoring & Rekap Penilaian Akhir Magang
        Route::get('penilaian/cetak', [MonitoringPenilaianController::class, 'cetak'])->name('penilaian.cetak');
        Route::get('penilaian', [MonitoringPenilaianController::class, 'index'])->name('penilaian.index');
        Route::get('penilaian/{id}', [MonitoringPenilaianController::class, 'show'])->name('penilaian.show');
        Route::delete('penilaian/{id}', [MonitoringPenilaianController::class, 'destroy'])->name('penilaian.destroy');

        // Pengaturan Sistem Aplikasi & Pimpinan Dinas
        Route::get('pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::put('pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
        Route::post('pengaturan/riwayat/{riwayat}/aktifkan', [PengaturanController::class, 'aktifkanRiwayat'])->name('pengaturan.riwayat.aktifkan');
        Route::delete('pengaturan/riwayat/{riwayat}', [PengaturanController::class, 'destroyRiwayat'])->name('pengaturan.riwayat.destroy');

        // Ketentuan Jam Presensi & Jam Kerja
        Route::get('jam-presensi', [JamPresensiController::class, 'index'])->name('jam-presensi.index');
        Route::put('jam-presensi', [JamPresensiController::class, 'update'])->name('jam-presensi.update');

        // Template Background Sertifikat Magang Per-Periode
        Route::get('sertifikat', [SertifikatTemplateController::class, 'index'])->name('sertifikat.index');
        Route::get('sertifikat/create', [SertifikatTemplateController::class, 'create'])->name('sertifikat.create');
        Route::post('sertifikat', [SertifikatTemplateController::class, 'store'])->name('sertifikat.store');
        Route::post('sertifikat/sahkan/{magang}', [SertifikatTemplateController::class, 'sahkanPeserta'])->name('sertifikat.sahkan');
        Route::get('sertifikat/cetak-peserta/{magang}', [SertifikatTemplateController::class, 'cetakPeserta'])->name('sertifikat.cetak-peserta');
        Route::get('sertifikat/{sertifikat}/preview', [SertifikatTemplateController::class, 'preview'])->name('sertifikat.preview');
        Route::get('sertifikat/{sertifikat}/edit', [SertifikatTemplateController::class, 'edit'])->name('sertifikat.edit');
        Route::put('sertifikat/{sertifikat}', [SertifikatTemplateController::class, 'update'])->name('sertifikat.update');
        Route::delete('sertifikat/{sertifikat}', [SertifikatTemplateController::class, 'destroy'])->name('sertifikat.destroy');

    });

// ==============================
// PRESENSI, AKTIVITAS & IZIN (MAGANG)
// ==============================

Route::middleware(['auth', 'role:magang'])->group(function () {
    // Pendaftaran Biometrik Wajah
    Route::get('/rekam-wajah', [WajahController::class, 'create'])->name('wajah.create');
    Route::post('/rekam-wajah', [WajahController::class, 'store'])->middleware('throttle:verifikasi-wajah')->name('wajah.store');

    // Presensi
    Route::get('/presensi/cetak', [PresensiController::class, 'cetak'])->name('presensi.cetak');
    Route::get('/presensi/riwayat', [PresensiController::class, 'riwayat'])->name('presensi.riwayat');
    Route::get('/presensi', [PresensiController::class, 'index'])->name('presensi.index');
    Route::post('/presensi/masuk', [PresensiController::class, 'storeMasuk'])->middleware('throttle:verifikasi-wajah')->name('presensi.masuk');
    Route::post('/presensi/keluar', [PresensiController::class, 'storeKeluar'])->middleware('throttle:verifikasi-wajah')->name('presensi.keluar');
    Route::post('/presensi/tugas-luar', [PresensiController::class, 'storeTugasLuar'])->name('presensi.tugas-luar');
    Route::post('/presensi/verifikasi-wajah', [PresensiController::class, 'verifikasiWajah'])->middleware('throttle:verifikasi-wajah')->name('presensi.verifikasi-wajah');
    Route::get('/presensi/masuk', [PresensiController::class, 'formMasuk'])->name('presensi.masuk.form');
    Route::get('/presensi/pulang', [PresensiController::class, 'formPulang'])->name('presensi.pulang.form');
    Route::get('/kehadiran', function () {
        return redirect()->route('presensi.index');
    })->name('presensi.kehadiran');

    // CRUD Rencana Kerja Mandiri
    Route::resource('rencana', RencanaKerjaController::class)->except(['show']);

    // CRUD & Riwayat Aktivitas Harian
    Route::get('/aktivitas/cetak', [AktivitasController::class, 'cetak'])->name('aktivitas.cetak');
    Route::get('/aktivitas/riwayat', [AktivitasController::class, 'riwayat'])->name('aktivitas.riwayat');
    Route::resource('aktivitas', AktivitasController::class);

    // CRUD & Riwayat Pengajuan Izin & Sakit
    Route::get('/izin/riwayat', [PengajuanIzinController::class, 'riwayat'])->name('izin.riwayat');
    Route::resource('izin', PengajuanIzinController::class);

    // Profil Peserta Magang
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profil.update');

    // Rekapitulasi & Cetak Dokumen Hub
    Route::get('/rekap', [PresensiController::class, 'rekapHub'])->name('magang.rekap');
});

// ==============================
// PEMBIMBING
// ==============================

Route::middleware(['auth', 'role:pembimbing'])
    ->prefix('pembimbing')
    ->name('pembimbing.')
    ->group(function () {

        Route::get('/dashboard', [PembimbingDashboardController::class, 'index'])->name('dashboard');

        // Daftar Peserta Binaan & Rekapitulasi Presensi
        Route::get('/binaan', [BinaanController::class, 'index'])->name('binaan.index');
        Route::get('/binaan/{id}', [BinaanController::class, 'show'])->name('binaan.show');
        Route::get('/binaan/{id}/riwayat', [BinaanController::class, 'riwayat'])->name('binaan.riwayat');

        // Monitoring & Riwayat Presensi Peserta Binaan
        Route::get('/presensi/cetak', [PembimbingMonitoringPresensiController::class, 'cetak'])->name('presensi.cetak');
        Route::get('/presensi', [PembimbingMonitoringPresensiController::class, 'index'])->name('presensi.index');

        // Monitoring Rencana Kerja Peserta Binaan
        Route::get('/rencana', [PembimbingRencanaKerjaController::class, 'index'])->name('rencana.index');
        Route::get('/rencana/{id}', [PembimbingRencanaKerjaController::class, 'show'])->name('rencana.show');

        // Monitoring & Validasi Aktivitas Binaan
        Route::get('/aktivitas/cetak', [AktivitasValidasiController::class, 'cetak'])->name('aktivitas.cetak');
        Route::get('/aktivitas', [AktivitasValidasiController::class, 'index'])->name('aktivitas.index');
        Route::post('/aktivitas/{id}/validasi', [AktivitasValidasiController::class, 'validasi'])->name('aktivitas.validasi');

        // Verifikasi Izin & Sakit Binaan
        Route::get('/izin', [PengajuanIzinValidasiController::class, 'index'])->name('izin.index');
        Route::post('/izin/{id}/validasi', [PengajuanIzinValidasiController::class, 'validasi'])->name('izin.validasi');

        // Verifikasi Tugas Luar Binaan
        Route::get('/tugas-luar', [TugasLuarValidasiController::class, 'index'])->name('tugas-luar.index');
        Route::post('/tugas-luar/{id}/validasi', [TugasLuarValidasiController::class, 'validasi'])->name('tugas-luar.validasi');

        // Penilaian Akhir Magang
        Route::get('/penilaian/cetak', [PenilaianMagangController::class, 'cetak'])->name('penilaian.cetak');
        Route::resource('penilaian', PenilaianMagangController::class);

    });

// ==============================
// MAGANG
// ==============================

Route::middleware(['auth', 'role:magang'])
    ->prefix('magang')
    ->name('magang.')
    ->group(function () {

        Route::get('/dashboard', function () {
            return redirect()->route('presensi.index');
        })->name('dashboard');

        // Lembar Penilaian Akhir
        Route::get('/penilaian', [PenilaianSayaController::class, 'index'])->name('penilaian.index');
        Route::get('/penilaian/cetak', [PenilaianSayaController::class, 'cetak'])->name('penilaian.cetak');

        // Cetak Sertifikat Magang
        Route::get('/sertifikat', [SertifikatSayaController::class, 'index'])->name('sertifikat.index');
        Route::get('/sertifikat/cetak', [SertifikatSayaController::class, 'cetak'])->name('sertifikat.cetak');
    });

// ==============================
// AKSES BERKAS & DOKUMEN PRIVAT (TERPROTEKSI AUTH & ROLE)
// ==============================
Route::middleware(['auth'])->group(function () {
    Route::get('/berkas/izin/{id}', [DokumenController::class, 'buktiIzin'])->name('berkas.izin');
    Route::get('/berkas/tugas-luar/{id}', [DokumenController::class, 'buktiTugasLuar'])->name('berkas.tugas-luar');
    Route::get('/berkas/presensi/{presensi}/{jenis}', [DokumenController::class, 'fotoPresensi'])->name('berkas.presensi');

    // Web Push Notification
    Route::get('/push-notification/vapid-key', [PushSubscriptionController::class, 'vapidPublicKey'])->name('push.vapid-key');
    Route::get('/push-notification/status', [PushSubscriptionController::class, 'status'])->name('push.status');
    Route::post('/push-notification/subscribe', [PushSubscriptionController::class, 'subscribe'])->name('push.subscribe');
    Route::post('/push-notification/unsubscribe', [PushSubscriptionController::class, 'unsubscribe'])->name('push.unsubscribe');
    Route::post('/push-notification/test', [PushSubscriptionController::class, 'testNotification'])->name('push.test');
});
