<?php

namespace App\Services;

// Kunci katalog tidak pernah menjadi foreign key zona latihan.
final class KatalogAcuan
{
    public const PREFIX = 'latihan:';

    private array $fitur;

    public function __construct()
    {
        $isi = json_decode(file_get_contents(resource_path('geo/desa.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($isi['features'] as $fitur) {
            $id = $fitur['properties']['id'];
            if (! preg_match('/^ID35[0-9]{8}$/D', $id) || isset($this->fitur[$id])) {
                throw new \UnexpectedValueException('Identitas wilayah tidak valid.');
            }
            $this->fitur[$id] = $fitur;
        }
        if (count($this->fitur) !== 30) {
            throw new \UnexpectedValueException('Katalog tidak lengkap.');
        }
    }

    public function daftar(): array
    {
        return array_map(fn ($f) => $f['properties'], $this->fitur);
    }

    public function label(string $status): string
    {
        $desa = $this->fitur[substr($status, strlen(self::PREFIX))]['properties'] ?? null;
        if ($desa) {
            return $desa['nama'].' · '.$desa['kecamatan'].', '.$desa['kabupaten'];
        }

        return $status === 'latihan:luar' ? 'Di luar 30 desa' : 'Batas desa perlu diperiksa';
    }

    public function cari(float $lat, float $lng): array
    {
        $calon = [];
        $batas = false;
        foreach ($this->fitur as $id => $fitur) {
            $g = $fitur['geometry'];
            [$x1, $y1, $x2, $y2] = Geometri::kotak($g);
            if ($lng < $x1 - 1e-6 || $lng > $x2 + 1e-6 || $lat < $y1 - 1e-6 || $lat > $y2 + 1e-6) {
                continue;
            }
            $posisi = Geometri::posisi([$lng, $lat], $g)['posisi'];
            if ($posisi === 'batas') {
                $batas = true;
            } elseif ($posisi === 'dalam') {
                $calon[] = $id;
            }
        }
        $id = match (true) {
            $batas => 'batas',
            count($calon) > 1 => 'tumpang',
            default => $calon[0] ?? 'luar',
        };
        $status = self::PREFIX.$id;

        return ['status' => $status, 'label' => $this->label($status),
            'pasti' => isset($this->fitur[$id])];
    }
}
