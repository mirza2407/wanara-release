@extends('layouts.admin')
@section('judul','Data wilayah')
@section('konten')
<header class="judul-kerja"><div><h1>Data wilayah</h1><p>Batas administrasi dan hasil analisis historis.</p></div></header>
<div class="ringkasan">
    <section class="bidang susun">
        <h2>Impor hasil analisis</h2>
        <p>Gunakan ekspor Google Earth Engine. Periksa sumber dan wilayah sebelum impor.</p>
        @unless(session('mode_demo'))
            <form class="susun" action="{{ route('admin.dataset.impor') }}" method="POST" enctype="multipart/form-data"
                data-sasaran="Data historis · Kawasan Bromo" data-dasar="Unggahan pengelola · {{ now()->timezone('Asia/Jakarta')->format('d/m/Y H.i') }} WIB · Belum diverifikasi independen.">
                @csrf
                <label>Hasil analisis CSV@include('internal.berkas',['nama'=>'dataset_csv','tipe'=>'.csv,text/csv','label'=>'Hasil analisis CSV'])<small>Maksimal 2 MB dan 1.000 baris. Pertahankan nilai kosong.</small></label>
                <label>Poligon GeoJSON@include('internal.berkas',['nama'=>'wilayah_geojson','tipe'=>'.geojson,.json,application/geo+json,application/json','label'=>'Poligon GeoJSON'])<small>Maksimal 15 MB. FeatureCollection WGS 84, Polygon atau MultiPolygon tertutup.</small></label>
                <button disabled :disabled="false" class="tombol utama" data-akibat="Bagian data yang diunggah akan menggantikan versi sebelumnya di peta publik. Periksa kembali cakupan berkas.">Tinjau impor</button>
            </form>
        @endunless
    </section>
    <section class="bidang">
        <h2>Status data</h2>
        <dl class="fakta-kerja">
            <div><dt>Administrasi</dt><dd>{{ isset($metadata['jumlah_fitur']) ? $metadata['jumlah_fitur'].' fitur · '.$metadata['crs'] : 'Belum tersedia' }}</dd></div>
            <div><dt>Wilayah analisis</dt><dd>{{ isset($dataset['wilayah']) ? count($dataset['wilayah']['features']).' poligon / multipoligon' : 'Belum diimpor' }}</dd></div>
            <div><dt>Analisis historis</dt><dd>{{ isset($dataset['analisis']) ? count($dataset['analisis']['baris']).' baris · '.$dataset['analisis']['diimpor_pada'] : 'Menunggu CSV' }}</dd></div>
        </dl>
        <details class="buka-kerja"><summary>Cara menyiapkan berkas</summary>
            <p>Jalankan skrip di editor GEE dengan akses aset Wilayah. Jalankan ekspor Dataset_PyroGuard_Bromo_2023 dan Wilayah_PyroGuard. Unduh CSV dan GeoJSON dari Drive. GeoTIFF untuk QGIS tidak ditayangkan di sini.</p>
            @if(is_file(public_path('data/pyroguard-gee.js'))) <a class="teks" href="{{ asset('data/pyroguard-gee.js') }}" download>Unduh skrip GEE</a> @else <span>Unduhan belum tersedia.</span> @endif 
        </details>
        <a class="teks" href="{{ route('pantauan') }}">Lihat peta <x-ikon nama="arrowUp"/></a>
    </section>
</div>
@endsection
