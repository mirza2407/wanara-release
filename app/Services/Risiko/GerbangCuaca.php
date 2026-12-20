<?php

declare(strict_types=1);

namespace App\Services\Risiko;

use App\Models\Zona;
use App\Services\KesegaranCuaca;

final class GerbangCuaca
{
    /** Only explicit pre-4A regression fixtures may resolve the pinned implementations. */
    public static function regresi(): bool
    {
        if (config('app.env') !== 'testing' || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.url')) {
            return false;
        }
        $database = config('database.connections.sqlite.database');

        return (PHP_SAPI === 'cli' && $database === ':memory:' && app()->bound('wanara.fixture.historis'))
            || (in_array(PHP_SAPI, ['cli', 'cli-server'], true) && defined('WANARA_BROWSER_FIXTURE')
                && preg_match('/^wanara-[a-f0-9-]{36}\.sqlite$/D', basename($database))
                && realpath(dirname($database)) === realpath(sys_get_temp_dir()));
    }

    public function cekKesegaranData(?Zona $zona): array
    {
        if (! $zona || ! self::regresi()) {
            return KesegaranCuaca::kosong();
        }

        return KesegaranCuaca::dariRiwayat($zona->cuacaHarian);
    }

    public static function tertahan(): array
    {
        $day = [
            'valid_date' => null, 'valid_from' => null, 'valid_until' => null,
            'cdd' => null, 'cdd_lower_bound' => null, 'cdd_left_censored' => null,
            'cdd_category' => null, 'fdi' => null, 'components' => null,
            'eligible_for_calculation' => false, 'numeric_rule_met' => null,
            'validation_status' => 'withheld', 'freshness_status' => 'missing',
            'reason_codes' => ['provider_evidence_missing', 'operational_readiness_blocked'],
        ];
        $forecast = ['product_type' => 'forecast'] + $day;

        return [
            'operational_ready' => false, 'simulation' => false, 'calculation_id' => null,
            'edition' => null, 'anchor' => null, 'cutoff' => null, 'target' => null,
            'source' => null, 'snapshot_id' => null, 'version_id' => null,
            'observed' => ['product_type' => 'observation'] + $day, 'bridge' => $forecast,
            'horizons' => array_fill_keys(['D+1', 'D+2', 'D+3'], $forecast),
            'reason_codes' => ['provider_evidence_missing', 'operational_readiness_blocked'],
            'validation_status' => 'withheld', 'freshness_status' => 'missing',
        ];
    }
}
