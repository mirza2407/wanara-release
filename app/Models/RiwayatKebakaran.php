<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatKebakaran extends Model
{
    protected $table = 'riwayat_kebakaran';

    protected $fillable = ['kode', 'waktu_kejadian', 'lokasi', 'desa_id', 'latitude', 'longitude', 'geometri', 'sumber', 'status_verifikasi', 'luas_ha', 'catatan'];

    protected function casts(): array
    {
        return ['waktu_kejadian' => 'datetime', 'geometri' => 'array', 'luas_ha' => 'decimal:4'];
    }

    public function desa(): BelongsTo
    {
        return $this->belongsTo(Zona::class, 'desa_id');
    }
}
