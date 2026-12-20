<?php

use App\Models\Pengguna;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('wanara:admin', function () {
    $email = strtolower(trim((string) $this->ask('Email admin baru')));
    $nama = $this->ask('Nama admin');
    $password = $this->secret('Kata sandi baru (minimal 12 karakter)', false);
    $password_confirmation = $this->secret('Ulangi kata sandi', false);

    $data = validator(compact('nama', 'email', 'password', 'password_confirmation'), [
        'email' => 'required|email|max:150|unique:pengguna,email',
        'nama' => 'required|string|max:100',
        'password' => 'required|string|confirmed|min:12|max:72',
    ])->validate();
    Pengguna::create($data + ['peran' => 'admin', 'status_pengajuan' => 'approved']);
    $this->info('Admin WANARA dibuat.');
})->purpose('Buat akun admin baru dari konsol server tepercaya');
