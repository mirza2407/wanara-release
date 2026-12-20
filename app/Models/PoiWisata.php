<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

final class PoiWisata extends Model
{
    public const STATUS = ['belum_diverifikasi', 'terverifikasi', 'ditolak'];

    protected $table = 'poi_wisata';

    protected $guarded = ['id', 'revisi'];

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float', 'aktif' => 'boolean', 'diimpor_pada' => 'datetime', 'revisi' => 'integer'];
    }

    public static function tersedia(): bool
    {
        return Schema::hasTable((new self)->getTable());
    }

    public function scopeTampil(Builder $query): Builder
    {
        // Nilai literal tanpa wildcard. Cocokkan juga kapitalisasi pada kolasi MySQL yang longgar.
        return $query->where('aktif', true)
            ->whereLike('status_verifikasi', 'terverifikasi', caseSensitive: true)
            ->whereBetween('latitude', [-90, 90])->whereBetween('longitude', [-180, 180])->orderBy('kode');
    }

    public function informasiPublik(): array
    {
        return $this->only(['kode', 'nama', 'sumber', 'id_sumber', 'status_verifikasi', 'aktif']) + [
            'label' => ucfirst(str_replace('_', ' ', $this->status_verifikasi)),
        ];
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(AuditPoiWisata::class, 'poi_id');
    }
}
