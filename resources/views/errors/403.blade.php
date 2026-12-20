@extends('layouts.publik')

@section('judul', request()->is('admin/*', 'admin') ? 'Akses khusus admin' : 'Akses Khusus Petugas (403)')
@section('konten')
<section class="akses-akun">
    <h1>Akses terbatas</h1>
    <p>{{ $pesan ?? 'Akun Anda tidak dapat membuka halaman ini.' }}</p>
    @if(auth()->user()?->isPetugas())
        <a class="aksi" href="{{ route('petugas.index') }}">Kembali ke antrean</a>
    @else
        <a class="aksi" href="{{ route('pantauan') }}">Kembali ke Pantauan</a>
    @endif
    @auth
        <form method="POST" action="{{ route('keluar') }}">@csrf<button type="submit" class="aksi garis">Keluar</button></form>
    @else
        <a class="aksi garis" href="{{ route('masuk') }}">Masuk</a>
    @endauth
</section>
@endsection
