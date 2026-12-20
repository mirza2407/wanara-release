<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AuditPoiWisata extends Model
{
    protected $table = 'audit_poi_wisata';

    public $timestamps = false;

    protected $fillable = ['admin_id', 'aksi', 'alasan', 'sebelum', 'sesudah', 'dibuat_pada'];

    protected function casts(): array
    {
        return ['sebelum' => 'array', 'sesudah' => 'array', 'dibuat_pada' => 'datetime'];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'admin_id');
    }
}
