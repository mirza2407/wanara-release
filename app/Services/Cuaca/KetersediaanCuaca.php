<?php

declare(strict_types=1);

namespace App\Services\Cuaca;

use DateTimeImmutable;

/** Evaluate one immutable version at the proposed cutoff, never at wall-clock "now". */
final class KetersediaanCuaca
{
    private static function instant(mixed $value): ?DateTimeImmutable
    {
        // Explicit offset, known to the second or better. Reject PHP date rollover.
        if (! is_string($value) || ! preg_match(
            '/^(\d{4}-\d{2}-\d{2})T(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d(?:\.\d{1,6})?(?:Z|[+-](?:(?:0\d|1[0-3]):[0-5]\d|14:00))$/D',
            $value, $parts
        ) || str_ends_with($value, '-00:00') || ! KontrakCuaca::date($parts[1])) {
            return null;
        }

        return new DateTimeImmutable($value);
    }

    public static function periksa(KontrakCuaca $request, array $input): array
    {
        $observation = $request->productType === 'observation';
        $origin = $observation ? 'observation_time' : 'forecast_initialized_at';
        $other = $observation ? 'forecast_initialized_at' : 'observation_time';
        $required = ['valid_from', 'valid_until', $origin, 'retrieved_at', 'validated_at', 'ready_at'];
        $optional = ['calculated_at', 'issued_at'];
        if ($request->requirePublication) {
            $required[] = 'published_at';
        } else {
            $optional[] = 'published_at';
        }

        $times = $errors = [];
        $state = $input['source_status'] ?? null;
        if (! in_array($state, ['available', 'not_yet_available', 'unavailable'], true)) {
            $errors['source_status'] = $state === null ? 'missing_metadata' : 'invalid_source_status';
        }
        if (isset($input[$other])) {
            $errors[$other] = 'wrong_product_clock';
        }
        foreach ([...$required, ...$optional] as $field) {
            if (! isset($input[$field])) {
                if (in_array($field, $required, true)) {
                    $errors[$field] = 'missing_metadata';
                }

                continue;
            }
            $time = self::instant($input[$field]);
            if ($time === null) {
                $errors[$field] = 'invalid_timestamp';
            } else {
                $times[$field] = $time;
            }
        }

        foreach (['valid_from' => $request->start, 'valid_until' => $request->endExclusive] as $key => $expected) {
            if (isset($times[$key]) && $times[$key] != $expected) {
                $errors[$key] = 'interval_mismatch';
            }
        }
        // For daily observations the source clock denotes the last covered interval end.
        $reference = $times[$origin] ?? null;
        if ($reference && $observation && $reference != $request->endExclusive) {
            $errors[$origin] = 'observation_boundary_mismatch';
        }
        if ($reference && ! $observation && $reference >= $request->start->modify('+1 day')) {
            $errors[$origin] = 'forecast_initialized_after_valid_day';
        }

        $previous = null;
        $late = false;
        foreach ([$origin, 'published_at', 'retrieved_at', 'validated_at', 'ready_at'] as $field) {
            if (! isset($times[$field])) {
                continue;
            }
            if ($previous && $times[$field] < $previous) {
                $errors[$field] = 'timestamp_order';
            }
            $previous = $times[$field];
            $late = $late || $previous > $request->cutoff;
        }

        // Calculation and issuance are optional audit evidence, not input availability clocks.
        $calculated = $times['calculated_at'] ?? null;
        $issued = $times['issued_at'] ?? null;
        if ($calculated && ($calculated < $request->cutoff || $calculated > $request->issuance
            || ($previous && $calculated < $previous))) {
            $errors['calculated_at'] = 'calculation_window';
        }
        if ($issued && (! $calculated || $issued != $request->issuance || $issued < $calculated)) {
            $errors['issued_at'] = 'issuance_mismatch';
        }

        $availability = match (true) {
            $state === 'unavailable' => 'source_unavailable',
            $state === 'not_yet_available' => 'not_yet_available',
            (bool) array_diff($errors, ['missing_metadata']) => 'invalid_metadata',
            $late => 'late',
            $errors !== [] => 'incomplete_metadata',
            default => 'available',
        };
        $freshness = match (true) {
            $request->maxAgeSeconds === null => 'policy_missing',
            ! $reference || isset($errors[$origin]) || $reference > $request->cutoff => 'unknown',
            $request->cutoff->getTimestamp() - $reference->getTimestamp() > $request->maxAgeSeconds => 'stale',
            default => 'fresh',
        };
        $reasons = array_values($errors);
        if ($availability !== 'available') {
            $reasons[] = $availability;
        }
        if ($late) {
            $reasons[] = 'late';
        }
        if ($freshness !== 'fresh') {
            $reasons[] = 'freshness_'.$freshness;
        }

        return [
            'availability_status' => $availability,
            'freshness_status' => $freshness,
            'temporal_errors' => $errors,
            'reason_codes' => array_values(array_unique($reasons)),
            'timestamps' => array_intersect_key($input, $times),
        ];
    }
}
