<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AutentikasiController;
use App\Http\Controllers\DatasetGeospasialController;
use App\Http\Controllers\EvakuasiController;
use App\Http\Controllers\GoogleOAuthController;
use App\Http\Controllers\LaporanAsapController;
use App\Http\Controllers\LatihanRisikoController;
use App\Http\Controllers\MetodeController;
use App\Http\Controllers\ModeDemoController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PantauanController;
use App\Http\Controllers\PengajuanController;
use App\Http\Controllers\PoiWisataController;
use App\Http\Controllers\TiketVerifikasiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - WANARA Sistem Peringatan Dini Bromo
|--------------------------------------------------------------------------
*/

// Layar Utama Publik (§7.1)
Route::get('/', [PantauanController::class, 'beranda'])->name('beranda');
Route::get('/pantauan', PantauanController::class)->name('pantauan');

// Layar Evakuasi & Sumber Air (§7.5)
Route::get('/evakuasi', EvakuasiController::class)->name('evakuasi');

// Layar Metode & Keterbatasan Formula (§7.6)
Route::get('/metode', MetodeController::class)->name('metode');

// Layar Pengaturan Notifikasi & Kanal Siaga (§7.4)
Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi');

// Mode Demo Interaktif & Penggeser Hari Kemarau (§6.13, §7.10, §15)
Route::middleware(['auth', 'peran:admin', 'throttle:10,1'])->group(function () {
    Route::post('/demo/risiko', [LatihanRisikoController::class, 'mulai'])->name('demo.risiko');
    Route::post('/demo/risiko/{id}/setujui', [LatihanRisikoController::class, 'setujui'])->name('demo.risiko.setujui');
});

Route::get('/demo', [ModeDemoController::class, 'index'])->name('demo');
Route::post('/demo/simulasi', [ModeDemoController::class, 'simulasiHari'])->name('demo.simulasi')->middleware(['throttle:120,1']);
Route::post('/demo/reset', [ModeDemoController::class, 'resetDemo'])->name('demo.reset')->middleware(['throttle:120,1']);
Route::post('/demo/buat-laporan-contoh', [ModeDemoController::class, 'buatLaporanContoh'])->name('demo.buat-laporan-contoh')->middleware(['throttle:120,1']);

// Layar Lapor Asap Warga (§6.8 & §7.3)
Route::get('/lapor', [LaporanAsapController::class, 'create'])->name('lapor.index');
Route::post('/lapor', [LaporanAsapController::class, 'store'])->name('lapor.store')->middleware(['throttle:30,1']);
Route::get('/lapor/bukti', [LaporanAsapController::class, 'bukti'])->middleware('throttle:30,1')->name('lapor.bukti');
Route::get('/lapor/status/{kode}', [LaporanAsapController::class, 'status'])->middleware('throttle:30,1')->name('lapor.status');

// Autentikasi & Masuk (§7.9)
Route::get('/masuk', [AutentikasiController::class, 'tampilMasuk'])->name('masuk')->middleware('cache.headers:private;no_store');
Route::get('/login', fn () => redirect()->route('masuk'))->name('login');
Route::post('/masuk', [AutentikasiController::class, 'masuk'])->name('masuk.post')->middleware(['throttle:5,1,akses-wanara-']);
Route::post('/keluar', [AutentikasiController::class, 'keluar'])->name('keluar');

// Pendaftaran Petugas Dinas TNBTS
Route::get('/daftar-petugas', [AutentikasiController::class, 'tampilDaftarPetugas'])->name('daftar-petugas')->middleware('cache.headers:private;no_store');
Route::post('/daftar-petugas', [AutentikasiController::class, 'daftarPetugas'])->name('daftar-petugas.post')->middleware(['throttle:5,1,akses-wanara-']);

// Google OAuth
Route::get('/auth/google', [GoogleOAuthController::class, 'redirect'])->name('auth.google');
Route::get('/auth/google/callback', [GoogleOAuthController::class, 'callback'])->middleware('throttle:10,1')->name('auth.google.callback');

// Alur Kerja Petugas Lapangan TNBTS (§6.9 & §7.7) - Terproteksi RBAC
Route::middleware(['auth', 'peran:petugas,admin', 'cache.headers:private;no_store'])->prefix('petugas')->name('petugas.')->group(function () {
    Route::get('/foto/{laporan}/{urutan}', [LaporanAsapController::class, 'foto'])
        ->whereNumber('laporan')->whereIn('urutan', ['1', '2', 'verifikasi'])->name('foto');
    Route::get('/', [TiketVerifikasiController::class, 'index'])->name('index');
    Route::post('/{laporan:nomor_tiket}/menuju-lokasi', [TiketVerifikasiController::class, 'menujuLokasi'])->name('menuju-lokasi')->middleware(['throttle:30,1']);
    Route::post('/{laporan:nomor_tiket}/verifikasi', [TiketVerifikasiController::class, 'verifikasi'])->name('verifikasi')->middleware(['throttle:30,1']);
    Route::post('/{laporan:nomor_tiket}/tandai-ditangani', [TiketVerifikasiController::class, 'tandaiDitangani'])->name('tandai-ditangani')->middleware(['throttle:30,1']);
});

// Dasbor Otoritas Admin BPBD (§6.10, §7.8, §14) - Terproteksi RBAC Admin
Route::middleware(['auth', 'peran:admin', 'cache.headers:private;no_store'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/poi-wisata', [PoiWisataController::class, 'index'])->name('poi-wisata');
    Route::post('/poi-wisata/{poi}', [PoiWisataController::class, 'putuskan'])->whereNumber('poi')->name('poi-wisata.putuskan')->middleware('throttle:30,1');
    Route::get('/pengajuan', [PengajuanController::class, 'index'])->name('pengajuan');
    Route::post('/pengajuan/{pengguna}', [PengajuanController::class, 'putuskan'])->name('putuskan')->middleware(['throttle:30,1']);
    Route::get('/dataset', [DatasetGeospasialController::class, 'index'])->name('dataset');
    Route::post('/dataset', [DatasetGeospasialController::class, 'store'])->middleware('throttle:10,1')->name('dataset.impor');
    Route::get('/', fn () => redirect()->route('admin.tinjauan'));
    Route::get('/tinjauan', [AdminController::class, 'tinjauan'])->name('tinjauan');
    Route::get('/siaga', [AdminController::class, 'siaga'])->name('siaga');
    Route::post('/siaga/{zona}/setujui', [AdminController::class, 'setujuiSiaga'])->name('siaga.setujui')->middleware(['throttle:30,1']);
    Route::post('/siaga/{zona}/cabut', [AdminController::class, 'cabutSiaga'])->name('siaga.cabut')->middleware(['throttle:30,1']);
    Route::get('/siaran', [AdminController::class, 'siaran'])->name('siaran');
    Route::post('/siaran/draf', [AdminController::class, 'simpanDraf'])->middleware('throttle:30,1')->name('siaran.draf');
    Route::post('/siaran/simulasi', [AdminController::class, 'simulasiSiaran'])->middleware('throttle:30,1')->name('siaran.simulasi');
    Route::post('/siaran', [AdminController::class, 'kirimSiaran'])->name('siaran.kirim')->middleware(['throttle:30,1']);
    Route::get('/log-siaran', [AdminController::class, 'logSiaran'])->name('log-siaran');
    Route::get('/log-siaran/ekspor', [AdminController::class, 'eksporLogSiaranCsv'])->name('log-siaran.ekspor');
    Route::get('/laporan', [AdminController::class, 'laporan'])->name('laporan');
    Route::post('/toggle-demo', [AdminController::class, 'toggleDemo'])->name('toggle-demo')->middleware(['throttle:30,1']);
});
