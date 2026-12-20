@extends('layouts.publik')
@section('judul','Informasi')
@section('konten')
<section class="max-w-3xl mx-auto p-6 space-y-5">
    <h1 class="text-2xl font-bold">Informasi</h1>
    <p>WANARA membantu pengunjung melihat wilayah dan melaporkan indikasi kebakaran. Petugas memeriksa laporan. Hanya pihak berwenang yang dapat menetapkan peringatan.</p>
    <h2 id="dataset" class="text-xl font-bold">Sumber dan batasan</h2>
    <p>Bidang dan titik pada peta dibuat untuk latihan. Nama Argosari hanya contoh pencarian. Data cuaca, acuan 2023, titik wisata dan kejadian asli tidak disertakan.</p>
    <p>Hari kering berturut-turut (CDD) dan indeks bahaya cuaca (FDI) tidak menentukan izin berkunjung. Tanpa data terkini, bahaya belum bisa dinilai.</p>
    <a class="tautan" href="/notifikasi">Peringatan resmi</a> · <a class="tautan" href="/evakuasi">Evakuasi</a>
    <p><a class="tautan" href="/pantauan">Buka Pantauan</a></p>
</section>
@endsection
