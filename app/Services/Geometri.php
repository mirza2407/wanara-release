<?php

namespace App\Services;

use InvalidArgumentException;

/** GeoJSON lokal [bujur, lintang]. Satuan ambang batas sekitar 1 cm. */
final class Geometri
{
    private const EPS_M = 0.01;

    public static function poligon(array $g): array
    {
        if (! is_array($g['coordinates'] ?? null)) {
            return [];
        }

        return match ($g['type'] ?? null) {
            'Polygon' => [$g['coordinates'] ?? []],
            'MultiPolygon' => $g['coordinates'] ?? [],
            default => [],
        };
    }

    public static function validasi(array $g): void
    {
        $polys = self::poligon($g);
        if (! $polys || ! array_is_list($polys)) {
            throw new InvalidArgumentException('Butuh Polygon/MultiPolygon.');
        }
        $jumlah = 0;
        foreach ($polys as $i => $poly) {
            if (! is_array($poly) || ! array_is_list($poly) || ! $poly) {
                throw new InvalidArgumentException('Poligon kosong.');
            }
            foreach ($poly as $r => $ring) {
                if (! is_array($ring) || ! array_is_list($ring) || count($ring) < 4 || $ring[0] != $ring[array_key_last($ring)]) {
                    throw new InvalidArgumentException('Ring terbuka atau terlalu pendek.');
                }
                $jumlah += count($ring);
                if ($jumlah > 100000) {
                    throw new InvalidArgumentException('Terlalu banyak titik.');
                }
                $luas = 0;
                foreach ($ring as $j => $p) {
                    if (! is_array($p) || ! array_is_list($p) || ! in_array(count($p), [2, 3], true)) {
                        throw new InvalidArgumentException('Posisi tidak valid.');
                    }
                    foreach ($p as $angka) {
                        if (! (is_int($angka) || is_float($angka)) || ! is_finite($angka)) {
                            throw new InvalidArgumentException('Koordinat harus numerik.');
                        }
                    }
                    if (abs($p[0]) > 180 || abs($p[1]) > 90) {
                        throw new InvalidArgumentException('Di luar rentang WGS84.');
                    }
                    if (! $j) {
                        continue;
                    }
                    $a = $ring[$j - 1];
                    if (($a[0] == $p[0] && $a[1] == $p[1]) || abs($a[0] - $p[0]) > 180) {
                        throw new InvalidArgumentException('Segmen nol atau melintasi antimeridian.');
                    }
                    $luas += self::arah($ring[0], $a, $p);
                }
                if (abs($luas) < 1e-16) {
                    throw new InvalidArgumentException('Luas ring nol.');
                }
                if ($r && ! self::diRing($ring[0], $poly[0])) {
                    throw new InvalidArgumentException('Lubang di luar poligon.');
                }
                for ($k = 1; $k < $r; $k++) {
                    if (self::diRing($ring[0], $poly[$k]) || self::diRing($poly[$k][0], $ring)) {
                        throw new InvalidArgumentException('Lubang bertumpuk.');
                    }
                }
            }
            self::cekSegmen($poly);
            for ($k = 0; $k < $i; $k++) {
                if (self::irisanPoligon($polys[$k], $poly)) {
                    throw new InvalidArgumentException('Bagian MultiPolygon tumpang tindih.');
                }
            }
        }
    }

    private static function arah(array $a, array $b, array $p): float
    {
        return ($b[0] - $a[0]) * ($p[1] - $a[1]) - ($b[1] - $a[1]) * ($p[0] - $a[0]);
    }

    /** Periksa segmen dengan rentang bujur yang beririsan, termasuk antar-ring. */
    private static function cekSegmen(array $poly): void
    {
        $s = [];
        foreach ($poly as $r => $ring) {
            for ($j = 1; $j < count($ring); $j++) {
                $a = $ring[$j - 1];
                $b = $ring[$j];
                $s[] = [min($a[0], $b[0]), max($a[0], $b[0]), $a, $b, $r, $j];
            }
        }
        sort($s);
        foreach ($s as $i => [, $x,$a,$b,$r,$j]) {
            for ($k = $i + 1; isset($s[$k]) && $s[$k][0] <= $x; $k++) {
                [,, $c,$d,$rr,$jj] = $s[$k];
                if ($r === $rr && in_array(abs($jj - $j), [1, count($poly[$r]) - 2], true)) {
                    continue;
                }
                if (max($a[1], $b[1]) < min($c[1], $d[1]) || min($a[1], $b[1]) > max($c[1], $d[1])) {
                    continue;
                }
                if (self::arah($a, $b, $c) * self::arah($a, $b, $d) <= 0 && self::arah($c, $d, $a) * self::arah($c, $d, $b) <= 0) {
                    throw new InvalidArgumentException('Ring berpotongan atau bersentuhan.');
                }
            }
        }
    }

    private static function diRing(array $pt, array $ring): bool
    {
        [$x,$y] = $pt;
        $dalam = false;
        for ($i = 1; $i < count($ring); $i++) {
            [$x1,$y1] = $ring[$i - 1];
            [$x2,$y2] = $ring[$i];
            if (($y1 > $y) !== ($y2 > $y) && $x < ($x2 - $x1) * ($y - $y1) / ($y2 - $y1) + $x1) {
                $dalam = ! $dalam;
            }
        }

        return $dalam;
    }

    /** Jarak ke segmen terdekat dalam proyeksi lokal untuk radius GPS di sekitar Bromo. */
    public static function posisi(array $pt, array $g): array
    {
        [$x,$y] = $pt;
        $skala = 111195 * cos(deg2rad($y));
        $jarak = INF;
        $masuk = false;
        foreach (self::poligon($g) as $poly) {
            $di = false;
            foreach ($poly as $i => $ring) {
                if (self::diRing($pt, $ring)) {
                    $di = $i === 0;
                }
                for ($j = 1; $j < count($ring); $j++) {
                    [$x1,$y1] = $ring[$j - 1];
                    [$x2,$y2] = $ring[$j];
                    $a = ($x1 - $x) * $skala;
                    $b = ($y1 - $y) * 111195;
                    $u = ($x2 - $x1) * $skala;
                    $v = ($y2 - $y1) * 111195;
                    $t = max(0, min(1, -($a * $u + $b * $v) / max(1e-20, $u * $u + $v * $v)));
                    $jarak = min($jarak, ($a + $t * $u) ** 2 + ($b + $t * $v) ** 2);
                }
            }
            $masuk = $masuk || $di;
        }
        $meter = sqrt($jarak);

        return ['posisi' => $meter <= self::EPS_M ? 'batas' : ($masuk ? 'dalam' : 'luar'), 'jarak' => $meter];
    }

    public static function kotak(array $g): array
    {
        $x = [];
        $y = [];
        foreach (self::poligon($g) as $p) {
            foreach ($p[0] as $pt) {
                $x[] = $pt[0];
                $y[] = $pt[1];
            }
        }

        return [min($x), min($y), max($x), max($y)];
    }

    public static function beririsan(array $a, array $b): bool
    {
        foreach (self::poligon($a) as $p) {
            foreach (self::poligon($b) as $q) {
                if (self::irisanPoligon($p, $q)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Irisan luas positif. Sentuhan tepi saja tidak membentuk relasi desa. */
    private static function irisanPoligon(array $p, array $q): bool
    {
        $kotak = fn ($poly) => self::kotak(['type' => 'Polygon', 'coordinates' => $poly]);
        [$x1,$y1,$x2,$y2] = $kotak($p);
        [$a,$b,$c,$d] = $kotak($q);
        if (max($x1, $a) >= min($x2, $c) || max($y1, $b) >= min($y2, $d)) {
            return false;
        }
        // Uji selang linear antara dua ketinggian simpul untuk setiap pita.
        $ys = [max($y1, $b), min($y2, $d)];
        foreach ([$p, $q] as $poly) {
            foreach ($poly as $ring) {
                foreach ($ring as [,$y]) {
                    if ($y > max($y1, $b) && $y < min($y2, $d)) {
                        $ys[] = $y;
                    }
                }
            }
        }
        sort($ys);
        for ($i = 1; $i < count($ys); $i++) {
            if ($ys[$i] === $ys[$i - 1]) {
                continue;
            }
            $mid = ($ys[$i - 1] + $ys[$i]) / 2;
            $left = self::potong($p, $mid);
            $right = self::potong($q, $mid);
            foreach ($left as [$l,$r]) {
                foreach ($right as [$u,$v]) {
                    // Dalam pita tanpa simpul, selisih tepi linier. Irisan
                    // memerlukan kedua selisih positif pada y yang sama.
                    $lo = $ys[$i - 1];
                    $hi = $ys[$i];
                    foreach ([[$r, $u], [$v, $l]] as [[$x,$m],[$z,$n]]) {
                        if ($m == $n) {
                            if ($x - $z <= 1e-12) {
                                continue 2;
                            }

continue;
                        }
                        $cut = $mid + ($z - $x + 1e-12) / ($m - $n);
                        if ($m > $n) {
                            $lo = max($lo, $cut);
                        } else {
                            $hi = min($hi, $cut);
                        }
                    }
                    if ($hi - $lo > 1e-12) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    private static function potong(array $poly, float $y): array
    {
        $x = [];
        foreach ($poly as $ring) {
            for ($i = 1; $i < count($ring); $i++) {
                [$a,$b] = $ring[$i - 1];
                [$c,$d] = $ring[$i];
                if (($b > $y) === ($d > $y)) {
                    continue;
                }
                $m = ($c - $a) / ($d - $b);
                $x[] = [$a + ($y - $b) * $m, $m];
            }
        }
        sort($x);

        return array_chunk($x,2);
    }
}
