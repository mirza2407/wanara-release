@extends('layouts.publik')
@section('judul', 'Daftar sebagai petugas')
@section('konten')
<section class="akses-akun akses-daftar" aria-labelledby="judul-akun">
    <a class="tautan-akun" href="{{ route('masuk') }}">← Kembali ke halaman masuk</a>
    <h1 id="judul-akun">Daftar sebagai petugas</h1>
    <p>Untuk personel TNBTS, Masyarakat Peduli Api dan relawan terdaftar.</p>
    <form action="{{ route('daftar-petugas.post') }}" method="POST">
        @csrf
        @include('autentikasi.kolom', ['kolom' => [
            ['nama', 'Nama lengkap', 'text', 'name', 100],
            ['email', 'Email', 'email', 'email', 150],
            ['nomor_telepon', 'Nomor telepon', 'tel', 'tel', 20],
            ['password', 'Kata sandi (minimal 6 karakter)', 'password', 'new-password'],
            ['password_confirmation', 'Ulangi kata sandi', 'password', 'new-password'],
        ]])
        <button class="aksi" type="submit">Ajukan akses petugas</button>
    </form>
</section>
@endsection
