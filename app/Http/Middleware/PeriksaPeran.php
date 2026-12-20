<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware Pemeriksaan Peran Pengguna (RBAC) WANARA (§7.9 design.md)
 * Membatasi akses rute khusus petugas TNBTS dan administrator BPBD.
 */
class PeriksaPeran
{
    /**
     * Tangani permintaan masuk.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$perans): Response
    {
        // 1. Jika belum masuk, arahkan ke halaman masuk dengan pesan
        if (! auth()->check()) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Silakan masuk untuk mengakses halaman ini.',
                ], 401);
            }

            return redirect()->guest(route('masuk'))
                ->with('peringatan', 'Silakan masuk dengan akun petugas atau admin untuk melanjutkan.');
        }

        $user = auth()->user();

        // 2. Cek apakah peran pengguna sesuai dengan yang diizinkan
        if ($user->status_pengajuan !== 'approved' || ! in_array($user->peran, $perans, true)) {
            $pesan = $perans === ['admin']
                ? 'Halaman ini hanya untuk admin.'
                : 'Halaman ini hanya untuk petugas dan admin yang disetujui.';
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $pesan,
                ], 403);
            }

            // Tampilkan halaman 403 ramah sesuai §7.9 & §9
            return response()->view('errors.403', [
                'pesan' => $pesan,
            ], 403);
        }

        return $next($request);
    }
}
