<?php

namespace App\Services;

use App\Models\Zona;
use App\Models\ZonaWisata;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException as Salah;

final class ImporWilayah
{
    public function proses(string $path, bool $wisata, bool $periksa): array
    {
        if (! is_file($path) || ! is_readable($path) || filesize($path) > 32000000) {
            throw new Salah('File tidak ditemukan, tidak terbaca atau lebih dari 32 MB.');
        }
        $isi = file_get_contents($path);
        $versi = hash('sha256', $isi);
        $geo = json_decode($isi, true, 64, JSON_THROW_ON_ERROR);
        if (($geo['type'] ?? null) !== 'FeatureCollection' || ! is_array($geo['features'] ?? null) || ! array_is_list($geo['features']) || ! count($geo['features'])) {
            throw new Salah('FeatureCollection kosong atau tidak valid.');
        }
        $this->crs($geo);
        $valid = [];
        $duplikat = 0;
        $masalah = [];
        foreach ($geo['features'] as $i => $f) {
            try {
                if (($f['type'] ?? null) !== 'Feature' || ! is_array($f['properties'] ?? null) || ! is_array($f['geometry'] ?? null)) {
                    throw new Salah('Feature, properti atau geometri tidak lengkap.');
                }
                $this->crs($f);
                $this->crs($f['geometry']);
                Geometri::validasi($f['geometry']);
                $data = $wisata ? $this->wisata($f['properties']) : $this->desa($f['properties'], $f['geometry'], basename($path));
                $kode = $data['kode'];
                if (isset($valid[$kode])) {
                    $duplikat++;
                    throw new Salah("Duplikasi kode $kode");
                }
                $valid[$kode] = $data + ['poligon_geojson' => ['type' => $f['geometry']['type'], 'coordinates' => $f['geometry']['coordinates']], 'versi_dataset' => $versi];
            } catch (Salah $e) {
                $masalah[] = 'Fitur '.($i + 1).' — '.$e->getMessage();
            }
        }
        if (! $wisata && count($valid) !== 30) {
            $masalah[] = 'Registri memerlukan tepat 30 desa unik.';
        }
        $laporan = ['valid' => count($valid), 'duplikat' => $duplikat, 'masalah' => $masalah, 'disimpan' => 0, 'tetap' => 0, 'versi' => $versi];
        if ($masalah) {
            return $laporan;
        }

        return DB::transaction(function () use ($wisata, $valid, $periksa, $laporan) {
            // Kunci desa dahulu pada kedua jalur agar sinkronisasi relasi konsisten.
            $desa = Zona::orderBy('id')->lockForUpdate()->get()->keyBy('kode');
            $wisatas = ZonaWisata::orderBy('id')->lockForUpdate()->get()->keyBy('kode');
            $lama = $wisata ? $wisatas : $desa;
            if (! $wisata && $desa->toBase()->where('jenis_wilayah', 'desa')->except(array_keys($valid))->isNotEmpty()) {
                throw new Salah('Desa di luar registri ditemukan. Rekonsiliasi manual diperlukan.');
            }
            foreach ($valid as $kode => $data) {
                $row = $lama->get($kode);
                if (! $wisata && $desa->contains(fn ($d) => $d->kode !== $kode && $d->id_sumber == $data['id_sumber'])) {
                    throw new Salah("OBJECTID sudah dipakai oleh kode lain untuk $kode");
                }
                if (! $wisata && $row && ($row->jenis_wilayah !== 'desa' || ($row->id_sumber !== null && $row->id_sumber != $data['id_sumber']))) {
                    throw new Salah("Konflik identitas $kode");
                }
                if ($row && $row->versi_dataset === $data['versi_dataset'] && $this->sama($row, $data)) {
                    $laporan['tetap']++;

                    continue;
                }
                if ($periksa) {
                    continue;
                }
                if (! $wisata) {
                    $data['diimpor_pada'] = now();
                }
                $row ??= $wisata ? new ZonaWisata : new Zona;
                $row->fill($data)->saveOrFail();
                $laporan['disimpan']++;
            }
            if (! $periksa && ($laporan['disimpan'] || $wisata)) {
                $area = Zona::desa()->get()->mapWithKeys(fn ($d) => [$d->id => $d->poligon_geojson]);
                foreach (ZonaWisata::whereNotNull('poligon_geojson')->get() as $w) {
                    $poligon = $w->geometriLayak();
                    if (! $poligon) {
                        continue;
                    }
                    $w->desa()->sync($area->filter(fn ($g) => Geometri::beririsan($g, $poligon))->keys()->all());
                }
            }

            return $laporan;
        });
    }

    private function sama($row, array $data): bool
    {
        foreach ($data as $k => $v) {
            if (! $this->setara($row->$k, $v)) {
                return false;
            }
        }

        return true;
    }

    // MySQL JSON dapat membulatkan angka pecahan pada digit terakhir.
    private function setara(mixed $a, mixed $b): bool
    {
        if (is_array($b)) {
            if (! is_array($a) || count($a) !== count($b)) {
                return false;
            }
            foreach ($b as $k => $v) {
                if (! array_key_exists($k, $a) || ! $this->setara($a[$k], $v)) {
                    return false;
                }
            }

            return true;
        }
        if (is_float($b) && is_numeric($a)) {
            return abs($a - $b) <= max(1, abs($b)) * 1e-14;
        }

        return $a === $b;
    }

    private function crs(array $g): void
    {
        if (! array_key_exists('crs', $g)) {
            return;
        }
        if (($g['crs']['type'] ?? null) !== 'name' || ! in_array($g['crs']['properties']['name'] ?? null, ['EPSG:4326', 'urn:ogc:def:crs:EPSG::4326', 'urn:ogc:def:crs:OGC:1.3:CRS84', 'OGC:CRS84'], true)) {
            throw new Salah('Gunakan WGS84 [longitude, latitude].');
        }
    }

    private function teks(array $p, string $k): string
    {
        if (! is_string($p[$k] ?? null) || trim($p[$k]) === '' || mb_strlen($p[$k]) > 255) {
            throw new Salah("Atribut $k wajib berupa teks 1–255 karakter.");
        }

        return trim($p[$k]);
    }

    private function desa(array $p, array $g, string $sumber): array
    {
        $id = $p['OBJECTID'] ?? null;
        if (! is_int($id) || ! ($ref = config('desa')[$id] ?? null)) {
            throw new Salah('OBJECTID tidak terdaftar.');
        }
        $kab = $this->teks($p, 'Kabupaten');
        $kec = $this->teks($p, 'Kecamatan');
        $nama = $this->teks($p, 'Desa');
        if ($ref['wilayah'] !== "$kab|$kec|$nama") {
            throw new Salah('Nama administratif dan OBJECTID berbeda dari registri.');
        }
        if (isset($p['Kelas']) && ! in_array($p['Kelas'], ['Rendah', 'Sedang', 'Tinggi'], true)) {
            throw new Salah('Kelas tidak dikenal.');
        }
        if (isset($p['Skor_Gabungan']) && (! is_numeric($p['Skor_Gabungan']) || $p['Skor_Gabungan'] < 0 || $p['Skor_Gabungan'] > 1)) {
            throw new Salah('Skor tidak valid.');
        }
        [$a,$b,$c,$d] = Geometri::kotak($g);
        if ($a < 0 || $d > 0) {
            throw new Salah('Periksa urutan bujur dan lintang desa Bromo.');
        }

        return ['kode' => $ref['kode'], 'jenis_wilayah' => 'desa', 'id_sumber' => $id, 'nama' => $nama, 'kabupaten' => $kab, 'kecamatan' => $kec, 'sumber_geografi' => $sumber,
            'deskripsi_lokasi' => isset($p['Label']) ? $this->teks($p, 'Label') : "$nama, $kec, $kab",
            'titik_tengah_lat' => round(($b + $d) / 2, 7), 'titik_tengah_lng' => round(($a + $c) / 2, 7), 'data_analisis' => $p];
    }

    private function wisata(array $p): array
    {
        $kode = strtoupper($this->teks($p, 'kode'));
        if (! preg_match('/^[A-Z0-9][A-Z0-9_-]{0,39}$/D', $kode)) {
            throw new Salah('Kode wisata tidak valid.');
        }
        $status = $p['status_verifikasi'] ?? 'belum_diverifikasi';
        $aktif = $p['aktif'] ?? false;
        if (! in_array($status, ['terverifikasi', 'belum_diverifikasi'], true) || ! in_array($aktif, [true, false, 1, 0], true)) {
            throw new Salah('Status verifikasi atau aktif tidak valid.');
        }
        if (isset($p['deskripsi']) && (! is_string($p['deskripsi']) || strlen($p['deskripsi']) > 60000)) {
            throw new Salah('Deskripsi tidak valid.');
        }

        return ['kode' => $kode, 'nama' => $this->teks($p, 'nama'), 'deskripsi' => $p['deskripsi'] ?? null, 'sumber_geografi' => $this->teks($p,'sumber_geografi'), 'aktif' => (bool) $aktif, 'status_verifikasi' => $status];
    }
}
