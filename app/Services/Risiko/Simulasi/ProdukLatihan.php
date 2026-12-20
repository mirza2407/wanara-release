<?php

declare(strict_types=1);

namespace App\Services\Risiko\Simulasi;

use App\Services\Cuaca\Arsip\AdaptorCuaca;
use App\Services\Cuaca\Arsip\DokumenCuaca;
use App\Services\Cuaca\KontrakCuaca;

/** Explicit, fictional products. No endpoint, upstream credentials or research grids. */
final readonly class ProdukLatihan implements AdaptorCuaca
{
    public const string DESA = 'DS-79DC10254811';

    public function __construct(private bool $gap = false) {}

    public static function kontrak(bool $forecast): KontrakCuaca
    {
        return new KontrakCuaca('2024-03-01', self::DESA, 'sim-grid', 'sim-provider', 'sim-model',
            $forecast ? 'forecast' : 'observation', $forecast ? '2024-03-01' : '2024-02-14',
            $forecast ? '2024-03-04' : '2024-02-29', $forecast ? 5400 : 64800);
    }

    public function ambil(KontrakCuaca $contract): array
    {
        $fc = $contract->productType === 'forecast';
        $times = $contract->dates();
        if ($fc && $this->gap) {
            array_splice($times, 2, 1);
        }
        $n = count($times);
        $body = DokumenCuaca::json([
            'daily_units' => ['time' => 'iso8601', 'precipitation_sum' => 'mm',
                'relative_humidity_2m_min' => '%', 'wind_speed_10m_max' => 'km/h'],
            'daily' => ['time' => $times, 'precipitation_sum' => $fc ? array_fill(0, $n, 0) : [1, ...array_fill(0, 15, 0)],
                'relative_humidity_2m_min' => array_fill(0, $n, 30), 'wind_speed_10m_max' => array_fill(0, $n, 25)],
        ]);
        $metadata = [
            'kode_desa' => self::DESA, 'wilayah' => 'Malang|Ampelgading|Tamansari', 'grid_id' => 'sim-grid',
            'source' => 'sim-provider', 'model' => 'sim-model', 'product_type' => $contract->productType,
            'timezone' => KontrakCuaca::ZONE, 'version_id' => $fc ? 'fc-sim-1' : 'obs-sim-1',
            'valid_from' => $contract->start->format(DATE_ATOM), 'valid_until' => $contract->endExclusive->format(DATE_ATOM),
            'published_at' => '2024-03-01T16:15:00+07:00',
        ] + ($fc ? ['forecast_initialized_at' => '2024-03-01T16:00:00+07:00']
            : ['observation_time' => '2024-03-01T00:00:00+07:00']);

        return ['body' => $body, 'sha256' => hash('sha256', $body), 'metadata' => $metadata, 'corrects' => null];
    }
}
