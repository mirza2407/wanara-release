<?php

declare(strict_types=1);

namespace App\Services\Cuaca;

use InvalidArgumentException;

/** Validate one homogeneous daily product. No provider, clock, Eloquent or event dependencies. */
final readonly class ValidatorInputCuaca
{
    private const array REQUIRED = [
        'precipitation_sum' => 'mm',
        'relative_humidity_2m_min' => '%',
        'wind_speed_10m_max' => 'km/h',
    ];

    private const array OPTIONAL = [
        'wind_direction_10m_dominant' => '°',
        'temperature_2m_min' => '°C',
        'temperature_2m_mean' => '°C',
        'temperature_2m_max' => '°C',
        'relative_humidity_2m_mean' => '%',
        'relative_humidity_2m_max' => '%',
        'wind_speed_10m_min' => 'km/h',
        'wind_speed_10m_mean' => 'km/h',
    ];

    private array $wilayah;

    /** @param array<int, array{kode:string, wilayah:string}> $desa Trusted config/desa.php contents. */
    public function __construct(array $desa)
    {
        $regions = [];
        foreach ($desa as $entry) {
            $code = $entry['kode'] ?? '';
            $region = $entry['wilayah'] ?? '';
            if (! is_string($code) || ! preg_match('/^DS-[A-F0-9]{12}$/D', $code) || isset($regions[$code])
                || ! is_string($region) || ! preg_match('/^[^|]+\|[^|]+\|[^|]+$/D', $region)) {
                throw new InvalidArgumentException('Invalid village registry.');
            }
            $regions[$code] = $region;
        }
        $this->wilayah = $regions;
    }

    public function periksa(KontrakCuaca $request, array $input): array
    {
        return $this->inspect($request, $input)[0];
    }

    /** Revalidate the envelope. Only numeric cells approved for their own dependency leave this method. */
    public function periksaDependensi(KontrakCuaca $request, string $versionId, array $input): array
    {
        if (trim($versionId) !== $versionId || in_array(strtolower($versionId), ['', 'unknown', 'unspecified'], true)) {
            throw new InvalidArgumentException('Expected a known product version.');
        }
        [$report, $dates, $rows, $timeReasons] = $this->inspect($request, $input, $versionId);
        $global = $series = $cells = [];
        foreach ($report['invalid_fields'] as $path => $reason) {
            // A missing/duplicate date is handled explicitly on the requested calendar.
            if (in_array($reason, ['missing_date', 'duplicate_date'], true)) {
                continue;
            }
            $parts = explode('.', $path);
            $field = $parts[1] ?? '';
            if (! isset((self::REQUIRED + self::OPTIONAL)[$field])) {
                $global[] = $reason;

                continue;
            }
            $family = self::family($field);
            if (isset($parts[2])) {
                $cells[$parts[2]][$family][] = $reason;
            } else {
                $series[$family][] = $reason;
            }
        }
        $indices = $global ? [] : array_flip($dates);
        $duplicates = array_flip($report['duplicate_dates']);
        $missing = array_flip($report['missing_dates']);
        $days = [];
        foreach ($request->dates() as $date) {
            $index = $indices[$date] ?? null;
            $errors = $global;
            if (isset($duplicates[$date])) {
                $errors[] = 'duplicate_date';
            } elseif (isset($missing[$date])) {
                $errors[] = 'missing_date';
            }
            $values = $issues = [];
            foreach (array_keys(self::REQUIRED) as $field) {
                $family = self::family($field);
                $problems = [...$errors, ...($series[$family] ?? []), ...($cells[$index][$family] ?? [])];
                if ($problems) {
                    $issues[$field] = array_values(array_unique($problems));
                } elseif ($report['availability_status'] === 'available' && $report['freshness_status'] === 'fresh') {
                    $values[$field] = $rows[$index][$field];
                }
            }
            $days[$date] = ['values' => $values, 'invalid_fields' => $issues,
                'reason_codes' => array_values(array_unique(array_merge($timeReasons, ...array_values($issues))))];
        }
        unset($report['days']);

        return ['product' => $report, 'dependencies' => $days];
    }

    private static function family(string $field): string
    {
        return match (true) {
            str_starts_with($field, 'relative_humidity_') => 'humidity',
            str_starts_with($field, 'wind_speed_') => 'wind',
            default => $field,
        };
    }

    private function inspect(KontrakCuaca $request, array $input, ?string $versionId = null): array
    {
        $errors = [];
        $region = $this->wilayah[$request->kodeDesa] ?? null;
        $expected = [
            'kode_desa' => $request->kodeDesa,
            'wilayah' => $region,
            'grid_id' => $request->gridId,
            'source' => $request->source,
            'model' => $request->model,
            'product_type' => $request->productType,
            'timezone' => KontrakCuaca::ZONE,
        ];
        foreach ($expected as $name => $value) {
            if ($value === null || ($input[$name] ?? null) !== $value) {
                $errors[$name] = 'identity_mismatch';
            }
        }
        if ($region === null) {
            $errors['kode_desa'] = 'unregistered_village';
        }
        if (array_key_exists('utc_offset_seconds', $input) && $input['utc_offset_seconds'] !== 25200) {
            $errors['utc_offset_seconds'] = 'timezone_mismatch';
        }

        $daily = is_array($input['daily'] ?? null) ? $input['daily'] : [];
        $units = is_array($input['daily_units'] ?? null) ? $input['daily_units'] : [];
        if ($versionId !== null) {
            $expected['version_id'] = $versionId;
            if (($input['version_id'] ?? null) !== $versionId) {
                $errors['version_id'] = 'version_mismatch';
            }
            // One normalized version per envelope. No extra per-row metadata or validation flags.
            $allowed = ['utc_offset_seconds', 'source_status', 'valid_from', 'valid_until',
                'observation_time', 'forecast_initialized_at', 'published_at', 'retrieved_at',
                'validated_at', 'ready_at', 'calculated_at', 'issued_at', 'daily', 'daily_units'];
            $fields = ['time' => true] + self::REQUIRED + self::OPTIONAL;
            if (array_diff_key($input, $expected, array_flip($allowed))
                || array_diff_key($daily, $fields) || array_diff_key($units, $fields)) {
                $errors['envelope'] = 'unexpected_metadata';
            }
        }
        if (($units['time'] ?? null) !== 'iso8601') {
            $errors['daily_units.time'] = 'unit_mismatch';
        }
        $dates = $daily['time'] ?? null;
        if (! is_array($dates) || ! array_is_list($dates) || $dates === []) {
            $errors['daily.time'] = 'required_date_list';
            $dates = [];
        }
        $seen = $duplicates = [];
        foreach ($dates as $i => $value) {
            $date = KontrakCuaca::date($value);
            if (! $date) {
                $errors["daily.time.$i"] = 'invalid_date';

                continue;
            }
            if (isset($seen[$value])) {
                $duplicates[$value] = true;
                $errors["daily.time.$i"] = 'duplicate_date';
            }
            $seen[$value] = true;
            if ($date < $request->start || $date >= $request->endExclusive) {
                $errors["daily.time.$i"] = 'date_out_of_range';
            }
        }
        $missing = array_values(array_diff($request->dates(), array_keys($seen)));
        if ($missing) {
            $errors['daily.time'] ??= 'missing_date';
        }

        $rows = array_fill(0, count($dates), []);
        foreach (self::REQUIRED + self::OPTIONAL as $name => $unit) {
            if (! array_key_exists($name, $daily)) {
                if (isset(self::REQUIRED[$name])) {
                    $errors["daily.$name"] = 'required_field';
                }

                continue;
            }
            if (($units[$name] ?? null) !== $unit) {
                $errors["daily_units.$name"] = 'unit_mismatch';
            }
            $values = $daily[$name];
            if (! is_array($values) || ! array_is_list($values) || count($values) !== count($dates)) {
                $errors["daily.$name"] = 'invalid_series_length';

                continue;
            }
            foreach ($values as $i => $number) {
                $problem = self::numberError($name, $number);
                if ($problem !== null) {
                    $errors["daily.$name.$i"] = $problem;
                } else {
                    $rows[$i][$name] = $number;
                }
            }
        }
        foreach ($rows as $i => $row) {
            foreach (['temperature_2m', 'relative_humidity_2m', 'wind_speed_10m'] as $prefix) {
                $last = null;
                foreach (['min', 'mean', 'max'] as $suffix) {
                    $name = $prefix.'_'.$suffix;
                    if (! isset($row[$name])) {
                        continue;
                    }
                    if ($last !== null && $last > $row[$name]) {
                        $errors["daily.$name.$i"] = 'inconsistent_extrema';
                    }
                    $last = $row[$name];
                }
            }
        }

        $timing = KetersediaanCuaca::periksa($request, $input);
        $asOf = ! $errors && $timing['availability_status'] === 'available';
        $eligible = $asOf && $timing['freshness_status'] === 'fresh';
        $ordered = [];
        if ($eligible) {
            $ordered = array_combine($dates, $rows);
            ksort($ordered, SORT_STRING);
        }
        $reasons = [...array_values($errors), ...$timing['reason_codes']];
        if ($missing) {
            $reasons[] = 'missing_date';
        }

        $report = [
            'validation_status' => $errors ? 'invalid' : 'valid',
            'eligible_for_calculation' => $eligible,
            'eligible_as_of' => $asOf,
            'expected_identity' => $expected,
            'edition' => $request->edition,
            'anchor' => $request->anchor->format('Y-m-d'),
            'target' => $request->target->format('Y-m-d'),
            'cutoff' => $request->cutoff->format(DATE_ATOM),
            'proposed_issuance' => $request->issuance->format(DATE_ATOM),
            'valid_date_range' => [$request->firstDate, $request->lastDate],
            'missing_dates' => $missing,
            'duplicate_dates' => array_keys($duplicates),
            'invalid_fields' => $errors,
            'reason_codes' => array_values(array_unique($reasons)),
            'days' => $ordered,
        ] + $timing;

        return [$report, $dates, $rows, $timing['reason_codes']];
    }

    private static function numberError(string $name, mixed $value): ?string
    {
        if (! is_int($value) && ! is_float($value)) {
            return 'invalid_numeric_type';
        }
        if (! is_finite($value)) {
            return 'non_finite';
        }

        return match (true) {
            str_starts_with($name, 'relative_humidity_') => $value < 0 || $value > 100 ? 'humidity_range' : null,
            $name === 'wind_direction_10m_dominant' => $value < 0 || $value > 360 ? 'direction_range' : null,
            str_starts_with($name, 'temperature_') => $value < -273.15 ? 'temperature_range' : null,
            default => $value < 0 ? 'negative_value' : null,
        };
    }
}
