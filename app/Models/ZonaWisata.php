<?php

namespace App\Models;

use App\Services\Geometri;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ZonaWisata extends Model
{
    protected $table = 'zona_wisata';

    protected $fillable = ['kode', 'nama', 'deskripsi', 'poligon_geojson', 'sumber_geografi', 'versi_dataset', 'aktif', 'status_verifikasi'];

    protected function casts(): array
    {
        return ['poligon_geojson' => 'array', 'aktif' => 'boolean'];
    }

    /** Validasi ulang agar baris manual yang rusak tidak muncul pada peta atau GPS. */
    public function geometriLayak(): ?array
    {
        $g = $this->poligon_geojson;
        if (! is_array($g)) {
            return null;
        }
        try {
            Geometri::validasi($g);

            return $g;
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    public function desa(): BelongsToMany
    {
        return $this->belongsToMany(Zona::class, 'desa_zona_wisata', 'zona_wisata_id', 'desa_id');
    }

    public function laporan(): BelongsToMany
    {
        return $this->belongsToMany(LaporanAsap::class, 'laporan_zona_wisata', 'zona_wisata_id', 'laporan_id')->withPivot('tidak_pasti');
    }
}
