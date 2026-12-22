# Uji privat sekali jalan

**Nonaktif secara bawaan.** Jangan menyalakan proses ini pada host aplikasi. Editor siaran, notifikasi publik, webhook Telegram dan API langganan tetap tertutup. Hanya laporan latihan yang berhasil disimpan dapat memindahkan tanda kosong. Tidak ada teks laporan, desa, tiket, foto, koordinat atau tautan yang masuk ke relay.

## Persiapan operator

1. Peroleh persetujuan pemilik untuk kanal, perangkat atau akun uji tertentu, penerima, waktu, retensi dan kebijakan jaringan. Tanpa persetujuan cukup jalankan uji tiruan. Gunakan akun OS terpisah tanpa akses ke aplikasi, basis data, APP_KEY, foto, sesi dan log. Pasang Node 22 atau lebih baru di lingkungan uji. Salin hanya direktori relay. Jalankan npm ci --ignore-scripts lalu node --test uji.mjs. Pengujian memakai transport tiruan.
2. Untuk pengujian perangkat yang telah disetujui, siapkan direktori kosong khusus di bawah WANARA_STATE/app/private/uji-notifikasi. Beri FPM akses hanya untuk mengganti nama tanda dalam direktori itu. Bind mount hanya direktori ini ke lingkungan relay sebagai /run/wanara-signal. Jangan melonggarkan izin induk state. Berikan hak minimum pada kedua proses. Jalankan satu operator dan satu sesi latihan terisolasi agar laporan lain tidak memicu uji.
3. Pertahankan larangan jaringan keluar FPM. Pada lingkungan relay, gunakan firewall atau gateway keluar khusus dengan penolakan bawaan. Izinkan HTTPS port 443 hanya untuk api.telegram.org atau fcm.googleapis.com sesuai satu kanal, dengan DNS tepercaya, validasi sertifikat dan tanpa pengalihan. Jangan mencatat URL Telegram atau endpoint Push karena mengandung rahasia. Tidak ada kredensial aplikasi di relay. Tanpa fasilitas isolasi ini jangan melanjutkan ke pengiriman.
4. Injeksi objek JSON privat melalui deskriptor 3 dari pengelola rahasia. Jangan menuliskan nilainya di repositori, argumen proses, chat atau log. Bidang persetujuan bernilai SATU_UJI_PRIVAT. Pilih satu kanal saja.
   - telegram memerlukan token bot uji tersendiri dan tujuan berupa string ID positif pengguna privat yang sudah memulai percakapan. Grup, nama kanal dan ID negatif ditolak. Verifikasi identitas penerima di luar aplikasi.
   - push memerlukan langganan dari satu Chrome uji FCM serta vapid berisi publicKey, privateKey dan subject kontak organisasi yang sah. Gunakan pasangan khusus pengujian. Jangan gunakan kunci produksi. Kunci privat tidak pernah diberikan ke browser.
5. Hanya setelah persetujuan, operator dapat menjalankan perintah berikut di lingkungan relay yang telah dibatasi. Berkas di /run/secrets harus berasal dari pengelola rahasia dan terbatas untuk operator.

```bash
node kirim.mjs --uji-privat /run/wanara-signal 3</run/secrets/wanara-uji
```

Kirim satu laporan latihan dalam 120 detik. Relay hanya menerima perubahan nama siap menjadi laporan, mengonsumsi satu tanda kosong dan mencoba satu POST dengan pesan tetap berawalan [SIMULASI]. Penerimaan penyedia belum membuktikan tampilan pada perangkat. Konfirmasi langsung dengan penerima. Jika gagal atau timeout jangan ulangi otomatis. Matikan relay dan periksa tanda yang tertinggal sebelum menjadwalkan uji lain. Jangan mengaktifkan layanan persisten.

## Langganan Chrome uji

Gunakan komputer penerima yang disetujui, profil Chrome kosong, origin loopback khusus dan direktori privat baru. Jalankan di Linux dengan kunci publik VAPID base64url dari deskriptor 3.

```bash
umask 077
node penerima.mjs /run/private/langganan.json 3</run/secrets/vapid-publik
```

Buka http://127.0.0.1:18743 di komputer itu. Pilih Izinkan uji. File baru hanya dibuat sekali. Pindahkan objek langganan ke bidang langganan pada konfigurasi relay melalui kanal rahasia. Setelah pengujian, cabut langganan dari halaman lokal, tutup server, cabut izin, lalu hapus konfigurasi sementara sesuai kebijakan pemilik. Perangkat penerima harus bisa mengakses penyedia push. Jangan memasang service worker ini pada WANARA.

Referensi teknis [Telegram Bot API](https://core.telegram.org/bots/api#sendmessage), [web-push](https://github.com/web-push-libs/web-push), [PushManager](https://developer.mozilla.org/en-US/docs/Web/API/PushManager/subscribe).
