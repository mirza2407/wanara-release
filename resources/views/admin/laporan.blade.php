@extends('layouts.admin')
@section('judul','Manajemen Laporan Lapangan')
@section('konten')
<header class="judul-kerja">
    <div><h1>Laporan lapangan</h1><p>{{ $laporans->total() }} laporan dalam daftar</p></div>
    <a class="tombol" href="{{ route('petugas.index') }}"><x-ikon nama="brief"/>Antrean bersama</a>
</header>
<section class="bidang">
    @include('internal.filter')
    @forelse($laporans as $t)
        <article class="data-laporan">
            <div><strong>{{ $t->label_lokasi }}</strong>
                <small>{{ $t->nomor_tiket }} · {{ $t->created_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H.i') ?? 'Waktu belum tersedia' }} WIB</small>
            </div>
            <div>{{ ucfirst(str_replace('_',' ',$t->jenis_temuan)) }}
                <small>{{ $t->hasil_verifikasi ? 'Hasil · '.($t->hasil_verifikasi === 'api_nyata' ? 'Skenario api' : str_replace('_',' ',$t->hasil_verifikasi)) : 'Belum diverifikasi' }}</small>
            </div>
            <div>@include('internal.status')</div>
            <a class="teks" href="{{ route('petugas.index',['tiket'=>$t->nomor_tiket]) }}">Buka tiket <x-ikon nama="right"/></a>
            <details class="akses-terbatas">
                <summary>Data terbatas</summary>
                <p>{{ $t->pelapor?->nama ?? 'Tamu' }} · Skor kepercayaan {{ $t->pelapor?->skor_kepercayaan ?? '—' }}</p>
                <p>{{ $t->latitude ?? '—' }}, {{ $t->longitude ?? '—' }} · Pemeriksa {{ $t->verifikator?->nama ?? '—' }} {{ $t->tiketInduk?->nomor_tiket }}</p>
            </details>
        </article>
    @empty
        <p class="kosong">Tidak ada laporan yang sesuai.</p>
    @endforelse
    @include('internal.halaman',['data'=>$laporans])
</section>
@endsection
