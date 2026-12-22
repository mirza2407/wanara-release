# WANARA v1.0 Beta · Staging privat

Tujuan profil ini adalah evaluasi tim pada satu host Linux. Semua akun dan laporan harus rekaan. Jangan mengarahkan hosting ke branch yang belum disanitasi. Jangan menggunakan basis data, kunci, DNS atau foto produksi dalam latihan. Baca seluruh panduan sebelum menjalankan perintah pada host yang disetujui.

## Pilihan hosting

Pilih VPS Linux terkelola dengan akses SSH, HTTPS, Nginx, pool PHP-FPM tersendiri, disk lokal persisten, cadangan terenkripsi, dan kontrol jaringan keluar. Gunakan subdomain khusus. Kapasitas awal yang diusulkan untuk tim kecil adalah 2 vCPU, 2 GB RAM dan 20 GB disk. Angka ini perkiraan untuk evaluasi, belum diuji beban. Hosting statis dan runtime dengan sistem berkas sementara tidak sesuai. Hosting bersama harus mampu menerapkan seluruh kontrol di bawah ini.

- PHP 8.4+ yang memenuhi lockfile. Pengujian Linux menggunakan PHP 8.5.4, Composer 2.10.2, Nginx 1.28.3. Periksa gd, fileinfo, pdo_mysql (syarat Composer), pdo_sqlite, sqlite3, mbstring, XML, DOM, tokenizer, curl, openssl, zip, ctype, session dan ekstensi yang diperiksa Composer. Laravel 13.48.0 sesuai composer.lock.
- SQLite satu host pada disk lokal untuk DB, sesi, cache dan lock. Gunakan satu pool kecil. Nomor telepon tidak mempunyai indeks unik. Lock bersama penting saat pendaftaran dan simulasi. Jangan pindah ke MySQL, NFS, banyak node atau pekerja antrean dengan sekadar mengganti variabel. Perubahan itu perlu profil dan pengujian terpisah.
- Mesin build memakai Node yang memenuhi lockfile Vite. Acuan Windows memakai Node 26.15.0, npm 11.21.3. Webroot hanya `public/`. Jangan jalankan Vite dev server, PHP built-in, scheduler, seeder global atau storage:link pada host evaluasi.
- [Panduan deployment Laravel](https://laravel.com/php/docs/13.x/deployment) dan [atomic locks](https://laravel.com/php/docs/13.x/cache#atomic-locks) menjadi rujukan umum. Kontrol khusus WANARA di bawah ini tetap diperlukan.

## Peningkatan dari RC02 ke RC03

Gunakan langkah ini hanya sesudah persetujuan dan publikasi commit RC03. Ambil SHA yang disetujui serta SHA256SUMS privat melalui saluran tepercaya. Jangan menjalankan inisialisasi database bagian 2, seeder atau rotasi kunci pada state yang sudah ada. Peta acuan berasal dari berkas statis. Periode kajian ditampilkan tanpa angka historis.

1. Buat direktori kosong rc03. Gunakan SHA kandidat yang disetujui, bukan posisi terbaru branch yang belum diperiksa. Ekspor hanya commit RC03 dengan git archive. Cocokkan SHA-256 manifest dengan laporan privat. Dari akar ekspor yang belum dipasangi dependensi, periksa seluruh hash melalui sha256sum --strict -c /jalur/privat/SHA256SUMS. Pastikan tidak ada berkas tambahan. Jalankan instalasi dan build di bagian 1 dengan jalur rc03. Periksa hasil audit dependensi. Jangan memakai cache build lama.
2. Pertahankan konfigurasi origin, TLS, pagar evaluator, FPM, batas jaringan, webroot current/public dan direktori state RC02. Tidak ada migrasi baru. Jangan memuat katalog atau riwayat ke SQLite. Periksa status migrasi. Hentikan bila ada migrasi tertunda.
3. Ikuti prosedur snapshot dan symlink bagian 5. Jalankan pemeriksaan staging. Harapkan 401 tanpa evaluator, 200 untuk /up setelah autentikasi. Uji /pantauan, pencarian kedua Ngadas, kedua alias, pesan riwayat belum tersedia, peta latihan serta formulir tanpa koordinat bawaan. Jangan mengirim laporan pada state bersama. Pastikan draf tetap dapat dibuka dan siaran nyata tertahan.
4. Jika gagal, tahan akses, hentikan penulisan, kembalikan symlink ke direktori RC02 yang sudah diverifikasi, bersihkan cache tampilan dan muat ulang FPM. Ulangi pemeriksaan bagian 5. Pertahankan state yang sama. Jangan mengembalikan snapshot di atas transaksi baru.

## 1. Persiapan rilis

Mulai di mesin build tepercaya dengan Git, Bash dan direktori kerja kosong. Ambil SHA lengkap dari laporan rilis yang disetujui. Periksa SHA dan jumlah berkas sebelum mengekspor kode. Blok berikut khusus instalasi baru. Untuk pembaruan ikuti prosedur di atas. Direktori tujuan harus baru dan dapat dibuat oleh akun penerbit.

```bash
set -euo pipefail
read -rp "SHA rilis yang disetujui " SHA
[[ "$SHA" =~ ^[0-9a-f]{40}$ ]]
git clone --no-checkout --single-branch --branch main https://github.com/mirza2407/wanara-release.git sumber
test "$(git -C sumber rev-parse HEAD)" = "$SHA"
test "$(git -C sumber ls-tree -r --name-only "$SHA" | wc -l)" -eq 233
mkdir /srv/wanara/releases/rc01
git -C sumber archive "$SHA" | tar -x -C /srv/wanara/releases/rc01
```

Jika SHA berbeda, hentikan pemasangan dan periksa versi yang disetujui. Bila mesin build terpisah, pindahkan hasil rilis beserta vendor dan public/build melalui koneksi privat ke direktori versi yang sama di host. Kecualikan node_modules, rahasia, state dan direktori Git.

Gunakan direktori rilis baru, misalnya `/srv/wanara/releases/rc01`. Pastikan daftar dan hash dari audit cocok sebelum pemasangan. Salin juga dotfiles seperti .env.example dan bootstrap/cache/.gitignore. Jangan menyertakan .git atau Audit. Simpan rilis lama untuk pemulihan. Contoh memakai akun penerbit kode untuk build dan pengguna sistem terpisah `wanara` untuk FPM. Nginx memakai `www-data`. Sesuaikan dengan distribusi dan batas akses host. Jangan beri FPM hak tulis pada kode.

```bash
cd /srv/wanara/releases/rc01
composer validate --no-check-publish --no-plugins
composer install --no-dev --prefer-dist --no-interaction --no-scripts --no-plugins --optimize-autoloader
composer check-platform-reqs --no-dev --no-plugins
npm ci --ignore-scripts --no-audit --no-fund --prefer-offline
npm run build
test -s public/build/manifest.json
```

Build npm boleh berjalan pada mesin build terisolasi. Hanya hasil public/build yang diperlukan saat runtime. Sebelum membuka akses, tinjau advisori pada mesin build yang diizinkan dengan `composer audit --locked --no-plugins` dan `npm audit`. Perintah audit daring memberi layanan audit metadata paket. Tinjau temuan secara manual dan jangan lakukan pembaruan otomatis.

## 2. Lingkungan, database dan admin

Buat `/srv/wanara/private` milik wanara dengan mode 0700. Salin staging/staging.env.example ke `/etc/wanara/staging.env` di luar rilis, batasi akses dan ganti domain contoh. Isi hanya tiga variabel yang sudah ditentukan. Gunakan nilai HTTPS tanpa garis miring penutup. Samakan nilai dengan pool FPM. Jangan membuat .env. Profile staging membaca variabel proses dan mengunci APP_ENV=staging, APP_DEBUG=false, TLS, sesi terenkripsi, Secure, HttpOnly dan SameSite Strict. Cookie khusus host tidak boleh memakai domain bersama.

```bash
# Di shell pengguna wanara. Pastikan versi php sama dengan FPM.
cd /srv/wanara/releases/rc01
umask 077
set -a
. /etc/wanara/staging.env
set +a
export PHP_INI_SCAN_DIR="$PWD/staging:"
php demo/siapkan.php
php artisan migrate:status
php staging/periksa.php
php artisan wanara:admin
```

Gunakan tanda titik dua terakhir agar PHP tetap memindai konfigurasi ekstensi bawaan Linux. Jika host memiliki direktori pemindaian khusus, sertakan juga. Hentikan jika salah satu perintah gagal. Siapkan hanya sekali saat state belum ada. Ia membuat state privat, kunci acak 32 byte, data.sqlite, 19 migrasi, 30 desa sintetis, nol tiket dan nol akun. Masukkan identitas admin fiktif baru dan sandi unik melalui prompt tersembunyi. Jangan memasukkan sandi di perintah atau dokumen. Gunakan akun web terpisah untuk setiap peran.

Pertahankan direktori state antarversi. Kunci di `$WANARA_STATE/kunci` adalah sumber APP_KEY. Jangan menjalankan key:generate atau menyalin kunci CLI latihan. Lindungi kunci dan database dengan mode 0600, state 0700. Draf dan foto berada di app/private pada state. Draf terenkripsi, foto dibatasi hak akses aplikasi. Gunakan enkripsi disk dan backup. Jangan log URI tiket, koordinat, payload atau autentikasi. Terapkan pembatasan akses dan retensi juga pada proxy serta alat observabilitas. Pantau metrik agregat. Profil ini mematikan log permintaan dan aplikasi. Siapkan observabilitas teredaksi sebelum evaluasi lebih luas.

## 3. Nginx dan PHP-FPM

1. Pasang pool staging/pool.conf pada FPM yang disetujui. Ganti nama pengguna, path socket, nilai WANARA_ORIGIN dan WANARA_STATE sesuai host. Gunakan pool khusus dengan clear_env. PHP CLI dan pool harus memblokir fungsi jaringan dalam isolasi.ini. Terapkan pula aturan egress default-deny untuk proses aplikasi. Jangan mengaktifkan URL eksternal, scheduler, Telegram, Web Push, Google atau pekerja antrean.
2. Pasang templat staging/nginx.conf di dalam konteks http Nginx dengan MIME types aktif. Gunakan domain, sertifikat publik valid dan socket yang sama dengan pool. Arahkan `/srv/wanara/current` ke rilis baru melalui symlink yang dikelola operator. Jalur Nginx berakhir di current/public. Tolak host lain melalui virtual host default. Tutup HTTP atau alihkan tanpa merekam URL tiket. Hentikan TLS langsung di Nginx. Jangan mempercayai header proxy dari klien. CDN dan reverse proxy eksternal belum diuji.
3. Buat pagar akses terpisah untuk seluruh halaman dan aset. Gunakan `htpasswd -cB /etc/wanara/evaluator.htpasswd nama_evaluator` hanya ketika berkas belum ada. Untuk pengguna berikutnya gunakan `htpasswd -B /etc/wanara/evaluator.htpasswd nama_lain`. Pakai prompt interaktif, identitas unik, mode 0640 dan grup Nginx. Pagar ini berbeda dari autentikasi aplikasi. Profil tamu aplikasi tetap dapat mencoba Pantauan dan Lapor sesudah melewati pagar. Beri evaluator kredensial secara privat dan cabut setelah evaluasi.
4. Validasi konfigurasi sebelum reload dalam jendela perubahan yang disetujui. Contoh berikut untuk layanan Ubuntu 8.5 dengan symlink current yang sudah ditetapkan. Sesuaikan nama unit bila berbeda.

```bash
sudo php-fpm8.5 -t
sudo nginx -t
sudo systemctl reload php8.5-fpm
sudo systemctl reload nginx
curl -sS -o /dev/null -w '%{http_code}\n' https://beta.example.test/
curl --user nama_evaluator -sS -o /dev/null -w '%{http_code}\n' https://beta.example.test/up
```

Harapkan 401 lalu 200. Gunakan prompt sandi curl. Jangan gunakan -k pada hosting. Periksa bahwa .env, storage, vendor dan index.php langsung tidak dapat dibuka. Pastikan respons sensitif tidak di-cache bersama. Jangan mengaktifkan config:cache atau optimize. Profil menolak cache konfigurasi yang dapat membekukan kunci dan path state. Cache paket dan kompilasi tampilan berada di state. Selesaikan langkah 4 sebelum membuka undangan kelompok.

## 4. Uji dan evaluasi

Dalam salinan uji Linux yang terpisah dari host bersama, pasang dependensi di atas, bash, openssl, Chromium lokal, Nginx dan PHP-FPM di PATH. Gunakan pengguna non-root dan direktori tanpa spasi. Jalankan dari direktori aplikasi.

```bash
export CHROMIUM_PATH=/usr/bin/chromium
WANARA_TEST_TLS=1 node tests/demo.mjs
```

Uji ini membuat ruang acak di home pengguna uji, endpoint HTTPS 127.0.0.1 pada port dinamis, sertifikat sementara, pengguna sintetis dan bukti privat. Proses server berhenti setelah tes. TLS lokal memperbolehkan sertifikat uji. Jangan gunakan flag pengabaian sertifikat pada koneksi ke hosting. Mesin verifikasi Phase 7.3 menjalankan PHP-FPM dan Nginx di WSL Ubuntu dengan Chromium Windows melalui peluncur uji lokal. Jalur satu mesin Linux dengan Chromium Linux belum dicoba. Jangan arahkan skrip ke host bersama.

Periksa ulang secara manual di host yang disetujui dengan tiga profil browser. Coba pencarian Argosari di katalog, buka peta latihan, periksa status riwayat tidak tersedia, kirim laporan latihan dengan foto buatan, ajukan akses petugas, setujui di akun admin, masuk kembali, tutup tiket sebagai bukan api dan periksa status. Simpan draf, muat ulang, konfirmasi simulasi sekali dan periksa riwayat. Siarkan sekarang harus terkunci. Jalankan kembali `php staging/periksa.php` dari shell terisolasi. Jangan menyimpulkan kondisi kawasan dari keluaran simulasi. Setelah evaluasi cabut akses, hentikan layanan dan ikuti retensi data yang disepakati.

## 5. Pembaruan dan rollback

- Sebelum mengganti versi, hentikan akses evaluator di Nginx dan hentikan penulisan oleh pool khusus. Catat target symlink lama dan hash rilis. Simpan snapshot konsisten dari seluruh state termasuk kunci, database beserta journal/WAL, foto dan draf. Lindungi snapshot di luar webroot. Jangan menyalin database yang sedang menerima penulisan.
- Di shell wanara yang sudah disiapkan, contoh snapshot saat layanan berhenti adalah `cp -a -- "$WANARA_STATE" /srv/wanara/private/snapshot-rc01`. Gunakan tujuan unik yang belum ada. Uji pemulihan pada salinan terpisah. Untuk rilis baru, tinjau `php artisan migrate:status` dan `php artisan migrate --pretend` terlebih dahulu. Jalankan `php artisan migrate --force` hanya bila ada migrasi yang disetujui, sudah diuji pada snapshot, dan database benar-benar milik staging. Jangan menjalankan siapkan ulang.
- Gunakan symlink baru ke rilis yang disetujui, kemudian ganti current secara atomik di filesystem yang sama. Jalankan `php artisan package:discover`, `php artisan view:clear`, dan `php staging/periksa.php` di versi target dengan pengguna wanara. Muat ulang FPM agar OPcache konsisten. Uji 401, 200, foto privat dan draf sebelum membuka akses.
- Bila pemeriksaan gagal, tahan akses. Kembalikan symlink ke rilis sebelumnya. Jika skema berubah, pertahankan state gagal untuk investigasi privat dan pulihkan snapshot lengkap pada direktori baru dengan izin yang sama. Sesuaikan WANARA_STATE pada CLI dan pool. Dapatkan persetujuan sebelum kehilangan transaksi setelah snapshot. Jangan memakai migrate:fresh atau rollback buta. Ulangi pemeriksaan paket, tampilan, state dan HTTPS. Untuk rilis pertama tanpa pendahulu, hentikan akses dan pertahankan snapshot.
