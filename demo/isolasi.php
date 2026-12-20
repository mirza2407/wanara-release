<?php

$ruang = require __DIR__.'/ruang.php';
if (!is_file($ruang.'/siap') && !(PHP_SAPI === 'cli' && defined('WANARA_PASANG'))) {
    throw new RuntimeException('Basis data simulasi belum siap.');
}
foreach (['data.sqlite','kunci'] as $file) {
    $f = $ruang.DIRECTORY_SEPARATOR.$file;
    if (!is_file($f) || realpath($f) !== $f || is_link($f)) {
        throw new RuntimeException('Berkas ruang tidak valid.');
    }
}
foreach ([
    'APP_NAME' => 'WANARA', 'APP_ENV' => 'beta', 'APP_DEBUG' => 'false',
    'APP_URL' => 'http://127.0.0.1:'.$port, 'APP_PREVIOUS_KEYS' => '',
    'APP_KEY' => file_get_contents($ruang.'/kunci'), 'ASSET_URL' => '(null)',
    'DB_URL' => '(null)', 'DB_CONNECTION' => 'sqlite', 'DB_FOREIGN_KEYS' => 'true',
    'DB_DATABASE' => $ruang.DIRECTORY_SEPARATOR.'data.sqlite',
    'LARAVEL_STORAGE_PATH' => $ruang, 'VIEW_COMPILED_PATH' => $ruang.'/framework/views',
    'SESSION_DRIVER' => 'database', 'SESSION_CONNECTION' => 'sqlite',
    'SESSION_COOKIE' => 'wanara_beta_'.$namaRuang, 'SESSION_DOMAIN' => '(null)',
    'SESSION_SECURE_COOKIE' => 'false', 'SESSION_SAME_SITE' => 'strict',
    'CACHE_STORE' => 'database', 'DB_CACHE_CONNECTION' => 'sqlite',
    'DB_CACHE_LOCK_CONNECTION' => 'sqlite', 'QUEUE_CONNECTION' => '"null"',
    'MAIL_MAILER' => 'array', 'FILESYSTEM_DISK' => 'local', 'LOG_CHANNEL' => '"null"',
] as $key => $value) {
    $_ENV[$key] = $_SERVER[$key] = $value;
    putenv($key.'='.$value);
}
