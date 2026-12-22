@extends('layouts.publik')
@section('judul','Informasi')
@section('konten')
<section class="max-w-3xl mx-auto p-6 space-y-5">
    <h1 class="text-2xl font-bold">Informasi</h1>
    <p>WANARA membantu pengunjung melihat wilayah dan melaporkan indikasi kebakaran. Petugas memeriksa laporan. Hanya pihak berwenang yang dapat menetapkan peringatan.</p>
    <h2 id="dataset" class="text-xl font-bold">Sumber dan batasan</h2>
    <p>Pantauan memakai 30 batas desa acuan April 2020. Batas dapat berubah. Jangan gunakan peta sebagai panduan jalan, batas taman nasional, atau bukti akses wisata.</p>
    <p>Indonesia Subnational Administrative Boundaries, COD-AB v01. BPS Indonesia melalui OCHA ROAP dan <a class="tautan" rel="noreferrer" href="https://data.humdata.org/dataset/cod-ab-idn">HDX</a>, <a class="tautan" rel="noreferrer" href="https://creativecommons.org/licenses/by/3.0/igo/">CC BY 3.0 IGO</a>. WANARA memilih wilayah, membulatkan koordinat dan menambahkan label.</p>
    <p>Relief berasal dari model permukaan 90 m. <span lang="en">Relief produced using Copernicus WorldDEM™-90 © DLR e.V. 2010-2014 and © Airbus Defence and Space GmbH 2014-2018 provided under COPERNICUS by the European Union and ESA; all rights reserved.</span></p>
    <details><summary>Lisensi relief dan penggunaan ulang</summary>
        <p>Organisasi yang bertanggung jawab atas program Copernicus berdasarkan hukum atau pelimpahan wewenang tidak menanggung tanggung jawab apa pun atas penggunaan Copernicus WorldDEM™-90. Tidak ada pengesahan resmi terhadap WANARA. Pengguna yang membagikan ulang relief wajib meneruskan ketentuan lisensi, atribusi dan penafian ini. <a rel="noreferrer" class="tautan" href="https://dataspace.copernicus.eu/sites/default/files/media/files/2025-06/copernicus_contributing_mission_data_access_v2_cop_dem_licenses.pdf#page=19">Lisensi GLO-90</a></p>
    </details>
    <p>Laporan latihan memakai peta acuan. Titik rekaan tidak menjadi kejadian nyata atau peringatan resmi. Cuaca, kejadian asli dan titik wisata tidak disertakan.</p>
    <p>Hari kering berturut-turut (CDD) dan indeks bahaya cuaca (FDI) tidak menentukan izin berkunjung. Tanpa data terkini, bahaya belum bisa dinilai.</p>
    <a class="tautan" href="/notifikasi">Peringatan resmi</a> · <a class="tautan" href="/evakuasi">Evakuasi</a>
    <p><a class="tautan" href="/pantauan">Buka Pantauan</a></p>
</section>
@endsection
