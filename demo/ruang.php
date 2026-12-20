<?php

// Hanya proses lokal dengan kanal jaringan PHP dinonaktifkan.
$root = dirname(__DIR__);
$namaRuang = getenv('WANARA_RUANG');
$port = (int) getenv('WANARA_PORT');
if (!in_array(PHP_SAPI, ['cli', 'cli-server'], true)
    || !preg_match('/^(?:lokal|uji-[a-f0-9]{16})$/D', (string) $namaRuang)
    || $port < 1024 || $port > 65535 || in_array($port, [8438, 8439], true)
    || ini_get('allow_url_fopen') || is_file($root.'/.env')
    || is_file($root.'/bootstrap/cache/config.php') || file_exists($root.'/public/hot')
    || file_exists($root.'/public/storage') || is_link($root.'/public/storage')) {
    throw new RuntimeException('Gunakan beta.ps1 dalam salinan bersih.');
}
foreach (['curl_exec','curl_multi_exec','stream_socket_client','fsockopen','pfsockopen','socket_connect','mail'] as $fn) {
    if (function_exists($fn)) {
        throw new RuntimeException('Kanal eksternal belum dinonaktifkan.');
    }
}
$ruang = $root;
foreach (['storage', 'beta', $namaRuang] as $segmen) {
    $ruang .= DIRECTORY_SEPARATOR.$segmen;
    if (is_link($ruang) || (file_exists($ruang) && realpath($ruang) !== $ruang)) {
        throw new RuntimeException('Direktori tidak valid.');
    }
}
return $ruang;
