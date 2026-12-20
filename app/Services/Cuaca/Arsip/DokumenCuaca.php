<?php

declare(strict_types=1);

namespace App\Services\Cuaca\Arsip;

use App\Services\Cuaca\KontrakCuaca;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/** Lossless representation for the offline adapter. Only allowlisted weather data can enter storage. */
final class DokumenCuaca
{
    private const array UNITS = [
        'time' => 'iso8601', 'precipitation_sum' => 'mm', 'relative_humidity_2m_min' => '%',
        'relative_humidity_2m_mean' => '%', 'relative_humidity_2m_max' => '%',
        'wind_speed_10m_max' => 'km/h', 'wind_speed_10m_min' => 'km/h', 'wind_speed_10m_mean' => 'km/h',
        'wind_direction_10m_dominant' => '°', 'temperature_2m_min' => '°C',
        'temperature_2m_mean' => '°C', 'temperature_2m_max' => '°C',
    ];

    public static function json(mixed $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public static function hash(mixed $value): string
    {
        return hash('sha256', self::json($value));
    }

    public static function utc(DateTimeImmutable $time): string
    {
        return $time->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.u\Z');
    }

    public static function id(mixed $id): string
    {
        if (! is_string($id) || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,95}$/D', $id)
            || in_array(strtolower($id), ['unknown', 'unspecified'], true)) {
            throw new InvalidArgumentException('Invalid archive identifier.');
        }

        return $id;
    }

    public static function policy(KontrakCuaca $c): array
    {
        if (! $c->requirePublication) {
            throw new InvalidArgumentException('Publication evidence is mandatory.');
        }

        return [
            'edition' => $c->edition, 'kodeDesa' => self::id($c->kodeDesa), 'gridId' => self::id($c->gridId),
            'source' => self::id($c->source), 'model' => self::id($c->model), 'productType' => $c->productType,
            'firstDate' => $c->firstDate, 'lastDate' => $c->lastDate, 'maxAgeSeconds' => $c->maxAgeSeconds,
            'requirePublication' => true,
        ];
    }

    public static function product(KontrakCuaca $c): string
    {
        return self::hash([$c->kodeDesa, $c->gridId, $c->source, $c->model, $c->productType]);
    }

    public static function window(KontrakCuaca $c): string
    {
        return self::hash([self::product($c), $c->edition, $c->firstDate, $c->lastDate]);
    }

    public static function normalize(array $response, KontrakCuaca $c, array $registry): array
    {
        if (array_diff_key($response, array_flip(['body', 'sha256', 'metadata', 'corrects']))) {
            throw new InvalidArgumentException('Unexpected adapter fields.');
        }
        $body = $response['body'] ?? null;
        if (! is_string($body) || hash('sha256', $body) !== ($response['sha256'] ?? null)) {
            throw new InvalidArgumentException('payload_hash_mismatch');
        }
        $data = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
        // Require the fixture wire encoding exactly, rejecting duplicate or hidden fields.
        if (! is_array($data) || self::json($data) !== $body || array_diff_key($data, ['daily' => 1, 'daily_units' => 1])
            || ! is_array($data['daily'] ?? null) || ! is_array($data['daily_units'] ?? null)) {
            throw new InvalidArgumentException('Invalid weather body.');
        }
        foreach ($data['daily_units'] as $key => $unit) {
            if (! isset(self::UNITS[$key]) || $unit !== self::UNITS[$key]) {
                throw new InvalidArgumentException('Unsupported unit.');
            }
        }
        foreach ($data['daily'] as $key => $series) {
            if (! isset(self::UNITS[$key]) || ! is_array($series) || ! array_is_list($series)) {
                throw new InvalidArgumentException('Unsupported series.');
            }
            foreach ($series as $value) {
                if ($key === 'time' ? ! KontrakCuaca::date($value) : $value !== null && ! is_int($value) && ! is_float($value)) {
                    throw new InvalidArgumentException('Unsupported value.');
                }
            }
        }
        $meta = $response['metadata'] ?? null;
        $region = array_column($registry, 'wilayah', 'kode')[$c->kodeDesa] ?? null;
        $identity = [
            'kode_desa' => $c->kodeDesa, 'wilayah' => $region, 'source' => $c->source, 'model' => $c->model,
            'grid_id' => $c->gridId, 'product_type' => $c->productType, 'timezone' => KontrakCuaca::ZONE,
        ];
        $times = ['valid_from', 'valid_until', 'published_at',
            $c->productType === 'forecast' ? 'forecast_initialized_at' : 'observation_time'];
        if (! $region || ! is_array($meta) || array_diff_key($meta, $identity, array_flip($times), ['version_id' => 1])) {
            throw new InvalidArgumentException('Unexpected metadata.');
        }
        foreach ($identity as $name => $expected) {
            if (($meta[$name] ?? null) !== $expected) {
                throw new InvalidArgumentException('Identity mismatch.');
            }
        }
        $identity['version_id'] = self::id($meta['version_id'] ?? null);
        foreach ($times as $key) {
            $value = $meta[$key] ?? null;
            if ($value !== null && (! is_string($value) || ! preg_match('/^[0-9TZ.+:-]{10,32}$/D', $value))) {
                throw new InvalidArgumentException('Unsupported clock metadata.');
            }
            $identity[$key] = $value;
        }
        if (isset($response['corrects'])) {
            self::id($response['corrects']);
        }

        return $identity + ['source_status' => 'available'] + $data;
    }
}
