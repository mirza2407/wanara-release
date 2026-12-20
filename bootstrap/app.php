<?php

use App\Http\Middleware\AksesSesi;
use App\Http\Middleware\IsolasiDemo;
use App\Http\Middleware\PeriksaPeran;
use App\Http\Middleware\ValidasiTokenCsrf;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;

if (PHP_SAPI === 'fpm-fcgi' || getenv('WANARA_PROFILE') !== false) {
    require __DIR__.'/../staging/profil.php';
} else {
    require __DIR__.'/../demo/isolasi.php';
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Sesi browser untuk API internal. Periksa akses sebelum mengecek CSRF.
        $middleware->group('api.session', [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            AksesSesi::class,
        ]);
        // Periksa sesi dan peran sebelum mengungkap keberadaan foto atau akun.
        $middleware->appendToPriorityList(StartSession::class, AksesSesi::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, PeriksaPeran::class);
        $middleware->alias([
            'peran' => PeriksaPeran::class,
            'csrf' => ValidasiTokenCsrf::class,
            'operasional' => IsolasiDemo::class,
        ]);
        $middleware->web(append: [AksesSesi::class, IsolasiDemo::class], replace: [PreventRequestForgery::class => ValidasiTokenCsrf::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
