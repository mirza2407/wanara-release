<?php

if (($_SERVER['HTTPS'] ?? '') !== 'on' || 'https://'.($_SERVER['HTTP_HOST'] ?? '') !== $origin
    || empty($_SERVER['REMOTE_USER'])) {
    http_response_code(403);
    exit;
}
$path = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
$method = $_SERVER['REQUEST_METHOD'];
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'self'; connect-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; img-src 'self' blob: data:; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
header('Permissions-Policy: geolocation=()');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
// Nomor tiket diawali tanda pagar yang dikodekan dalam URL.
$path = str_replace('%23', '#', $path);
if (str_contains($path, '//') || !preg_match('~^/[\w/#-]*$~D', $path)
    || preg_match('~^/(demo|auth)(/|$)~', $path)
    || isset($_POST['_method']) || isset($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'])
    || ($method !== 'GET' && !($method === 'POST' && preg_match(
        '~^/(masuk|keluar|daftar-petugas|lapor|api/v1/(locations/resolve|alerts/[\w-]+/approve)|admin/(pengajuan/[0-9]+|siaran(/draf|/simulasi)?)|petugas/#LP-[0-9]+/(menuju-lokasi|verifikasi|tandai-ditangani))$~D', $path
    )))) {
    http_response_code(403);
    exit;
}
