@extends('layouts.admin')
@section('judul','Data wilayah')
@section('konten')
<header class="judul-kerja">
    <div><h1>Data wilayah</h1><p>30 desa · BPS / HDX · April 2020</p></div>
    <a class="tombol" href="/metode#dataset">Sumber dan batasan</a>
</header>
<section class="bidang blok-kerja" x-data="{cari: '', get kata(){ return this.cari.trim().toLowerCase() }}">
    <h2>Peta acuan</h2>
    <p>Pilih desa untuk membuka peta. Batas wilayah terkunci agar tetap sesuai sumber.</p>
    <label class="cari-acuan">Cari desa, kecamatan, kabupaten atau kode
        <input type="search" x-model="cari" placeholder="Contoh: Ngadas" autocomplete="off">
    </label>
    @foreach(collect(app(\App\Services\KatalogAcuan::class)->daftar())->sortBy('nama') as $d)
        <a class="baris-acuan" x-show="$el.dataset.indeks.includes(kata)"
           data-indeks="{{ strtolower(implode(' ', [$d['nama'], $d['alias'] ?? '', $d['kecamatan'], $d['kabupaten'], $d['id']])) }}"
           href="/pantauan#{{ $d['id'] }}">
            <div><strong>{{ $d['nama'] }}</strong><small>{{ $d['kecamatan'] }}, {{ $d['kabupaten'] }} · {{ $d['id'] }}</small></div>
            <x-ikon nama="arrowUp"/>
        </a>
    @endforeach
    <p class="kosong hasil-wilayah">Wilayah tidak ditemukan.</p>
</section>
<section class="bidang blok-kerja">
    <h2>Wilayah latihan</h2>
    <p>Grid latihan tetap terpisah dari desa acuan. Impor data penelitian terkunci.</p>
    <a class="tombol" href="/pantauan?mode=latihan">Buka peta latihan</a>
</section>
@endsection
