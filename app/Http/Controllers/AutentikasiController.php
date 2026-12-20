<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AutentikasiController extends Controller
{
    /**
     * Tampilkan halaman masuk (§7.9 design.md).
     */
    public function tampilMasuk(): View|RedirectResponse
    {
        return match (true) {
            Auth::user()?->isAdmin() => redirect()->route('admin.tinjauan'),
            Auth::user()?->isPetugas() => redirect()->route('petugas.index'),
            default => view('autentikasi.masuk'),
        };
    }

    /**
     * Proses autentikasi masuk (email atau nomor telepon + kata sandi).
     */
    public function masuk(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Email atau nomor telepon wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $loginField = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'nomor_telepon';

        $ingat = $request->boolean('ingat');
        $credentials['login'] = $loginField === 'email' ? strtolower($credentials['login']) : $credentials['login'];

        if (Auth::attempt([$loginField => $credentials['login'], 'password' => $credentials['password']], $ingat)) {
            $request->session()->regenerate();

            // AksesSesi menyaring tujuan ketika guard memancarkan Login.
            return redirect()->intended(match (true) {
                Auth::user()->isAdmin() => route('admin.tinjauan'),
                Auth::user()->isPetugas() => route('petugas.index'),
                default => route('masuk'),
            });
        }

        return redirect()->route('masuk')->withErrors([
            'login' => 'Email, nomor telepon, atau kata sandi tidak cocok.',
        ])->onlyInput('login');
    }

    /**
     * Tampilkan formulir pendaftaran calon petugas lapangan TNBTS (§7.9).
     */
    public function tampilDaftarPetugas(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('masuk');
        }

        return view('autentikasi.daftar-petugas');
    }

    /**
     * Proses pendaftaran petugas baru.
     */
    public function daftarPetugas(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('masuk');
        }

        if (is_string($request->email)) {
            $request->merge(['email' => strtolower($request->email)]);
        }
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150'],
            'nomor_telepon' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'confirmed', Password::min(6)],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Periksa kembali format email.',
            'nomor_telepon.required' => 'Nomor telepon wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        // Nomor telepon tidak memiliki indeks unik. Serialisasi pendaftaran
        // melalui cache bersama tanpa menyimpan identitas pada kunci.
        Cache::lock('pendaftaran-petugas', 10)->block(3, function () use ($validated) {
            $duplikat = fn () => Pengguna::where('email', $validated['email'])
                ->orWhere('nomor_telepon', $validated['nomor_telepon'])->exists();
            if ($duplikat()) {
                return;
            }

            try {
                Pengguna::create($validated + [
                    'peran' => 'publik',
                    'status_pengajuan' => 'pending',
                    'skor_kepercayaan' => 50,
                ]);
            } catch (UniqueConstraintViolationException $e) {
                // Akun juga bisa dibuat lewat konsol pada saat yang sama.
                throw_unless($duplikat(), $e);
            }
        });

        return redirect()->route('masuk')->with('pesan', 'Pengajuan terkirim. Tunggu persetujuan admin.');
    }

    /**
     * Proses keluar sistem.
     */
    public function keluar(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('pesan', 'Anda telah berhasil keluar dari akun.');
    }
}
