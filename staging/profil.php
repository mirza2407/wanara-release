<?php

$ruang = require __DIR__.'/ruang.php';
define('WANARA_STAGING', true);
if (PHP_SAPI === 'fpm-fcgi') {
    require __DIR__.'/kebijakan.php';
}
if (realpath($ruang) !== $ruang || (fileperms($ruang) & 0077)
    || !preg_match('~^base64:[A-Za-z0-9+/]{43}=$~D', (string) @file_get_contents($ruang.'/kunci'))) {
    throw new RuntimeException('State privat belum siap.');
}
if (!is_file($ruang.'/siap') && PHP_SAPI !== 'cli') {
    throw new RuntimeException('Basis data aplikasi belum siap.');
}
foreach (['data.sqlite','kunci'] as $file) {
    $f = $ruang.DIRECTORY_SEPARATOR.$file;
    if (!is_file($f) || realpath($f) !== $f || is_link($f) || (fileperms($f) & 0077)) {
        throw new RuntimeException('Berkas ruang tidak valid.');
    }
}
foreach ([
    'GOOGLE_CLIENT_ID' => '(null)', 'GOOGLE_CLIENT_SECRET' => '(null)',
    'TELEGRAM_BOT_TOKEN' => '(null)', 'TELEGRAM_BOT_INTERAKTIF' => 'false',
    'VAPID_PRIVATE_KEY' => '(null)', 'VAPID_PUBLIC_KEY' => '(null)',
    'APP_NAME' => 'WANARA', 'APP_ENV' => 'staging', 'APP_DEBUG' => 'false',
    'APP_URL' => $origin, 'APP_PREVIOUS_KEYS' => '',
    'APP_KEY' => file_get_contents($ruang.'/kunci'), 'ASSET_URL' => '(null)',
    'DB_URL' => '(null)', 'DB_CONNECTION' => 'sqlite', 'DB_FOREIGN_KEYS' => 'true',
    'DB_DATABASE' => $ruang.DIRECTORY_SEPARATOR.'data.sqlite',
    'APP_SERVICES_CACHE' => $ruang.'/framework/cache/services.php',
    'APP_PACKAGES_CACHE' => $ruang.'/framework/cache/packages.php',
    'LARAVEL_STORAGE_PATH' => $ruang, 'VIEW_COMPILED_PATH' => $ruang.'/framework/views',
    'SESSION_DRIVER' => 'database', 'SESSION_CONNECTION' => 'sqlite',
    'SESSION_COOKIE' => '__Host-wanara_full', 'SESSION_DOMAIN' => '(null)',
    'SESSION_SECURE_COOKIE' => 'true', 'SESSION_HTTP_ONLY' => 'true',
    'SESSION_PATH' => '/', 'SESSION_ENCRYPT' => 'true', 'SESSION_LIFETIME' => '60', 'SESSION_SAME_SITE' => 'strict',
    'CACHE_STORE' => 'database', 'DB_CACHE_CONNECTION' => 'sqlite',
    'DB_CACHE_LOCK_CONNECTION' => 'sqlite', 'QUEUE_CONNECTION' => '"null"',
    'MAIL_MAILER' => 'array', 'FILESYSTEM_DISK' => 'local', 'LOG_CHANNEL' => '"null"',
] as $key => $value) {
    $_ENV[$key] = $_SERVER[$key] = $value;
    putenv($key.'='.$value);
}
