<?php

// Hanya menyiapkan direktori kosong, tidak menyentuh direktori versi lain.
if (PHP_SAPI !== 'cli' || getenv('WANARA_PROFILE') !== 'full') {
    exit(1);
}
$dir = getenv('WANARA_STATE');
if (! $dir || ! str_starts_with($dir, '/') || basename($dir) !== 'state-full'
    || realpath(dirname($dir)) !== dirname($dir) || file_exists($dir) || is_link($dir)
    || str_starts_with($dir.'/', dirname(__DIR__).'/')) {
    exit(1);
}
umask(0077);
if (! mkdir($dir, 0700)) {
    exit(1);
}
foreach (['app/private/acuan', 'app/private/riwayat/v1', 'app/datasets', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $folder) {
    if (! mkdir($dir.'/'.$folder, 0700, true)) {
        exit(1);
    }
}
foreach (['data.sqlite', 'profil-full'] as $file) {
    fclose(fopen($dir.'/'.$file, 'x'));
}
echo "Direktori baru siap. Pasang kunci di luar rilis sebelum migrasi.\n";
