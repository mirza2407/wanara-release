<?php

// State harus berada di luar rilis, pada direktori induk yang sudah disiapkan.
$base = dirname(__DIR__);
$state = (string) getenv('WANARA_STATE');
$origin = (string) getenv('WANARA_ORIGIN');
if (getenv('WANARA_PROFILE') !== 'full' || !in_array(PHP_SAPI, ['cli', 'fpm-fcgi'], true)
    || !preg_match('~^https://[a-z0-9][a-z0-9.-]*(?::[0-9]{2,5})?$~D', $origin)
    || !filter_var(parse_url($origin, PHP_URL_HOST), FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
    || !preg_match('~^/[a-zA-Z0-9_./-]+$~D', $state) || realpath(dirname($state)) !== dirname($state)
    || in_array(basename($state), ['.', '..', ''], true) || str_starts_with($state.'/', $base.'/') || is_link($state)
    || !is_file($state.'/profil-full') || is_dir($base.'/WANARA-Data') || glob($base.'/.env*') !== [$base.'/.env.example']
    || file_exists($base.'/bootstrap/cache/config.php') || file_exists($base.'/public/hot')
    || file_exists($base.'/public/storage') || is_link($base.'/public/storage')
    || ini_get('allow_url_fopen') || ini_get('display_errors')) {
    throw new RuntimeException('Profil staging tidak valid.');
}
foreach (['curl_exec','curl_multi_exec','stream_socket_client','fsockopen','pfsockopen','socket_connect','mail'] as $fn) {
    if (function_exists($fn)) {
        throw new RuntimeException('Transport masih aktif.');
    }
}
umask(0077);

return $state;
