# WANARA RC04 · Demonstrasi kompetisi

Kandidat ini hanya untuk evaluator terautentikasi. Seluruh laporan, foto dan keputusan petugas harus rekaan. Laporan tidak memanggil bantuan. Jangan menyalin basis kompetisi ke data penelitian atau operasi.

## Alur tiga peran

1. Pengunjung mencari Argosari di Pantauan. Pilih **Buat laporan latihan**. Desa hanya menentukan tampilan awal. Ketuk peta atau gunakan panah dan Enter, konfirmasi titik, pilih temuan, tambahkan foto buatan jika perlu, tinjau lalu kirim sekali. Simpan tautan tiket secara privat. Bila respons terputus, periksa tanda terima tanpa mengirim ulang.
2. Admin membuka Ringkasan dan Laporan. Di Data wilayah, cari Ngadas dan bedakan kecamatan serta kabupatennya. Tautan membuka peta. Batas acuan dikunci. Gunakan Pengajuan petugas untuk menyetujui akun uji yang didaftarkan di sesi lain.
3. Petugas masuk kembali, cari tiket di antrean bersama, buka peta dan foto privat, pilih Menuju lokasi dan konfirmasi. Verifikasi Bukan api menutup laporan. Skenario api latihan dilanjutkan dengan Tandai ditangani dan Tandai selesai. Periksa perkembangan di tautan tiket pengunjung. Tidak ada penugasan eksklusif atau pengerahan regu.
4. Admin menyimpan draf, menyegarkan halaman, melakukan simulasi sekali dan memeriksa Riwayat siaran. Tujuan editor adalah wilayah sintetis. Pengiriman nyata dan siaga terkunci. [Relay uji privat](relay/README.md) hanya merespons laporan baru dalam jendela uji terpisah.

## Batas data dan privasi

- [Batas BPS April 2020 dan relief Copernicus](GEOGRAFI.md) merupakan acuan visual. Panel kondisi tetap menampilkan “Belum dapat dinilai”. Riwayat 6.2.1, POI sebenarnya, navigasi evakuasi, impor, prediksi dan pelatihan belum diaktifkan. Jangan menyimpulkan izin kunjungan dari peta.
- Pilihan desa dari fragmen URL hanya memusatkan tampilan. Titik dikirim melalui POST untuk pemeriksaan dan saat pengajuan. Koordinat, foto dan catatan tetap privat. Status publik bertautan rahasia menampilkan desa dan perkembangan. Hindari wajah atau identitas pribadi. Batasi masa simpan basis, log dan cadangan sesuai persetujuan tim.
- Katalog dibaca dari berkas lokal. Server menghitung posisi terhadap poligon. Kolom status_lokasi menyimpan awalan latihan: dan ID acuan atau batas, tumpang, luar. zona_id kosong. Tidak ada padanan DS-FEED. Tiket baru memakai sumber demo. Tiket lama berpenanda aktual berasal dari evaluasi RC03 dan tetap dianggap latihan. Enum internal api_nyata dalam latihan hanya memajukan alur tiket. Tidak ada label penelitian, perubahan reputasi atau penetapan siaga.
- GPS tetap ditahan oleh konfigurasi kosong dan Permissions-Policy. Rancangan khusus Pantauan memerlukan persetujuan pemilik atas tujuan, HTTPS, izin kebijakan hanya pada origin Pantauan dan persetujuan eksplisit perangkat. Satu pembacaan untuk memusatkan peta, tanpa penyimpanan, pelacakan atau pengisian laporan. Uji penolakan dan inspeksi jaringan sebelum aktivasi. Pilihan manual tetap tersedia.
- OAuth terkunci di profil, rute staging dan jaringan. Rancangan memerlukan klien web khusus, callback HTTPS tepat /auth/google/callback, persetujuan layar izin, rahasia dari pengelola rahasia, tinjauan cookie lintas situs dan state OAuth, serta jalur penyedia terbatas yang ditinjau tersendiri. Hanya ID Google yang sudah ditautkan secara sah, email terverifikasi cocok dan peran disetujui. Tidak ada penautan otomatis berdasarkan email. Jangan mengubah SameSite Strict atau membuka akses jaringan pada profil ini.

## Memasang setelah persetujuan pemilik

1. Verifikasi SHA kandidat dan induk RC03 437bc4a00bf0304bef0a74bad3609c98768720b3. Pastikan versi aktif sesuai catatan. Ekspor commit yang disetujui dengan git archive ke direktori kosong baru. Periksa hash manifest privat melalui saluran lain. Dari hasil ekstraksi jalankan sha256sum --strict -c "$MANIFEST" dan cocokkan daftar serta jumlah berkas sebelum instalasi.
2. Ikuti [panduan staging](staging/PANDUAN.md) bagian dependensi pada mesin build tepercaya. Gunakan composer.lock, npm ci dan npm run build. Jangan ikut memasang dependensi relay di host web. Pertahankan current/public, PHP-FPM, HTTPS, pagar evaluator, profil, APP_KEY, WANARA_STATE, izin penyimpanan privat, larangan jaringan dan cookie. Tidak ada perubahan skema. Hentikan jika migrate:status menunjukkan migrasi tertunda. Jangan jalankan penyiapan, seeder, migrasi atau pembuatan kunci.
3. Hentikan akses dan penulisan, matikan uji privat bila ada. Simpan lokasi rilis lama dan snapshot konsisten di luar webroot termasuk SQLite, journal/WAL, kunci, draf dan foto. Periksa pemulihan pada salinan. Di shell staging terisolasi jalankan php artisan package:discover, php artisan view:clear dan php staging/periksa.php. Alihkan current secara atomik dan muat ulang FPM. Ulangi pemeriksaan.
4. Harapkan 401 tanpa evaluator dan 200 setelah autentikasi. Periksa peta, 30 desa, formulir tanpa titik bawaan, riwayat tidak tersedia, akun, draf, foto privat dan siaran terkunci. Uji penulisan hanya pada salinan terisolasi. Uji utama memakai tests/demo.mjs dengan WANARA_TEST_TLS=1. Jalankan lagi dengan WANARA_UJI_PENANGANAN=1 untuk alur penanganan. Jangan arahkan peluncur tes ke state bersama.

## Rollback

Tahan akses dan penulisan, hentikan relay. Kembalikan current ke RC03 terverifikasi. Bersihkan tampilan dan muat ulang FPM. Ulangi pemeriksaan state dan HTTPS. Gunakan state yang sama. RC03 menyaring sumber demo sehingga tiket baru RC04 dan tautannya tidak terlihat sampai RC04 dipasang kembali. Jangan mengubah sumber tiket atau memetakan desa untuk memaksakan visibilitas. Simpan transaksi dan beri tahu evaluator sebelum membuka akses. Jika state bermasalah, isolasi salinan dan minta persetujuan pemulihan. Jangan menimpa state dengan snapshot lama.
