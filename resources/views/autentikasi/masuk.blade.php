@extends('layouts.publik')
@section('judul', auth()->check() ? 'Akses akun' : 'Masuk petugas dan admin')
@section('konten')
<section class="akses-akun" aria-labelledby="judul-akun">
    @auth
        @switch(auth()->user()->status_pengajuan)
            @case('pending')
                <h1 id="judul-akun">Menunggu persetujuan</h1>
                <p>Admin belum memutuskan pengajuan Anda. Masuk lagi setelah mendapat persetujuan.</p>
                @break
            @case('rejected')
                <h1 id="judul-akun">Pengajuan ditolak</h1>
                <p>Hubungi admin instansi untuk memeriksa pengajuan Anda.</p>
                @break
            @default
                <h1 id="judul-akun">Akses publik</h1>
                <p>Akun ini belum memiliki akses petugas atau admin.</p>
        @endswitch
        <a class="aksi" href="{{ route('pantauan') }}">Kembali ke Pantauan</a>
        <form method="POST" action="{{ route('keluar') }}">@csrf
            <button class="aksi garis" type="submit">Keluar</button>
        </form>
    @else
        <h1 id="judul-akun">Masuk petugas dan admin</h1>
        <a class="tautan-akun" href="{{ route('pantauan') }}">Buka Pantauan tanpa masuk</a>
        @if(session('peringatan_google'))
            <p role="alert">{{ session('peringatan_google') }}</p>
        @endif
        <form action="{{ route('masuk.post') }}" method="POST">
            @csrf
            @include('autentikasi.kolom', ['kolom' => [
                ['login', 'Email atau nomor telepon', 'text', 'username'],
                ['password', 'Kata sandi', 'password', 'current-password'],
            ]])
            <label class="ingat-akun"><input type="checkbox" name="ingat" value="1"> Ingat saya di perangkat ini</label>
            <button class="aksi" type="submit">Masuk</button>
        </form>
        <a class="aksi garis" href="{{ route('daftar-petugas') }}">Daftar sebagai petugas</a>
        <a class="tautan-akun" href="{{ route('auth.google') }}">Masuk dengan Google</a>
    @endauth
</section>
@endsection
