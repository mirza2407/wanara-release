<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ProfilEvaluasi
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->is('auth/google', 'auth/google/*', 'api/v1/telegram/*', 'api/v1/notifications/*'), 403);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
