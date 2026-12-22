# WANARA 1.0 Beta · RC04

[Demonstrasi dan pembaruan dari RC03](KOMPETISI.md) · [Uji privat terpisah](relay/README.md)

**Kode publik · Simulasi untuk evaluasi privat**

Pilih profil sesuai tujuan. Untuk hosting tim gunakan [panduan staging HTTPS](staging/PANDUAN.md) serta [alur branch](staging/BRANCH.md). Profil itu membutuhkan Nginx, PHP-FPM, akses evaluator, penyimpanan privat dan database staging khusus. Instruksi PowerShell di bawah khusus simulasi CLI lokal. Kedua profil memisahkan katalog geografis dari simulasi dan tidak mengaktifkan operasi lapangan.

WANARA membantu pengunjung kawasan Bromo mengenali informasi bahaya kebakaran, menyampaikan temuan asap atau api, dan mengikuti pemeriksaan petugas. Peta tujuan terpisah dari peta latihan dan tiket. Bahaya cuaca, riwayat, peringatan resmi, dan akses wisata punya arti berbeda. Ketiadaan data tidak berarti wilayah aman.

**Gunakan data fiktif saja.** Profil CLI berjalan di komputer peninjau pada 127.0.0.1. [Peta acuan](GEOGRAFI.md) menampilkan batas acuan BPS untuk 30 desa dan relief Copernicus. Peta latihan berisi 30 bidang sintetis. Batas, posisi, laporan dan akun latihan tidak mewakili kondisi lapangan. Jangan gunakan untuk navigasi, respons darurat atau keputusan wisata. Ikuti pengumuman resmi.

## Panduan peninjau

| Tujuan | Buka |
|---|---|
| Memasang di Windows | [Instalasi lokal](#pasang) |
| Memahami indikator dan keterbatasan | [Metodologi](METODOLOGI.md) |
| Memeriksa sumber dan ketentuan | [Dependensi](DEPENDENSI.md) dan [lisensi pihak ketiga](public/NOTICE.txt) |
| Menguji HTTPS di Linux | [Staging, pengujian dan pemulihan](staging/PANDUAN.md) |

Paket ini mereproduksi alur aplikasi dengan data simulasi. Penelitian menggunakan arsip terpisah yang tidak dibagikan di sini. Membuka kode sumber di GitHub tidak membuka layanan laporan untuk masyarakat.

## Yang bisa dicoba

| Peran | Alur |
|---|---|
| Pengunjung tanpa akun | Buka Pantauan, cari Argosari dan periksa identitas wilayah. Pilih Buka peta latihan untuk mencoba simulasi. Lapor pada peta acuan dengan titik rekaan manual dan gambar sintetis opsional. Buka tautan status pribadi. |
| Petugas disetujui | Lihat antrean bersama, buka tiket, periksa foto privat dan catat hasil verifikasi. |
| Administrator | Tinjau ringkasan, setujui atau tolak pengajuan, periksa antrean, simpan draf terenkripsi dan simulasikan siaran. Riwayat membedakan simulasi. |

## Arsitektur

Browser memuat Blade, Alpine.js 3.17.5, Tailwind CSS 4.3.3, Leaflet 1.9.4 dan Plus Jakarta Sans dari aset lokal. Vite 8.4.4 membangun CSS dan JavaScript. Laravel 13.48.0 melayani halaman dan API melalui `public/index.php`. Middleware memeriksa sesi, peran, pembatasan laju dan CSRF. Layanan Laravel menangani lokasi, verifikasi, gerbang cuaca dan siaran. Eloquent menyimpan keadaan simulasi di SQLite. Foto dan draf berada di penyimpanan privat.

Riset mencakup 30 desa di Malang, Pasuruan, Probolinggo dan Lumajang. Batas desa, titik wisata, statistik, observasi dan laporan penelitian tidak ikut paket. Tidak dibutuhkan Python, model, arsip riset, layanan peta daring, Redis atau MySQL aktif.

## Prasyarat

Gunakan salinan bersih pada Windows dan PowerShell 7, di jalur pendek yang dapat ditulis, di luar direktori web, folder sinkronisasi publik dan repositori lain. Gunakan profil browser terpisah. Dibutuhkan internet saat mengambil dependensi dari registri resmi. Tidak ada unduhan data saat aplikasi dijalankan.

- PHP 8.4 atau seri 8 yang memenuhi lockfile dan Composer 2. Gunakan PHP CLI dengan php.ini aktif. Periksa PDO, pdo_sqlite, sqlite3, pdo_mysql (kontrak Composer), gd, fileinfo, mbstring, curl, openssl, XML, DOM, tokenizer, ctype, filter, session, iconv, hash, JSON, PCRE dan zip. Ekstensi perlu tersedia juga saat direktori pemindaian INI diarahkan ke demo/ini.
- Node.js yang memenuhi versi Vite (`^20.19.0 || >=22.12.0`), npm dan browser Chromium modern. Uji otomatis memakai Playwright 1.66.0 dan Chrome lokal. Bila perlu atur `$env:CHROMIUM_PATH` ke executable Chrome atau Chromium yang sudah terpasang.
- Lingkungan acuan memakai PHP 8.4.27, SQLite 3.53.4, Composer 2.10.2, Node.js 26.15.0 dan npm 11.21.3. Sediakan ruang untuk vendor, node_modules dan ruang latihan. Jalankan dari direktori yang berisi beta.ps1.

## Pasang

```powershell
php -v
php -m
composer --version
node --version
npm.cmd --version
composer validate --no-check-publish --no-plugins
composer install --no-interaction --prefer-dist --no-scripts --no-plugins --no-progress
composer check-platform-reqs --no-plugins
npm.cmd ci --ignore-scripts --no-audit --no-fund --prefer-offline
npm.cmd run build
pwsh -NoProfile -File .\beta.ps1 -Aksi Siapkan
```

Hentikan bila ada perintah gagal. Jangan jalankan update, seeder global, migrasi pada database lain, storage:link, artisan serve atau server Vite. Instalasi baru menjalankan 19 migrasi, membuat 30 bidang simulasi, nol pengguna dan nol laporan. Menjalankan Siapkan lagi menolak menimpa ruang yang ada.

### Konfigurasi dan data lokal

`.env.example` mendokumentasikan kontrak. **Jangan membuat .env**. Peluncur memilih ruang lokal dan port. Bootstrap membatasi aplikasi ke PHP CLI lokal, menetapkan APP_ENV beta dan mematikan debug. Kunci acak dibuat sekali di ruang privat. Draf lama memerlukan kunci yang sama. DB, sesi, cache dan lock memakai SQLite milik ruang yang sama. Antrean dinonaktifkan, mail memakai array, HTTP Laravel ditirukan dan koneksi keluar PHP diblokir. Jangan jalankan worker, scheduler atau tunnel.

- `storage/beta/lokal/data.sqlite` menyimpan keadaan sesi interaktif.
- `storage/beta/lokal/app/private/` menyimpan gambar uji dan draf. Seluruh `storage/` termasuk kunci dan bukti uji harus tetap privat.
- Kode aplikasi memakai jalur tiket biasa di database simulasi. Nilai internal seperti sumber aktual tidak membuktikan kejadian nyata. Jangan impor hasil latihan ke sistem operasi atau penelitian.

## Akun dan demonstrasi

Buat admin uji satu kali melalui terminal interaktif tepercaya. Perintah membungkus `php artisan wanara:admin`. Isi surel baru berakhiran `.test`, nama rekaan dan sandi unik sepanjang 12–72 karakter lewat dua prompt tersembunyi. Jangan masukkan sandi dalam perintah atau berkas. Tidak ada akun bawaan.

```powershell
pwsh -NoProfile -File .\beta.ps1 -Aksi Admin
pwsh -NoProfile -File .\beta.ps1 -Aksi Buka
```

Buka [beranda lokal](http://127.0.0.1:8711). Bila port dipakai, jalankan Buka dengan `-Port 8712` dan gunakan port yang sama di semua jendela. Gunakan satu host 127.0.0.1. Hentikan dengan Ctrl+C. Untuk membuka kembali cukup jalankan Buka. Jangan menjalankan ulang Siapkan atau Admin saat memulai ulang.

1. Di profil admin, masuk di `/masuk`. Tujuan admin adalah `/admin/tinjauan`.
2. Di profil browser terpisah, buka `/daftar-petugas`. Gunakan nama rekaan, surel uji berbeda, nomor fiktif berawalan 000 dan sandi unik. Periksa status menunggu setelah masuk.
3. Di profil admin, buka `/admin/pengajuan`, pilih Setujui dan konfirmasi. Petugas membuka `/petugas` lalu masuk kembali dengan surel atau nomor uji. Batas bersama masuk dan daftar adalah lima percobaan per menit per IP.
4. Di sesi tamu ketiga, buka `/pantauan`, cari Argosari dan periksa batas acuan. Buka peta latihan untuk memilih Besok. GPS nonaktif. Riwayat tanpa arsip menampilkan keterangan tidak tersedia. Di `/lapor`, ketuk tengah peta, konfirmasi titik, pilih temuan dan tinjau laporan latihan. Kirim ke server lokal. Simpan tautan status secara privat.
5. Di antrean petugas buka nomor tiket yang sama. Pilih Verifikasi lapangan, catat hasil latihan bukan api, tinjau dan konfirmasi. Muat ulang status di sesi tamu.
6. Di `/admin/siaran` ubah templat, wilayah, kanal dan isi. Simpan draf lalu muat ulang. Pilih Simulasikan dan konfirmasi. Periksa `/admin/log-siaran` untuk satu simulasi tanpa penerima. Siarkan sekarang tetap terkunci.

## Pemeriksaan dan pemulihan

```powershell
pwsh -NoProfile -File .\beta.ps1 -Aksi Uji
```

Uji integrasi membuat ruang baru `storage/beta/uji-*`, port loopback bebas, kunci sendiri dan dua akun acak. Browser menjalankan tiga sesi dan memeriksa halaman, akses, CSRF, penolakan GPS, tiket dengan gambar buatan, foto privat, siaga, draf dan riwayat. Skrip keluar dengan kode 1 jika gagal. Bukti layar hanya untuk tinjauan privat di subfolder bukti. Uji ini tidak menggantikan seluruh rangkaian pengujian sumber.

Bila pemasangan gagal, periksa ekstensi, akses tulis bootstrap/cache dan storage, port, Chrome dan manifest Vite. Jalankan di salinan baru dari berkas kandidat yang sama untuk mengulang dari nol. Jangan memindahkan database atau kunci antarinstalasi. Jika mendapat 429, tunggu satu menit. Jangan merekam sandi, alamat tiket atau data pribadi.

## Batas operasional dan atribusi

- Tidak ada prakiraan aktif, pelatihan atau inferensi ML. CDD dan FDI adalah indikator cuaca. Gerbang Phase 4-A tetap menahan keputusan dan pengiriman. Aplikasi web tidak membuka koneksi Telegram, Web Push atau Google. GPS, impor dan peringatan resmi tetap dinonaktifkan. Relay uji privat bersifat opsional dan berjalan di luar aplikasi. API riwayat mengembalikan 503 saat arsip terverifikasi tidak tersedia. Pemeriksaan hash tetap berlaku.
- Referensi penelitian meliputi Open-Meteo IFS, NASA FIRMS, BPBD, analisis Google Earth Engine, batas dengan atribut Lapak GIS 2024 dan POI [OpenStreetMap contributors](https://www.openstreetmap.org/copyright) berlisensi ODbL. Tidak ada salinan data penelitian tersebut dalam paket. Batas acuan HDX dan relief lokal memiliki [sumber dan syarat tersendiri](GEOGRAFI.md). Periksa lisensi masing-masing sebelum distribusi, termasuk agregat dan turunan.
- Lihat [inventaris dependensi](DEPENDENSI.md). Hak atas karya tim tetap pada pemegang hak masing-masing. Nama paket Composer mengikuti proyek asal untuk konsistensi lockfile. Pemasangan memakai dependensi terkunci. Codex membantu persiapan kandidat, dokumentasi dan pengujian otomatis.
- Hosting terbatas pada profil staging dengan HTTPS, akses evaluator dan webroot `public/` saja. Profil produksi tidak didukung. Jangan meneruskan port demonstrasi ke internet.
