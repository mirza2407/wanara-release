# WANARA | Aplikasi lengkap untuk kompetisi

Aplikasi Laravel ini memakai kode localhost, SQLite baru, aset Vite, Nginx dan PHP-FPM. Gunakan direktori public/ sebagai satu-satunya webroot. Data penelitian dan kredensial tidak disertakan. Profil bawaan mewajibkan autentikasi evaluator. Akses pengunjung publik memerlukan pengaturan server terpisah. Hak admin dan petugas tetap diperiksa Laravel.

## Pemasangan

Gunakan panduan pemasangan dan manifest sumber yang diberikan kepada operator. Verifikasi semua hash sebelum build. Siapkan dependensi melalui Composer install dari lockfile tanpa skrip, plugin atau paket dev, lalu npm ci --ignore-scripts dan npm run build di lingkungan build. Periksa kebutuhan platform dengan composer check-platform-reqs --no-dev. Jangan menjalankan perintah penyiapan Laravel generik. Jangan memasang .env lokal.

Templat staging memerlukan WANARA_PROFILE=full, WANARA_ORIGIN HTTPS dan WANARA_STATE absolut di luar kode. Gunakan staging/baru.php sekali pada ruang state-full baru, kunci privat khusus instalasi dan migrasi database kosong. Pasang data yang disetujui terpisah, validasi 30 desa lewat importir dan jalankan staging/periksa.php sebelum menyiapkan akses. Jangan membuka situs dengan data latihan RC04, direktori storage publik atau akses jaringan keluar PHP. Jangan mengaktifkan worker maupun pengiriman.

## Data dan batasan

Kerawanan historis memakai atribut desa hasil analisis. Ringkasan cuaca 6.2.1 menggunakan pasangan manifest dan data yang diperiksa pembaca. CDD dan FDI tidak menyatakan probabilitas kebakaran. Kesiapan operasional, peringatan sebenarnya dan prediksi tanpa validasi tetap ditahan. Laporan dalam evaluasi tidak memanggil bantuan. Kode integrasi Telegram, Web Push, Google dan GPS tetap tersedia. Direktori relay berisi alat pengujian terpisah dari RC04, tanpa hubungan aktif dengan profil full. Jangan menjalankan relay di host aplikasi.

Peta interaktif memakai [OpenStreetMap](https://www.openstreetmap.org/copyright) dan [OpenTopoMap](https://opentopomap.org/about) dengan atribusi pada lapisan. Ikuti [kebijakan ubin OSM](https://operations.osmfoundation.org/policies/tiles/). Jangan menyimpan paket ubin untuk unduhan massal. Periksa privasi pengunjung, izin sumber dan atribusi lapisan lokal sebelum publikasi. Lihat juga [pemberitahuan komponen](public/NOTICE.txt).
