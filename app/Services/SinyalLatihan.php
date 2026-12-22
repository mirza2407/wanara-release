<?php

namespace App\Services;

final class SinyalLatihan
{
    // The isolated one-shot relay owns this empty rendezvous directory.
    // A regular file with no content is the entire protocol.
    public function laporanMasuk(): void
    {
        if (! app()->environment('staging') || getenv('WANARA_PROFILE') !== 'staging') {
            return;
        }
        $dir = storage_path('app/private/uji-notifikasi');
        if (! is_dir($dir) || is_link($dir)) {
            return;
        }
        $siap = $dir.'/siap';
        if (is_file($siap) && ! is_link($siap) && ! file_exists($dir.'/laporan')) {
            // A competing request can consume this marker first.
            @rename($siap, $dir.'/laporan');
        }
    }
}
