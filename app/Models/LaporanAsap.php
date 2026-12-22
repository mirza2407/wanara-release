<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Laporan Asap / Titik Api dari Warga & Tiket Petugas
 */
class LaporanAsap extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::addGlobalScope('operasional', function (Builder $query) {
            // Existing RC03 evaluator tickets use the legacy discriminator.
            // New exercise tickets must never enter an operational source query.
            $query->where(function (Builder $q) {
                $q->where('sumber', 'aktual')
                    ->orWhere(function (Builder $latihan) {
                        $latihan->where('sumber', 'demo')->whereNull('zona_id')
                            ->where('status_lokasi', 'like', 'latihan:%');
                    });
            })->where('nomor_tiket', 'not like', 'LP-DEMO-%');
        });
    }

    /**
     * Nama tabel di basis data.
     *
     * @var string
     */
    protected $table = 'laporan_asap';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nomor_tiket',
        'kode_pantau',
        'zona_id', 'status_lokasi', 'lokasi_tidak_pasti',
        'pelapor_id',
        'ip_pelapor',
        'latitude',
        'longitude',
        'akurasi_gps',
        'jenis_temuan',
        'foto_1',
        'foto_2',
        'catatan',
        'status_tiket',
        'hasil_verifikasi',
        'tiket_induk_id',
        'foto_verifikasi',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'sumber',
    ];

    /**
     * Pemetaan tipe data atribut.
     *
     * @return array<string, string>
     */
    /**
     * Kode pantau tidak ikut dalam JSON/API agar tautan status tidak bocor.
     *
     * @var array<int, string>
     */
    protected $hidden = ['kode_pantau', 'ip_pelapor', 'foto_1', 'foto_2', 'foto_verifikasi'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'akurasi_gps' => 'float', 'lokasi_tidak_pasti' => 'boolean',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    /**
     * Relasi ke zona tempat laporan dibuat.
     */
    public function zona(): BelongsTo
    {
        return $this->belongsTo(Zona::class, 'zona_id');
    }

    /**
     * Relasi ke pengguna yang melapor (jika login).
     */
    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pelapor_id');
    }

    /**
     * Relasi ke petugas yang memverifikasi laporan.
     */
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diverifikasi_oleh');
    }

    /**
     * Relasi ke tiket induk jika laporan ini ditandai sebagai duplikat/ganda.
     */
    public function tiketInduk(): BelongsTo
    {
        return $this->belongsTo(self::class, 'tiket_induk_id');
    }

    /**
     * Relasi ke laporan turunan yang digabung ke tiket ini.
     */
    public function laporanTergabung(): HasMany
    {
        return $this->hasMany(self::class, 'tiket_induk_id');
    }

    public function wisata(): BelongsToMany
    {
        return $this->belongsToMany(ZonaWisata::class, 'laporan_zona_wisata', 'laporan_id', 'zona_wisata_id')->withPivot('tidak_pasti');
    }

    public function getLabelLokasiAttribute(): string
    {
        if (str_starts_with((string) $this->status_lokasi, \App\Services\KatalogAcuan::PREFIX)) {
            return app(\App\Services\KatalogAcuan::class)->label($this->status_lokasi);
        }

        return $this->zona?->nama ?? match ($this->status_lokasi) {
            'di_luar_cakupan' => 'Di luar wilayah pemantauan',
            'batas','tumpang_tindih' => 'Perlu verifikasi batas desa',
            default => 'Desa belum teridentifikasi',
        };
    }
}
