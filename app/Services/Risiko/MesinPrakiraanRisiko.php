<?php

declare(strict_types=1);

namespace App\Services\Risiko;

use App\Services\Cuaca\KontrakCuaca;
use App\Services\Cuaca\ValidatorInputCuaca;
use InvalidArgumentException;

/** Pure single-edition calculation. No snapshot selection, persistence or alert decisions. */
final readonly class MesinPrakiraanRisiko
{
    public function __construct(private ValidatorInputCuaca $validator) {}

    public function hitung(
        KontrakCuaca $observation, string $observationVersion, array $history,
        KontrakCuaca $forecast, string $forecastVersion, array $projection,
    ): array {
        if ($observation->productType !== 'observation' || $forecast->productType !== 'forecast'
            || $observation->kodeDesa !== $forecast->kodeDesa || $observation->gridId !== $forecast->gridId
            || $observation->edition !== $forecast->edition
            || $observation->endExclusive != $forecast->start || $forecast->firstDate !== $forecast->edition
            || $forecast->endExclusive != $forecast->start->modify('+4 days')) {
            throw new InvalidArgumentException('Expected one village, grid and edition with observation through A and forecast D to D+3.');
        }
        $past = $this->validator->periksaDependensi($observation, $observationVersion, $history);
        $future = $this->validator->periksaDependensi($forecast, $forecastVersion, $projection);
        $counter = new KalkulatorCdd;
        $anchor = $past['product']['anchor'];
        foreach ($past['dependencies'] as $date => $day) {
            if ($date === $anchor) {
                break;
            }
            $counter->lanjut($date, $day['values']['precipitation_sum'] ?? null);
        }
        $observed = self::step($counter, $past, $anchor);
        $bridge = self::step($counter, $future, $forecast->edition);
        $horizons = [];
        foreach ([1, 2, 3] as $offset) {
            $date = $forecast->start->modify("+$offset days")->format('Y-m-d');
            $horizons["D+$offset"] = self::step($counter, $future, $date);
        }

        return [
            'kode_desa' => $observation->kodeDesa, 'grid_id' => $observation->gridId,
            'wilayah' => $past['product']['expected_identity']['wilayah'],
            'edition' => $observation->edition, 'timezone' => KontrakCuaca::ZONE,
            'anchor' => $past['product']['anchor'], 'target' => $past['product']['target'],
            'cutoff' => $past['product']['cutoff'], 'proposed_issuance' => $past['product']['proposed_issuance'],
            'formula_version' => KalkulatorFdi::VERSION, 'operational_ready' => false,
            'products' => ['observation' => $past['product'], 'forecast' => $future['product']],
            'observed' => $observed, 'bridge' => $bridge, 'horizons' => $horizons,
        ];
    }

    private static function step(KalkulatorCdd $counter, array $validated, string $date): array
    {
        $product = $validated['product'];
        $day = $validated['dependencies'][$date];
        $start = KontrakCuaca::date($date);
        $values = $day['values'];
        $state = $counter->lanjut($date, $values['precipitation_sum'] ?? null);
        $score = KalkulatorFdi::hitung($state['cdd'], $values['relative_humidity_2m_min'] ?? null,
            $values['wind_speed_10m_max'] ?? null);
        $reasons = [...$day['reason_codes'], ...$score['reason_codes']];
        if ($state['cdd'] === null) {
            $reasons[] = $state['cdd_left_censored'] ? 'cdd_left_censored' : 'rain_unavailable';
        }

        return [
            'valid_date' => $date, 'valid_from' => $start->format(DATE_ATOM),
            'valid_until' => $start->modify('+1 day')->format(DATE_ATOM),
            'product_type' => $product['expected_identity']['product_type'],
            'expected_version_id' => $product['expected_identity']['version_id'],
            'validation_status' => $day['invalid_fields'] ? 'invalid' : 'valid',
            'availability_status' => $product['availability_status'],
            'freshness_status' => $product['freshness_status'],
            'inputs' => $values, 'invalid_fields' => $day['invalid_fields'],
            'eligible_for_cdd' => $state['cdd'] !== null,
            'eligible_for_calculation' => $score['fdi'] !== null,
            'reason_codes' => array_values(array_unique($reasons)),
        ] + $state + $score;
    }
}
