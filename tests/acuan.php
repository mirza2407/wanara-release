<?php

use App\Services\KatalogAcuan;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$k = new KatalogAcuan;
foreach ($k->daftar() as $id => $d) {
    [$x, $y] = $d['label'];
    $r = $k->cari($y, $x);
    if (! $r['pasti'] || $r['status'] !== 'latihan:'.$id || ! str_contains($r['label'], $d['kabupaten'])) {
        throw new RuntimeException('Identitas tidak cocok.');
    }
}
$data = json_decode(file_get_contents(resource_path('geo/desa.json')), true);
[$x, $y] = App\Services\Geometri::poligon($data['features'][0]['geometry'])[0][0][0];
if ($k->cari($y, $x)['status'] !== 'latihan:batas' || $k->cari(-8.49, 112.31)['status'] !== 'latihan:luar') {
    throw new RuntimeException('Batas atau cakupan keliru.');
}
$lama = new App\Models\LaporanAsap(['status_lokasi' => 'teridentifikasi']);
$lama->setRelation('zona', new App\Models\Zona(['nama' => 'Desa uji lama']));
if ($lama->label_lokasi !== 'Desa uji lama') {
    throw new RuntimeException('Label lama berubah.');
}
echo "OK | 30 identitas, batas, luar cakupan dan tiket lama\n";
