<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli' || ! str_starts_with((string) getenv('WANARA_RUANG'), 'uji-')) {
    exit(1);
}
$hasil = DB::table('laporan_asap')->value('hasil_verifikasi');
$log = $hasil === 'api_nyata' ? 2 : 1;
if (DB::table('pengguna')->count() !== 2 || DB::table('laporan_asap')->count() !== 1
    || ! in_array($hasil, ['bukan_api', 'api_nyata'], true)
    || DB::table('laporan_asap')->value('status_tiket') !== 'selesai'
    || ! DB::table('laporan_asap')->where('sumber','demo')->whereNull('zona_id')->where('status_lokasi', 'latihan:ID3508160012')->exists()
    || DB::table('log_siaran')->count() !== $log
    || DB::table('log_siaran')->where('adalah_simulasi', true)->where('jumlah_penerima', 0)->count() !== $log
    || DB::table('status_siaga')->exists() || DB::table('jobs')->exists()
    || DB::table('langganan_push')->exists() || App\Services\Risiko\GerbangCuaca::regresi()
    || count(glob(storage_path('app/private/laporan-privat/*'))) !== 1) {
    exit(1);
}
