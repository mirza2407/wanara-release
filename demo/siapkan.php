<?php

use App\Models\Zona;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
define('WANARA_PASANG', true);
try {
    $staging = getenv('WANARA_PROFILE') !== false;
    $dir = $staging ? require __DIR__.'/../staging/ruang.php' : require __DIR__.'/ruang.php';
    if (PHP_SAPI !== 'cli' || file_exists($dir) || !mkdir($dir, 0700, true)) {
        throw new RuntimeException('Ruang sudah ada.');
    }
    foreach (['app/private', 'framework/cache/data', 'framework/views', 'framework/sessions', 'logs'] as $folder) {
        mkdir($dir.'/'.$folder, 0700, true);
    }
    file_put_contents($dir.'/kunci', 'base64:'.base64_encode(random_bytes(32)), LOCK_EX);
    fclose(fopen($dir.'/data.sqlite', 'xb'));
    if ($staging) {
        chmod($dir.'/kunci', 0600);
        chmod($dir.'/data.sqlite', 0600);
    }
    $app = require __DIR__.'/../bootstrap/app.php';
    $kernel = $app->make(Kernel::class);
    $kernel->bootstrap();
    if (realpath(DB::connection()->getDatabaseName()) !== realpath($dir.'/data.sqlite')
        || $kernel->call('migrate', ['--no-interaction' => true]) !== 0) {
        throw new RuntimeException('Migrasi terhenti.');
    }

    // Enam kolom dan lima baris latihan. Sel bertetangga menggunakan sudut yang sama.
    $sudut = fn ($x, $y) => [round(112.968 + ($x - 3.5) * .034 + .003 * sin($y + $x), 6),
        round(-7.965 + ($y - 2.5) * .03 + .002 * cos($x - $y), 6)];
    DB::transaction(function () use ($sudut) {
        foreach (config('desa') as $n => $item) {
            [$kab, $kec, $desa] = explode('|', $item['wilayah']);
            $x = ($n - 1) % 6;
            $y = intdiv($n - 1, 6);
            $ring = [$sudut($x, $y), $sudut($x+1, $y), $sudut($x+1, $y+1), $sudut($x, $y+1), $sudut($x, $y)];
            [$lng, $lat] = $sudut($x+.5, $y+.5);
            Zona::create([
                'kode' => $item['kode'], 'nama' => $desa, 'jenis_wilayah' => 'desa',
                'kabupaten' => $kab, 'kecamatan' => $kec, 'id_sumber' => $n,
                'poligon_geojson' => ['type'=>'Polygon', 'coordinates'=>[$ring]],
                'titik_tengah_lat' => $lat, 'titik_tengah_lng' => $lng,
                'sumber_geografi' => 'SIMULASI', 'data_analisis' => ['Label'=>$desa, 'Kabupaten'=>$kab, 'Kecamatan'=>$kec],
            ]);
        }
    });
    if (Zona::desa()->count() !== 30 || DB::table('pengguna')->exists() || DB::table('laporan_asap')->exists()) {
        throw new RuntimeException('Keadaan awal tidak sesuai.');
    }
    file_put_contents($dir.'/siap', '1');
    echo 'OK | '.DB::table('migrations')->count()." migrasi | 30 desa simulasi | 0 pengguna | 0 tiket\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Gagal menyiapkan ruang baru. Gunakan salinan bersih. '.get_class($e).' '.basename($e->getFile()).':'.$e->getLine().PHP_EOL);
    exit(1);
}
