<?php

// Dua parameter dari konfigurasi server, tidak menerima pilihan akses dari browser.
$publik = getenv('WANARA_PUBLIC') === 'competition'
    && ($_SERVER['WANARA_ACCESS'] ?? '') === 'competition';
if (($_SERVER['HTTPS'] ?? '') !== 'on' || 'https://'.($_SERVER['HTTP_HOST'] ?? '') !== $origin
    || (! $publik && empty($_SERVER['REMOTE_USER']))) {
    http_response_code(403);
    exit;
}
header('X-Robots-Tag: noindex, nofollow');
$tiles = getenv('WANARA_TILES') === 'interactive'
    ? ' https://tile.openstreetmap.org https://a.tile.opentopomap.org https://b.tile.opentopomap.org https://c.tile.opentopomap.org'
    : '';
header("Content-Security-Policy: default-src 'self'; connect-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; img-src 'self' blob: data:{$tiles}; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
header('Permissions-Policy: geolocation=()');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
