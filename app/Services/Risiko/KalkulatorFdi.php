<?php

declare(strict_types=1);

namespace App\Services\Risiko;

use RoundingMode;

final class KalkulatorFdi
{
    public const string VERSION = 'wanara-cdd-fdi-3.6.3';

    /** Arithmetic only. The engine supplies the exact count and approved daily inputs. */
    public static function hitung(?int $cdd, int|float|null $rh, int|float|null $wind): array
    {
        $blocked = [
            'formula_version' => self::VERSION,
            'components' => null, 'cdd_points' => null, 'rh_points' => null, 'wind_points' => null,
            'fdi_before_cap' => null, 'fdi' => null, 'fdi_saturated' => null, 'numeric_rule_met' => null,
        ];
        $reasons = [];
        if ($cdd === null || $cdd < 0) {
            $reasons[] = 'exact_cdd_required';
        }
        if ($rh === null || ! is_finite($rh) || $rh < 0 || $rh > 100) {
            $reasons[] = 'valid_rh_required';
        }
        if ($wind === null || ! is_finite($wind) || $wind < 0) {
            $reasons[] = 'valid_wind_required';
        }
        if ($reasons) {
            return $blocked + ['reason_codes' => $reasons];
        }

        $inputs = ['cdd' => $cdd, 'rh' => $rh, 'wind' => $wind];
        $raw = ['cdd' => 2.85 * $cdd, 'rh' => 0.35 * (100 - $rh), 'wind' => 0.30 * $wind];
        $total = 0;
        $components = $points = [];
        foreach ($raw as $name => $value) {
            $decimal = round($value, 2, RoundingMode::HalfAwayFromZero);
            $rounded = round($decimal, 0, RoundingMode::HalfAwayFromZero);
            // PHP_INT_MAX itself rounds up to 2^63 as a double on 64-bit PHP.
            if (! is_finite($value) || ! is_finite($decimal) || ! is_finite($rounded)
                || $rounded >= -(float) PHP_INT_MIN || (int) $rounded > PHP_INT_MAX - $total) {
                return $blocked + ['reason_codes' => ['fdi_overflow']];
            }
            $points[$name.'_points'] = (int) $rounded;
            $total += $points[$name.'_points'];
            $components[$name] = ['input' => $inputs[$name], 'raw' => $value, 'rounded_2' => $decimal];
        }

        return $points + [
            'formula_version' => self::VERSION, 'components' => $components,
            'fdi_before_cap' => $total, 'fdi' => min(100, $total), 'fdi_saturated' => $total > 100,
            'numeric_rule_met' => KalkulatorCdd::kategori($cdd) === 'BAHAYA' && $total > 80,
            'reason_codes' => [],
        ];
    }
}
