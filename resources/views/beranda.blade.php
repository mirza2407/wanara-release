@extends('layouts.publik')
@section('judul', 'Beranda')
@section('konten')
@include('komponen.peringatan')
<section class="panorama">
    <div class="intro">
        <p class="lokasi"><x-ikon nama="pin"/>Bromo Tengger Semeru</p>
        <h1>Kenali risikonya.<br><em>Jaga hutannya.</em></h1>
        <p>Periksa kerawanan kebakaran di 30 desa sekitar Bromo dan laporkan tanda asap atau api.</p>
        <div class="ajakan">
            <a class="aksi" href="{{ route('pantauan') }}"><x-ikon nama="map"/>Buka Pantauan</a>
            <a class="aksi garis" href="{{ route('lapor.index') }}"><x-ikon nama="report"/>Laporkan Kejadian</a>
        </div>
    </div>
</section>
<section class="langkah" aria-labelledby="cara">
    <h2 id="cara">Cara menggunakan WANARA</h2>
    <div>
        @foreach([
            ['pin','Pilih wilayah','Cari desa di peta atau gunakan lokasi Anda.','pantauan'],
            ['layers','Lihat kerawanan','Kenali riwayat desa dan periksa peringatan resmi.','metode'],
            ['report','Laporkan temuan','Kirim lokasi dan ciri asap atau api untuk diperiksa petugas.','lapor.index']
        ] as [$ikon,$judul,$teks,$rute])
            <a href="{{ route($rute) }}"><span class="simbol"><x-ikon :nama="$ikon"/></span><span><strong>{{ $judul }} <x-ikon nama="right"/></strong>{{ $teks }}</span></a>
        @endforeach
    </div>
</section>
<section class="cakupan">
    <div><h2>Cakupan penelitian</h2>
        <p>30 desa di Kabupaten Malang, Pasuruan, Probolinggo, dan Lumajang.</p>
        <p>Peta menunjukkan kerawanan historis. Cuaca terkini belum dapat dinilai. Ikuti arahan resmi petugas.</p>
    </div>
    <a class="aksi garis" href="{{ route('metode') }}#dataset">Pelajari sumber data <x-ikon nama="arrow"/></a>
</section>
@endsection
