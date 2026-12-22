<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleOAuthController extends Controller
{
    // Only in a separately approved HTTPS profile with pre-linked identities.
    private function periksaProfil(): void
    {
        abort_unless(config('services.google.disetujui') === true
            && request()->isSecure()
            && config('services.google.redirect') === route('auth.google.callback')
            && filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret')), 403);
    }

    public function redirect(): RedirectResponse
    {
        $this->periksaProfil();
        try {
            return Socialite::driver('google')->redirect();
        } catch (Throwable $e) {
            return redirect()->route('masuk')->with(
                'peringatan_google',
                'Gagal menginisialisasi Google OAuth. Silakan masuk dengan kata sandi.'
            );
        }
    }

    /**
     * Tangani callback data pengguna setelah otorisasi Google.
     */
    public function callback(): RedirectResponse
    {
        $this->periksaProfil();
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            return redirect()->route('masuk')->with(
                'peringatan_google',
                'Otorisasi Google dibatalkan atau gagal.'
            );
        }

        abort_unless($googleUser->getId() && $googleUser->getEmail()
            && ($googleUser->getRaw()['email_verified'] ?? false) === true, 403);
        $email = strtolower($googleUser->getEmail());

        $user = Pengguna::where('google_id', (string) $googleUser->getId())->first();
        abort_unless($user && strtolower((string) $user->email) === $email
            && ($user->isPetugas() || $user->isAdmin()), 403);

        Auth::login($user);
        request()->session()->regenerate();

        return redirect()->route($user->isAdmin() ? 'admin.tinjauan' : 'petugas.index');
    }
}
