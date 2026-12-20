<?php

declare(strict_types=1);

namespace App\Services\Risiko\Simulasi;

use App\Services\Cuaca\Arsip\DokumenCuaca;
use App\Services\Cuaca\KontrakCuaca;
use Illuminate\Http\Client\Factory;
use InvalidArgumentException;
use Psr\Clock\ClockInterface;

/** Quarantined provider format probe. No production transport and no archive admission. */
final readonly class OpenMeteoFixture
{
    public function __construct(private string $body, private int $status = 200) {}

    public function inspect(ClockInterface $clock): array
    {
        $url = 'https://weather.invalid/v1/forecast';
        $http = new Factory;
        $http->preventStrayRequests();
        $http->fake([$url.'*' => $http->response($this->body, $this->status, ['Content-Type' => 'application/json'])]);
        $response = $http->get($url, ['timezone' => KontrakCuaca::ZONE, 'forecast_days' => 4, 'past_days' => 30]);
        $retrieved = DokumenCuaca::utc($clock->now());
        if (! $response->successful()) {
            throw new InvalidArgumentException('source_unavailable');
        }
        $bytes = $response->body();
        $raw = json_decode($bytes, true, 16, JSON_THROW_ON_ERROR);
        $units = ['time' => 'iso8601', 'precipitation_sum' => 'mm', 'relative_humidity_2m_min' => '%',
            'wind_speed_10m_max' => 'km/h', 'wind_direction_10m_dominant' => '°', 'temperature_2m_max' => '°C'];
        $allowed = ['latitude', 'longitude', 'generationtime_ms', 'utc_offset_seconds', 'timezone',
            'timezone_abbreviation', 'elevation', 'daily', 'daily_units'];
        if (! is_array($raw) || array_diff_key($raw, array_flip($allowed))
            || ($raw['timezone'] ?? null) !== KontrakCuaca::ZONE || ($raw['utc_offset_seconds'] ?? null) !== 25200
            || ($raw['timezone_abbreviation'] ?? 'WIB') !== 'WIB'
            || ! is_array($raw['daily'] ?? null) || ! is_array($raw['daily_units'] ?? null)
            || array_diff_key($raw['daily'], $units) || array_diff_key($raw['daily_units'], $units)
            || ! is_array($raw['daily']['time'] ?? null) || ! $raw['daily']['time']) {
            throw new InvalidArgumentException('invalid_provider_schema');
        }
        foreach (['latitude', 'longitude', 'generationtime_ms', 'elevation'] as $field) {
            if (array_key_exists($field, $raw) && ! self::number($raw[$field])) {
                throw new InvalidArgumentException('invalid_provider_metadata');
            }
        }
        foreach ($units as $field => $unit) {
            $series = $raw['daily'][$field] ?? null;
            if (! is_array($series) || ! array_is_list($series) || count($series) !== count($raw['daily']['time'])
                || ($raw['daily_units'][$field] ?? null) !== $unit) {
                throw new InvalidArgumentException('invalid_provider_series');
            }
            foreach ($series as $value) {
                if ($field === 'time' ? ! KontrakCuaca::date($value) : $value !== null && ! self::number($value)) {
                    throw new InvalidArgumentException('invalid_provider_value');
                }
            }
        }
        // Reject duplicate JSON keys before retaining original bytes.
        preg_match_all('/"(?:[^"\\\\]|\\\\.)*"\s*:/u', $bytes, $keys);
        if (count($keys[0]) !== count($raw) + count($raw['daily']) + count($raw['daily_units'])) {
            throw new InvalidArgumentException('ambiguous_provider_schema');
        }
        $normalized = ['product_type' => 'forecast', 'timezone' => $raw['timezone'],
            'daily' => $raw['daily'], 'daily_units' => $raw['daily_units']];
        $hash = hash('sha256', $bytes);

        return [
            'local_version' => bin2hex(random_bytes(16)), 'provider_version' => null,
            'body' => $bytes, 'sha256' => $hash, 'normalized' => $normalized,
            'normalized_sha256' => DokumenCuaca::hash($normalized), 'retrieved_at' => $retrieved,
            'published_at' => null, 'forecast_initialized_at' => null, 'observation_time' => null,
            'grid_id' => null, 'eligible_for_calculation' => false, 'operational_ready' => false,
            'reason_codes' => ['unverified_provider_metadata', 'unverified_grid', 'freshness_policy_missing'],
        ];
    }

    private static function number(mixed $n): bool
    {
        return (is_int($n) || is_float($n)) && is_finite($n);
    }
}
