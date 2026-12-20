<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use Closure;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AksesSesi
{
    private function identitas(Pengguna $akun): array
    {
        return [$akun->getKey(), $akun->peran, $akun->status_pengajuan];
    }

    public function saatMasuk(Login $event): void
    {
        if ($event->guard !== 'web' || ! request()->hasSession()) {
            return;
        }

        $akun = $event->user;
        $sesi = request()->session();
        $sesi->put('akses_masuk', $this->identitas($akun));

        // Hanya kembalikan URL yang dibuat server. Buang parameter, foto dan aksi.
        $tujuan = $sesi->pull('url.intended');
        $layar = $akun->isAdmin()
            ? ['admin.tinjauan', 'admin.pengajuan', 'admin.laporan', 'admin.siaga', 'admin.siaran',
                'admin.log-siaran', 'admin.poi-wisata', 'admin.dataset', 'petugas.index']
            : ($akun->isPetugas() ? ['petugas.index'] : []);
        foreach ($layar as $nama) {
            if ($tujuan === route($nama) || $tujuan === route($nama, [], false)) {
                $sesi->put('url.intended', route($nama));
                break;
            }
        }
    }

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $sesi = $request->session();
        // Guard memuat ulang pengguna dari basis data di setiap permintaan.
        // Sesi lama tanpa bukti peran saat masuk harus diautentikasi ulang.
        if ($sesi->has($guard->getName())) {
            $akun = $guard->user();
            if (! $akun || $sesi->get('akses_masuk') !== $this->identitas($akun)) {
                $guard->logoutCurrentDevice();
                $sesi->invalidate();
                $sesi->regenerateToken();
                $pesan = 'Akses berubah. Silakan masuk lagi.';

                return $request->is('api/*') || $request->expectsJson()
                    ? response()->json(['message' => $pesan], 401)
                    : redirect()->route('masuk')->with('peringatan', $pesan);
            }
        }

        return $next($request);
    }
}
