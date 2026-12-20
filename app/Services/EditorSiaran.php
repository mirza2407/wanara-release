<?php

namespace App\Services;

use App\Models\LogSiaran;
use App\Models\Pengguna;
use App\Models\Zona;
use App\Services\Risiko\Simulasi\StatusKanal;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Ruang kerja privat. Tidak memiliki dependensi pada transport pengiriman. */
final class EditorSiaran
{
    public const TEMPLAT = [
        'waspada' => ['Waspada', 'Jangan membakar sampah, menyalakan api atau menggunakan suar.'],
        'siaga_1' => ['Siaga 1', 'Ikuti arahan petugas dan periksa jalur keluar.'],
        'titik_api' => ['Titik api terverifikasi', 'Jauhi area terdampak dan ikuti arahan petugas.'],
        'pencabutan' => ['Pencabutan Siaga 1', 'Tetap jaga kebersihan lahan dan hindari api terbuka.'],
    ];

    public const KANAL = [
        'telegram_publik' => 'Telegram publik',
        'grup_petugas' => 'Grup petugas',
        'web_push' => 'Notifikasi web',
    ];

    public static function label(?StatusKanal $status): string
    {
        return match ($status) {
            StatusKanal::Simulation => 'Simulasi',
            StatusKanal::Withheld => 'Tertahan',
            StatusKanal::Queued => 'Antre',
            StatusKanal::ProviderAccepted => 'Diterima penyedia',
            StatusKanal::Delivered => 'Berhasil',
            StatusKanal::Failed => 'Gagal',
            null => 'Status belum diketahui',
        };
    }

    private function jalur(Pengguna $admin): string
    {
        return 'siaran/draf-'.$admin->getKey().'.enc';
    }

    public function draf(Pengguna $admin): ?array
    {
        abort_unless($admin->isAdmin(), 403);
        $disk = Storage::disk('local');
        $path = $this->jalur($admin);
        if (! $disk->exists($path)) {
            return null;
        }

        $draf = json_decode(Crypt::decryptString($disk->get($path)), true, flags: JSON_THROW_ON_ERROR);
        abort_unless($draf['admin'] === $admin->getKey(), 403);

        return $draf;
    }

    public function simpan(Pengguna $admin, array $pesan, ?string $versi): void
    {
        abort_unless($admin->fresh()?->isAdmin() && ! session('mode_demo'), 403);
        $lock = Cache::lock('siaran:draf:'.$admin->getKey(), 15);
        abort_unless($lock->get(), 409, 'Draf sedang disimpan.');

        try {
            $lama = $this->draf($admin);
            if (($lama['pesan'] ?? null) === $pesan) {
                return;
            }
            abort_if(($lama['versi'] ?? null) !== $versi, 409, 'Draf sudah berubah. Buka ulang editor.');
            $data = [
                'admin' => $admin->getKey(),
                'versi' => (string) Str::uuid(),
                'waktu' => now()->toAtomString(),
                'pesan' => $pesan,
            ];
            $path = Storage::disk('local')->path($this->jalur($admin));
            File::ensureDirectoryExists(dirname($path), 0700);
            File::replace($path, Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR)), 0600);
        } finally {
            $lock->release();
        }
    }

    public function simulasikan(Pengguna $admin, array $pesan, string $id): bool
    {
        abort_unless($admin->isAdmin() && ! session('mode_demo'), 403);
        $kunci = 'siaran:simulasi:'.$admin->getKey().':'.$id;

        // Jangan mengaku berhasil bila permintaan pertama belum selesai.
        $lock = Cache::lock('siaran:proses:'.$admin->getKey(), 30);
        abort_unless($lock->get(), 409, 'Simulasi sedang diproses. Periksa riwayat.');

        try {
            $sidik = hash('sha256', json_encode($pesan, JSON_THROW_ON_ERROR));
            $sebelumnya = Cache::get($kunci);
            if ($sebelumnya !== null) {
                abort_unless($sebelumnya === $sidik, 409, 'Pesan telah berubah. Buka ulang editor.');

                return false;
            }

            $baru = DB::transaction(function () use ($admin, $pesan) {
                $akun = Pengguna::lockForUpdate()->find($admin->getKey());
                abort_unless($akun?->isAdmin(), 403);
                if ($pesan['zona_id'] !== null) {
                    abort_unless(Zona::desa()->lockForUpdate()->find($pesan['zona_id']), 409);
                }

                // Dua tab dapat membawa ID berbeda untuk pesan yang identik.
                $data = $pesan + [
                    'disetujui_oleh' => $akun->getKey(),
                    'adalah_simulasi' => true,
                    'jumlah_penerima' => 0,
                ];
                if (LogSiaran::where($data)->where('dikirim_pada', '>=', now()->subMinute())->exists()) {
                    return false;
                }

                LogSiaran::create($data + ['dikirim_pada' => now()]);

                return true;
            });
            Cache::put($kunci, $sidik, 86400);

            return $baru;
        } finally {
            $lock->release();
        }
    }
}
