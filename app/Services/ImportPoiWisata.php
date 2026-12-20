<?php

namespace App\Services;

use App\Models\PoiWisata;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use stdClass;

final class ImportPoiWisata
{
    private const TEKS = ['kode' => 64, 'nama' => 255, 'deskripsi' => 5000, 'sumber' => 255, 'id_sumber' => 191];

    public function jalankan(string $isi, bool $simulasi): array
    {
        $geo = json_decode($isi, false, 64, JSON_THROW_ON_ERROR);
        if (($geo->type ?? null) !== 'FeatureCollection' || ! is_array($geo->features ?? null) || ! $geo->features) {
            throw new InvalidArgumentException('Diperlukan FeatureCollection berisi fitur Point.');
        }
        $this->cekCrs($geo);
        $baris = $masalah = $indeks = [];
        foreach ($geo->features as $i => $fitur) {
            $n = $i + 1;
            try {
                $baris[$n] = $this->validasi($fitur);
                foreach (['kode', 'id_sumber'] as $kolom) {
                    $kunci = strtolower($baris[$n][$kolom]);
                    if (isset($indeks[$kolom][$kunci])) {
                        $awal = $indeks[$kolom][$kunci];
                        $masalah[$awal][] = "$kolom duplikat dengan fitur $n";
                        $masalah[$n][] = "$kolom duplikat dengan fitur $awal";
                    } else {
                        $indeks[$kolom][$kunci] = $n;
                    }
                }
            } catch (InvalidArgumentException $e) {
                $masalah[$n][] = $e->getMessage();
            }
        }

        return DB::transaction(function () use ($baris, $masalah, $geo, $isi, $simulasi) {
            $query = PoiWisata::orderBy('id');
            $lama = ($simulasi ? $query : $query->lockForUpdate())->get();
            $kode = $lama->keyBy(fn ($p) => strtolower($p->kode));
            $id = $lama->keyBy(fn ($p) => strtolower($p->id_sumber));
            $baru = [];
            $tetap = 0;
            foreach ($baris as $n => $data) {
                if (isset($masalah[$n])) {
                    continue;
                }
                $p = $kode->get(strtolower($data['kode']));
                $s = $id->get(strtolower($data['id_sumber']));
                if (! $p && ! $s) {
                    // Aturan penambahan hanya berlaku setelah kedua identitas dipastikan baru.
                    if ($data['status_verifikasi'] !== 'belum_diverifikasi') {
                        $masalah[$n][] = 'POI baru wajib berstatus belum_diverifikasi. Keputusan hanya boleh dibuat admin.';
                    }
                    if ($data['aktif']) {
                        $masalah[$n][] = 'POI baru wajib nonaktif (aktif=false atau 0). Aktivasi hanya melalui admin.';
                    }
                    if (! isset($masalah[$n])) {
                        $baru[] = $data;
                    }
                } elseif (! $p || ! $s || ! $p->is($s)) {
                    $masalah[$n][] = 'kode atau id_sumber sudah terikat ke POI lain';
                } else {
                    // Jangan memindahkan titik yang sudah ditinjau atau mereset keputusan admin.
                    $atribut = [...array_keys(self::TEKS), 'latitude', 'longitude'];
                    foreach ($atribut as $kolom) {
                        if ($data[$kolom] !== $p->$kolom) {
                            $masalah[$n][] = "perubahan $kolom memerlukan pemeriksaan manual";
                        }
                    }
                    if (! isset($masalah[$n])) {
                        $tetap++;
                    }
                }
            }
            $jumlah = count($geo->features);
            $ditambahkan = 0;
            if (! $masalah && ! $simulasi) {
                $asal = ['sha256_sumber' => hash('sha256', $isi), 'diimpor_pada' => now()];
                foreach ($baru as $data) {
                    // Nilai publikasi ditentukan layanan setelah validasi, bukan disalin dari berkas.
                    PoiWisata::create(['status_verifikasi' => 'belum_diverifikasi', 'aktif' => false] + $data + $asal);
                    $ditambahkan++;
                }
            }

            return ['valid' => $jumlah - count($masalah), 'masalah' => $masalah, 'baru' => count($baru),
                'ditambahkan' => $ditambahkan, 'tetap' => $tetap];
        }, 3);
    }

    private function cekCrs(stdClass $objek): void
    {
        // Tanpa anggota crs, GeoJSON RFC 7946 memakai WGS84 dalam urutan bujur, lintang.
        if (! property_exists($objek, 'crs')) {
            return;
        }
        $nama = $objek->crs->properties->name ?? null;
        if (($objek->crs->type ?? '') !== 'name' || ! is_string($nama)
            || ! in_array(strtoupper(trim($nama)), [
                'CRS84', 'OGC:CRS84', 'WGS84', 'WGS 84', 'EPSG:4326',
                'URN:OGC:DEF:CRS:OGC:1.3:CRS84', 'URN:OGC:DEF:CRS:OGC::CRS84',
                'URN:OGC:DEF:CRS:EPSG::4326', 'HTTP://WWW.OPENGIS.NET/DEF/CRS/OGC/1.3/CRS84',
            ], true)) {
            throw new InvalidArgumentException('CRS harus CRS84 atau WGS84.');
        }
    }

    private function validasi(mixed $fitur): array
    {
        $g = $fitur->geometry ?? null;
        $p = $fitur->properties ?? null;
        if (($fitur->type ?? '') !== 'Feature' || ! ($p instanceof stdClass)
            || ($g->type ?? '') !== 'Point' || ! is_array($g->coordinates ?? null) || count($g->coordinates) !== 2) {
            throw new InvalidArgumentException('Fitur harus memiliki properties dan Point [longitude, latitude].');
        }
        $this->cekCrs($fitur);
        $this->cekCrs($g);
        $data = [];
        foreach (self::TEKS as $kolom => $batas) {
            $nilai = $p->$kolom ?? null;
            if (! is_string($nilai) || trim($nilai) === '' || trim($nilai) !== $nilai
                || mb_strlen($nilai) > $batas || str_contains($nilai, "\0")) {
                throw new InvalidArgumentException("Atribut $kolom kosong atau tidak valid.");
            }
            if (in_array($kolom, ['kode', 'id_sumber'], true) && ! preg_match('~^[A-Za-z0-9][A-Za-z0-9._:/-]*$~D', $nilai)) {
                throw new InvalidArgumentException("Format $kolom tidak valid.");
            }
            $data[$kolom] = $nilai;
        }
        foreach (['longitude' => [0, 180], 'latitude' => [1, 90]] as $kolom => [$i, $batas]) {
            $a = $p->$kolom ?? null;
            $b = $g->coordinates[$i];
            foreach ([$a, $b] as $angka) {
                if ((! is_int($angka) && ! is_float($angka)) || ! is_finite($angka)
                    || abs($angka) > $batas || round($angka, 8) !== (float) $angka) {
                    throw new InvalidArgumentException("$kolom tidak valid atau melebihi delapan desimal.");
                }
            }
            if ((float) $a !== (float) $b) {
                throw new InvalidArgumentException("$kolom tidak sesuai dengan geometri.");
            }
            $data[$kolom] = (float) $a;
        }
        if (! in_array($p->status_verifikasi ?? null, PoiWisata::STATUS, true)
            || ! in_array($p->aktif ?? null, [true, false, 0, 1], true)) {
            throw new InvalidArgumentException('status_verifikasi atau aktif tidak valid.');
        }
        if ($p->status_verifikasi === 'ditolak' && $p->aktif) {
            throw new InvalidArgumentException('Status ditolak tidak boleh aktif. POI baru wajib berstatus belum_diverifikasi dan nonaktif.');
        }

        return $data + ['status_verifikasi' => $p->status_verifikasi, 'aktif' => (bool) $p->aktif];
    }
}
