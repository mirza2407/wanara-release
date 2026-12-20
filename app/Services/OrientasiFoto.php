<?php

namespace App\Services;

use UnexpectedValueException;

/** Baca hanya tag orientasi IFD0. GD tidak menerapkan EXIF saat mendekode piksel. */
final class OrientasiFoto
{
    public static function baca(string $bytes, int $tipe): int
    {
        $tiff = self::exif($bytes, $tipe);
        if ($tiff === null) {
            return 1;
        }
        if (str_starts_with($tiff, "Exif\0\0")) {
            $tiff = substr($tiff, 6);
        }

        [$short, $long] = match (substr($tiff, 0, 4)) {
            "II\x2a\0" => ['v', 'V'],
            "MM\0\x2a" => ['n', 'N'],
            default => throw new UnexpectedValueException,
        };
        $ifd = self::angka($tiff, 4, $long);
        $jumlah = self::angka($tiff, $ifd, $short);
        if ($ifd < 8 || $ifd + 2 + 12 * $jumlah > strlen($tiff)) {
            throw new UnexpectedValueException;
        }
        for ($i = 0; $i < $jumlah; $i++) {
            $tag = $ifd + 2 + $i * 12;
            if (self::angka($tiff, $tag, $short) !== 0x0112) {
                continue;
            }
            $nilai = self::angka($tiff, $tag + 8, $short);
            if (self::angka($tiff, $tag + 2, $short) !== 3 || self::angka($tiff, $tag + 4, $long) !== 1 || $nilai < 1 || $nilai > 8) {
                throw new UnexpectedValueException;
            }

            return $nilai;
        }

        return 1;
    }

    private static function angka(string $bytes, int $pos, string $format): int
    {
        if ($pos + (in_array($format, ['v', 'n'], true) ? 2 : 4) > strlen($bytes)) {
            throw new UnexpectedValueException;
        }

        return unpack($format, $bytes, $pos)[1];
    }

    private static function exif(string $bytes, int $tipe): ?string
    {
        $size = strlen($bytes);
        if ($tipe === IMAGETYPE_JPEG) {
            // APP1 dapat pula berisi XMP. Berhenti sebelum data piksel (SOS).
            $pos = 2;
            while ($pos < $size && $bytes[$pos] === "\xff") {
                $pos += strspn($bytes, "\xff", $pos);
                $marker = $bytes[$pos++] ?? '';
                if ($marker === "\xda" || $marker === "\xd9") {
                    break;
                }
                $len = self::angka($bytes, $pos, 'n');
                if ($len < 2 || $pos + $len > $size) {
                    throw new UnexpectedValueException;
                }
                if ($marker === "\xe1" && substr($bytes, $pos + 2, 6) === "Exif\0\0") {
                    return substr($bytes, $pos + 2, $len - 2);
                }
                $pos += $len;
            }

            return null;
        }

        $png = $tipe === IMAGETYPE_PNG;
        $pos = $png ? 8 : 12;
        while ($pos + 8 <= $size) {
            $len = self::angka($bytes, $pos + ($png ? 0 : 4), $png ? 'N' : 'V');
            $chunk = substr($bytes, $pos + ($png ? 4 : 0), 4);
            $next = $pos + 8 + $len + ($png ? 4 : $len % 2);
            if ($next > $size) {
                throw new UnexpectedValueException;
            }
            if ($chunk === ($png ? 'eXIf' : 'EXIF')) {
                return substr($bytes, $pos + 8, $len);
            }
            $pos = $next;
        }

        return null;
    }
}
