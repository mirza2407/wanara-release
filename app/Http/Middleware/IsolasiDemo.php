<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsolasiDemo
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->get('mode_demo') && ! $request->isMethodSafe()
            && ! $request->is('demo/*', 'api/v1/demo/*', 'admin/toggle-demo', 'keluar', 'masuk')) {
            abort(403, 'SIMULASI aktif. Keluar dari demo sebelum melakukan perubahan.');
        }

        return $next($request);
    }
}
