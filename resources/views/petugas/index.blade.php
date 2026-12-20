@extends('layouts.admin')
@section('judul', 'DASBOR PETUGAS LAPANGAN TNBTS')
@section('konten')
@php
    $parameter = request()->only(['status','q','urut','lat','lng']);
    $detail = request()->filled('tiket');
@endphp
<header class="judul-kerja kepala-tugas {{ $detail ? 'buka-tiket' : '' }}">
    <div><h1>{{ request('status') === 'selesai' ? 'Riwayat tugas' : 'Antrean Verifikasi' }}</h1>
        <p>Antrean bersama semua petugas.</p>
    </div>
    <a class="tombol" href="{{ route('pantauan') }}"><x-ikon nama="map"/>Buka Pantauan</a>
</header>
<div class="tugas-kerja {{ $detail ? 'baca-tugas' : '' }}">
    <section class="bidang daftar-kerja" aria-label="Daftar tugas">
        @include('internal.filter')
        <div class="label-daftar">{{ $tikets->count() }} laporan</div>
        <div class="gulir-tugas">
            @forelse($tikets as $t)
                @include('internal.tiket',['terpilih'=>$tiketAktif?->is($t)])
            @empty
                <p class="kosong">Tidak ada laporan yang sesuai.</p>
            @endforelse
        </div>
    </section>
    <section class="bidang rincian-kerja" aria-label="Detail laporan">
        <a class="teks balik-tugas" href="{{ route('petugas.index',$parameter) }}">← Kembali ke daftar</a>
        @if($tiketAktif)
            @include('petugas.detail',['t'=>$tiketAktif])
        @else
            <h2>{{ $detail ? 'Tiket tidak ditemukan' : 'Belum ada tugas terpilih' }}</h2>
            <p>Periksa nomor tiket atau ubah filter.</p>
        @endif
    </section>
</div>
@endsection
