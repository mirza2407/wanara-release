<?php

// Nomor, daerah dan kode simulasi. Argosari hanya contoh pencarian.
$desa = [];
for ($n = 1; $n <= 30; $n++) {
    $nama = $n === 16 ? 'Argosari' : sprintf('Desa Uji %02d', $n);
    $desa[$n] = [
        'kode' => sprintf('DS-FEED%08X', $n),
        'wilayah' => 'Kabupaten Uji|Sektor '.(1 + intdiv($n - 1, 6)).'|'.$nama,
    ];
}

return $desa;
