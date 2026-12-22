# Peta acuan Bromo · RC03

Pantauan membuka peta referensi lokal yang dapat dibaca tanpa akses GPS. Informasi ini tidak menentukan batas hukum desa, batas kawasan konservasi, rute, izin kunjungan, kejadian atau keamanan saat ini.

## Batas desa

Badan Pusat Statistik (BPS Indonesia), *Indonesia – Subnational Administrative Boundaries*, COD-AB v01 ADM4, kontributor OCHA ROAP melalui [HDX](https://data.humdata.org/dataset/cod-ab-idn). [Lisensi Creative Commons Attribution 3.0 IGO](https://creativecommons.org/licenses/by/3.0/igo/). Pertahankan nama sumber, tautan, ketentuan lisensi dan keterangan adaptasi saat membagikan kembali. Penggunaan data tidak menyiratkan dukungan penerbit.

- [Arsip sumber](https://data.humdata.org/dataset/84a1d98a-790b-4d66-9d14-bbfa48500802/resource/54b70ea8-1606-45b3-8f71-fbfb22734559/download/idn_admin_boundaries.geojson.zip) SHA-256 `f9eae0298558a4ee82c11efe48d4c30f607331586ecd1296b1c5676fa8494916`. Anggota `idn_admin4.geojson`, urutan bujur, lintang (CRS84). Berlaku sebagai acuan per 1 April 2020. Tanggal pembaruan paket tidak menjadikan batas ini batas terkini.
- WANARA memilih 30 fitur di 9 kecamatan. Probolinggo 11, Pasuruan 7, Lumajang 7, Malang 5. `resources/geo/desa.json` mempertahankan kode sumber `adm4_srcid` sebagai id, nama dan hierarki wilayah. Kode hanya berlaku untuk sumber itu. Koordinat dibulatkan ke tujuh desimal, orientasi cincin diseragamkan dan titik label dihitung di dalam poligon. Titik label tidak menunjukkan lokasi kejadian atau pusat pemerintahan.
- Ejaan tampilan mengikuti HDX. Gubugklakah menemukan Gubukklakah di Poncokusumo dan Ranupani menemukan Ranupane di Senduro. Ngadas dan Ngadirejo masing-masing memiliki dua hasil. Selalu periksa kecamatan dan kabupaten.
- Kode studi dan geometri penelitian tidak disertakan. Pemeriksaan silang nama dan tumpang tindih hanya untuk mengenali desa. Cakupan spasial sumber berbeda. Jangan memindahkan angka historis ke batas baru tanpa validasi unit analisis dan izin distribusi.

## Relief

[Copernicus DEM GLO-90](https://registry.opendata.aws/copernicus-dem/), diakses 22 Desember 2026. Empat grid elevasi S08 dan S09 pada E112 dan E113. WANARA memotong wilayah 112,30–113,60 BT dan 7,50–8,50 LS, menyampel ulang sesuai proyeksi peta dan menghitung bayangan lereng untuk satu citra lokal. Warna relief menunjukkan bentuk permukaan, bukan risiko. Sumber elevasi mentah tidak disertakan.

Relief produced using Copernicus WorldDEM™-90 © DLR e.V. 2010-2014 and © Airbus Defence and Space GmbH 2014-2018 provided under COPERNICUS by the European Union and ESA; all rights reserved.

Organisasi yang bertanggung jawab atas program Copernicus berdasarkan hukum atau pelimpahan wewenang tidak menanggung tanggung jawab apa pun atas penggunaan Copernicus WorldDEM™-90. Tidak ada pengesahan resmi terhadap WANARA. Pengguna yang membagikan ulang relief wajib meneruskan ketentuan lisensi, atribusi dan penafian ini. [Lisensi GLO-90](https://dataspace.copernicus.eu/sites/default/files/media/files/2025-06/copernicus_contributing_mission_data_access_v2_cop_dem_licenses.pdf#page=19).

## Perbedaan dari RC02

RC02 langsung membuka 30 bidang latihan berbentuk kisi. RC03 membuka peta acuan 30 desa, pencarian wilayah dan panel detail. Tombol Buka peta latihan membawa pengunjung ke kisi RC02. Seluruh alur laporan, persetujuan petugas dan siaran tetap memakai state latihan. Tidak ada perubahan skema, rumus atau dependensi.

## Pemisahan dan pengujian

- `/pantauan` membaca katalog dan relief dari aset Vite setempat. Tanpa pencarian lokasi perangkat, permintaan API latihan atau kiriman koordinat. Peta dan kartu detail menampilkan status ketersediaan. Periode kajian 1 Januari 2020–30 November 2026 WIB hanya memberi konteks waktu. Tidak ada angka historis, prakiraan atau label keamanan. FDI adalah indeks, bukan probabilitas.
- `/pantauan?mode=latihan` memakai SQLite simulasi RC02. `/lapor` tetap khusus latihan. RC04 dapat memakai fragmen URL berisi ID desa acuan untuk memusatkan peta Lapor di perangkat. Tidak ada titik terpilih sebelum tindakan pengguna. Server memeriksa koordinat rekaan secara mandiri. Jangan mengimpor geometri ke tabel latihan atau menghubungkan kode DS-FEED dengan kode acuan. Foto harus rekaan.
- Jalankan tes di lingkungan terisolasi sesuai [panduan staging](staging/PANDUAN.md). `tests/demo.mjs` memanggil `tests/jelajah.mjs` sebelum regresi alur latihan. Folder bukti dan manifest pemeriksaan disimpan privat di luar repositori.
