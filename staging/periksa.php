<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use App\Models\Zona;
use App\Services\Risiko\GerbangCuaca;
$keys = Zona::desa()->pluck('kode')->sort()->values()->all();
$expected = array_column(config('desa'), 'kode');
sort($expected);
if (! app()->environment('staging') || config('app.debug') || GerbangCuaca::regresi()
    || config('database.default') !== 'sqlite'
    || DB::connection()->getDatabaseName() !== getenv('WANARA_STATE').'/data.sqlite'
    || DB::selectOne('PRAGMA quick_check')->quick_check !== 'ok'
    || DB::table('migrations')->count() !== count(glob(database_path('migrations/*.php')))
    || count($keys) !== 30 || $keys !== $expected || Zona::desa()->whereNull('poligon_geojson')->exists()
    || ! config('session.secure') || ! config('session.encrypt') || ! is_file(public_path('build/manifest.json'))
    || DB::table('jobs')->exists() || DB::table('status_siaga')->exists()
    || DB::table('log_siaran')->where('adalah_simulasi', false)->exists()
    || config('services.telegram.bot_token') || config('services.vapid.private_key') || config('services.google.client_secret')) {
    fwrite(STDERR, "Belum siap. Periksa profil, berkas, kode 30 desa, migrasi dan isolasi.\n");
    exit(1);
}
echo "OK | SQLite, profil, 30 desa sesuai registri, gerbang dan aset\n";
