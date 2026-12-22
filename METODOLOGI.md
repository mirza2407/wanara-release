# Metodologi dan batas penggunaan

## Apa yang direproduksi

[Katalog RC03](GEOGRAFI.md) memakai batas acuan tersendiri. Identitas dan cakupan geometri latihan, katalog dan penelitian tidak dapat dipertukarkan.

Paket kompetisi mereproduksi aplikasi untuk evaluasi antarmuka, pemisahan hak akses, alur laporan hingga verifikasi, serta simulasi siaran. [Pembuat data latihan](demo/siapkan.php) menghasilkan 30 bidang sintetis dengan identitas dari [registri simulasi](config/desa.php). Argosari dipakai sebagai contoh pencarian. Posisi, batas dan hasil latihan tidak mewakili desa nyata. Tidak ada akun bawaan, data kebakaran asli atau label penelitian di dalam paket.

Setiap instalasi baru memiliki kunci acak dan basis data sendiri. Pada pengujian, hasil yang diharapkan adalah 30 wilayah yang dapat dicari, satu laporan latihan, satu verifikasi, satu catatan simulasi, nol penerima dan nol peringatan. Kunci, sesi, waktu dan nomor internal tidak harus identik antarinstalasi. Ikuti [petunjuk uji](README.md#pemeriksaan-dan-pemulihan).

## Rancangan penelitian

Unit analisis historis adalah desa per hari WIB. Studi mencakup 30 desa, 1 Januari 2020 hingga 30 November 2026. Beberapa desa berbagi grid cuaca. Baris desa-hari tidak boleh diasumsikan sebagai pengukuran independen. Panel penelitian, geometri sumber, skrip analitik dan bukti insiden tidak disertakan. Angka penelitian tidak dapat dihitung ulang hanya dengan paket web ini.

- Analisis retrospektif memakai hari cuaca lengkap A = D dan tanggal sasaran T = D+1. Hujan per jam mewakili interval sebelumnya. Dalam WIB, akumulasi hari D mencakup interval yang berakhir pukul 01.00 sampai 23.00 hari D dan pukul 00.00 hari D+1. Desember 2019 dipakai untuk inisialisasi. Awal 1 Desember 2026 melengkapi interval terakhir, tanpa memperpanjang periode studi.
- Desain operasional untuk penerbitan pukul 18.00 WIB memakai batas ketersediaan 17.00 WIB dan jangkar observasi A = D−1. Keberadaan arsip historis tidak membuktikan ketersediaan data pada waktu tersebut. Versi produk, kelengkapan, waktu penerimaan dan kesegaran memerlukan bukti. Lihat [gerbang cuaca](app/Services/Risiko/GerbangCuaca.php).
- Deteksi panas satelit adalah indikasi termal. Jumlah nol pada produk yang tersedia tidak membuktikan tidak adanya kebakaran. Produk yang hilang, cakupan pengamatan yang belum diketahui dan nihil deteksi memiliki arti berbeda.
- Tanggal laporan tidak otomatis sama dengan awal kejadian. Temuan yang belum diverifikasi tidak menjadi label. Nilai target yang tidak diketahui tidak diperlakukan sebagai negatif. Pelatihan dan inferensi pembelajaran mesin tidak dijalankan.

## Indikator cuaca

[CDD](app/Services/Risiko/KalkulatorCdd.php) menghitung hari kering berturut-turut. Hujan harian minimal 1 mm mengembalikan hitungan ke nol. Tanpa awal deret yang dapat dibuktikan, panjang deret teramati hanya menjadi batas bawah. Input yang hilang dapat menyebabkan CDD eksak dan FDI tidak tersedia.

[FDI](app/Services/Risiko/KalkulatorFdi.php) menggabungkan CDD, kelembapan relatif minimum dalam persen dan angin maksimum dalam km/jam. Setiap komponen dibulatkan ke dua desimal, lalu ke bilangan bulat dengan nilai tengah menjauhi nol. Dengan R sebagai kedua pembulatan tersebut, rumus yang dipertahankan adalah

```text
FDI = min(100, R(2.85 × CDD) + R(0.35 × (100 − RH_min)) + R(0.30 × angin_maks))
```

Kategori internal CDD memakai interval 0–7, 8–14 dan ≥15 hari. Kondisi numerik CDD ≥15 bersama FDI >80 belum cukup untuk memutuskan siaga. FDI bukan probabilitas kebakaran. Kategori internal tidak menentukan keamanan perjalanan atau izin masuk kawasan.

## Yang terlihat di aplikasi

Tanpa arsip yang sesuai dengan [kontrak dan hash riwayat](app/Http/Controllers/Api/V1/RiwayatCuacaController.php), layanan riwayat mengembalikan HTTP 503. Jangan mengganti hash atau memasangkan angka asli dengan kode simulasi. Data cuaca, laporan, peringatan resmi dan akses wisata harus dibaca terpisah. Draf administrator bersifat privat. Simulasi tidak mengubah status siaga atau mengirim pesan.

## Referensi dan atribusi

- [Open-Meteo](https://open-meteo.com/en/docs/historical-forecast-api) menjadi referensi cuaca historis IFS. Perhatikan [ketentuan data dan atribusi](https://open-meteo.com/en/license) bila mengolah ulang data.
- [NASA FIRMS](https://firms.modaps.eosdis.nasa.gov/) menjadi referensi titik panas. Bukti BPBD menjadi bahan peninjauan kejadian. Akses arsip dan identitas pelapor tidak dibagikan.
- Referensi geografis proyek mencakup batas beratribusi Lapak GIS 2024, analisis Google Earth Engine serta POI © [OpenStreetMap contributors](https://www.openstreetmap.org/copyright) dengan ODbL. Paket tidak memuat batas, POI, arsip QGIS atau ubin penyedia tersebut.
- [Inventaris dependensi](DEPENDENSI.md) dan [pemberitahuan lisensi](public/NOTICE.txt) mencakup perangkat lunak dan aset pustaka. Masing-masing pemegang hak mempertahankan ketentuannya.
