<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli' || !str_starts_with(getenv('WANARA_RUANG'), 'uji-')
    || DB::table('pengguna')->count() !== 2 || DB::table('laporan_asap')->count() !== 1
    || DB::table('laporan_asap')->value('hasil_verifikasi') !== 'bukan_api'
    || DB::table('log_siaran')->count() !== 1
    || DB::table('log_siaran')->where('adalah_simulasi', true)->where('jumlah_penerima', 0)->count() !== 1
    || DB::table('status_siaga')->exists() || DB::table('jobs')->exists()
    || DB::table('langganan_push')->exists() || App\Services\Risiko\GerbangCuaca::regresi()
    || count(glob(storage_path('app/private/laporan-privat/*'))) !== 1) {
    exit(1);
}
