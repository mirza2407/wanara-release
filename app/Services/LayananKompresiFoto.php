<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;
use UnexpectedValueException;

class LayananKompresiFoto
{
    public function kompresDanSimpan(UploadedFile $file, string $folder, int $maxDimensi = 1200, int $kualitas = 82, string $disk = 'public', string $kolom = 'foto_1'): string
    {
        try {
            $jpeg = $this->bersihkan($file, $maxDimensi, $kualitas);
        } catch (Throwable) {
            throw ValidationException::withMessages([$kolom => 'Foto belum bisa diproses. Ganti foto atau lanjutkan tanpa foto.']);
        }

        $path = $folder.'/'.Str::random(32).'.jpg';
        $gagalSimpan = 'Foto belum bisa disimpan. Coba lagi atau lanjutkan tanpa foto.';
        try {
            $tujuan = Storage::disk($disk);
        } catch (Throwable) {
            throw ValidationException::withMessages([$kolom => $gagalSimpan]);
        }
        // Hanya hapus hasil baru milik transaksi ini, termasuk bila penulisan terputus.
        $bersihkan = static function () use ($tujuan, $path) {
            try {
                if ($tujuan->delete($path)) {
                    return;
                }
            } catch (Throwable) {
                // Jangan mencatat jalur atau identitas pelapor.
            }
            Log::warning('Pembersihan foto baru saat pembatalan gagal.');
        };
        if (DB::transactionLevel() > 0) {
            DB::afterRollBack($bersihkan);
        }

        try {
            if (! $tujuan->put($path, $jpeg) || $tujuan->get($path) !== $jpeg) {
                throw new UnexpectedValueException;
            }
        } catch (Throwable) {
            if (DB::transactionLevel() === 0) {
                $bersihkan();
            }
            throw ValidationException::withMessages([$kolom => $gagalSimpan]);
        }

        return $path;
    }

    protected function dekode(string $bytes): GdImage
    {
        return @imagecreatefromstring($bytes);
    }

    private function bersihkan(UploadedFile $file, int $maxDimensi, int $kualitas): string
    {
        $bytes = $file->get();
        $info = @getimagesizefromstring($bytes);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $info[0] * $info[1] > 32000000) {
            throw new UnexpectedValueException;
        }
        // Beberapa dekoder masih menampilkan sebagian piksel dari berkas terpotong.
        $lengkap = match ($info[2]) {
            IMAGETYPE_JPEG => str_ends_with($bytes, "\xff\xd9"),
            IMAGETYPE_PNG => str_ends_with($bytes, "\0\0\0\0IEND\xae\x42\x60\x82"),
            IMAGETYPE_WEBP => unpack('V', $bytes, 4)[1] + 8 === strlen($bytes),
        };
        if (! $lengkap) {
            throw new UnexpectedValueException;
        }
        $orientasi = OrientasiFoto::baca($bytes, $info[2]);
        $gambar = $this->dekode($bytes);
        $w = imagesx($gambar);
        $h = imagesy($gambar);
        $skala = min(1, $maxDimensi / max($w, $h));
        $lebar = max(1, (int) round($w * $skala));
        $tinggi = max(1, (int) round($h * $skala));
        $hasil = imagecreatetruecolor($lebar, $tinggi);
        imagefill($hasil, 0, 0, 0xFFFFFF);
        if (! imagecopyresampled($hasil, $gambar, 0, 0, 0, 0, $lebar, $tinggi, $w, $h)) {
            throw new UnexpectedValueException;
        }
        unset($gambar);
        if (in_array($orientasi, [2, 4, 5, 7], true) && ! imageflip($hasil, IMG_FLIP_HORIZONTAL)) {
            throw new UnexpectedValueException;
        }
        $sudut = match ($orientasi) {
            3, 4 => 180,
            5, 8 => 90,
            6, 7 => -90,
            default => 0,
        };
        if ($sudut) {
            $hasil = imagerotate($hasil, $sudut, 0xFFFFFF);
        }

        ob_start();
        try {
            $ok = imagejpeg($hasil, null, $kualitas);
            $jpeg = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if (! $ok || ! str_ends_with($jpeg, "\xff\xd9") || ! @imagecreatefromstring($jpeg)) {
            throw new UnexpectedValueException;
        }

        return $jpeg;
    }
}
