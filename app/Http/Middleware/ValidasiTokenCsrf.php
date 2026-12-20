<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

final class ValidasiTokenCsrf extends PreventRequestForgery
{
    // Laravel 13 menerima Sec-Fetch-Site: same-origin tanpa token secara bawaan.
    // WANARA tetap memerlukan token sesi pada setiap perubahan berbasis sesi.
    protected function hasValidOrigin($request): bool
    {
        return false;
    }
}
