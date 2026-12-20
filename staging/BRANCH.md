# Pengembangan dan rilis WANARA

## Sebelum menghubungkan Git

Pastikan pemilik telah meninjau asal kode, hak data dan seluruh riwayat. Hindari membuat cabang dari riwayat yang mengandung berkas terlarang. Menghapus berkas pada commit berikutnya masih menyisakan objek lama. Bila rahasia pernah aktif, cabut atau rotasi lebih dulu dan periksa akses kolaborator, fork, clone, log serta artefak. Ikuti [prosedur GitHub untuk data sensitif](https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/removing-sensitive-data-from-a-repository).

Repositori rilis publik memiliki riwayat sendiri. Pindahkan hanya perubahan yang sudah ditinjau dari pengembangan privat tanpa menggabungkan riwayatnya. Jangan gunakan force push. Jangan menyalin .git, vendor, cache, direktori state atau Audit. Masukkan hanya berkas yang tercantum dalam manifest yang telah diperiksa. Folder pengembangan dengan data penelitian tetap terpisah.

## Alur sesudah basis bersih disetujui

| Cabang | Tujuan | Syarat |
|---|---|---|
| main | Versi stabil yang sudah disetujui | Perubahan lewat PR, proteksi branch, review dan pemeriksaan wajib. Rilis dipilih dari SHA tetap. |
| develop | Integrasi menuju beta berikutnya | PR fitur, verifikasi hak akses, build, uji CLI dan HTTPS lokal. |
| codex/fitur-… | Satu perubahan terbatas | Berangkat dari develop, uji, ajukan PR kembali ke develop. |
| codex/perbaikan-… | Perbaikan darurat | Berangkat dari main, tinjau PR ke main lalu sinkronkan develop. |

Contoh untuk clone bersih yang sudah memiliki main dan develop serta tidak memiliki perubahan lokal. Buat develop dari main hanya sekali sesudah persetujuan pengelola.

```bash
git status --short --branch
git fetch origin
git switch develop
git pull --ff-only origin develop
git switch -c codex/fitur-pencarian
git diff --check
```

Daftar izin .gitignore sengaja ketat. Tinjau berkas baru, tambahkan jalur spesifik yang disetujui dan pindai ulang sebelum staging. Hindari git add . dan git add -f. Periksa diff, dependensi, lisensi dan kontrak data serta simpan manifest baru di luar Git. Promosikan develop melalui PR menuju main setelah tim menerima hasil staging. Tetapkan tag versi seperti v1.0.0-beta.1 hanya setelah keputusan pemilik. Jangan mengaitkan push dengan deployment otomatis. Gunakan SHA versi yang sama pada demonstrasi dan paket yang ditinjau.
