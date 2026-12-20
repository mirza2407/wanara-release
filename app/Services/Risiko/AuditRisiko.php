<?php

declare(strict_types=1);

namespace App\Services\Risiko;

use App\Services\Cuaca\Arsip\AdaptorCuaca;
use App\Services\Cuaca\Arsip\ArsipCuaca;
use App\Services\Cuaca\Arsip\DokumenCuaca;
use App\Services\Cuaca\Arsip\PemilihVersiCuaca;
use App\Services\Cuaca\KetersediaanCuaca;
use App\Services\Cuaca\KontrakCuaca;
use App\Services\Cuaca\ValidatorInputCuaca;
use ReflectionClass;
use RuntimeException;

final readonly class AuditRisiko
{
    public function __construct(private ArsipCuaca $archive) {}

    private static function versions(): array
    {
        $hashes = [];
        foreach ([self::class, KalkulatorCdd::class, KalkulatorFdi::class, MesinPrakiraanRisiko::class,
            KontrakCuaca::class, ValidatorInputCuaca::class, KetersediaanCuaca::class, AdaptorCuaca::class,
            ArsipCuaca::class, DokumenCuaca::class, PemilihVersiCuaca::class] as $class) {
            $hashes[$class] = hash_file('sha256', (new ReflectionClass($class))->getFileName());
        }

        return [
            'formula' => KalkulatorFdi::VERSION, 'implementation' => '4-A.3.1', 'php' => PHP_VERSION,
            'validation' => '4-A.2-dependencies', 'freshness' => '4-A.1-origin-age',
            'selection' => '4-A.3-no-fallback', 'source_sha256' => $hashes,
            'registry_sha256' => hash_file('sha256', dirname(__DIR__, 3).'/config/desa.php'),
        ];
    }

    public function hitung(KontrakCuaca $observation, KontrakCuaca $forecast): array
    {
        return $this->archive->transaction(function () use ($observation, $forecast) {
            $selector = new PemilihVersiCuaca($this->archive);
            $contracts = ['observation' => DokumenCuaca::policy($observation), 'forecast' => DokumenCuaca::policy($forecast)];
            $selection = ['observation' => $selector->pilih($observation), 'forecast' => $selector->pilih($forecast)];
            $result = $this->calculate($contracts, $selection);
            $now = $this->archive->clock->now();
            if ($now < $observation->cutoff || $now > $observation->issuance) {
                throw new RuntimeException('Calculation outside edition window.');
            }
            $record = [
                'id' => bin2hex(random_bytes(16)), 'calculated_at' => DokumenCuaca::utc($now),
                'versions' => self::versions(), 'contracts' => $contracts, 'selection' => $selection,
                'result' => $result, 'result_sha256' => DokumenCuaca::hash($result),
            ];
            $this->archive->catat($record);

            return $record;
        });
    }

    private function calculate(array $contracts, array $selection): array
    {
        $args = [];
        foreach (['observation', 'forecast'] as $type) {
            $contract = new KontrakCuaca(...$contracts[$type]);
            $pin = $selection[$type]['selected'];
            $input = [];
            if ($pin !== null) {
                $snapshot = $this->archive->snapshot($pin['snapshot_id']);
                if (DokumenCuaca::hash($snapshot) !== $pin['snapshot_sha256'] || $snapshot['sha256'] !== $pin['sha256']
                    || $snapshot['input']['version_id'] !== $pin['version_id']
                    || DokumenCuaca::window(new KontrakCuaca(...$snapshot['policy'])) !== DokumenCuaca::window($contract)) {
                    throw new RuntimeException('Calculation input mismatch.');
                }
                $input = $snapshot['input'];
            }
            // An empty envelope makes 4-A.2 emit explicit gaps. Never fabricate weather or version evidence.
            array_push($args, $contract, $pin['version_id'] ?? 'no-selection', $input);
        }
        $result = (new MesinPrakiraanRisiko($this->archive->validator))->hitung(...$args);
        foreach ($selection as $type => $decision) {
            $result['products'][$type]['selection_status'] = $decision['status'];
            if ($decision['selected'] === null) {
                $result['products'][$type]['expected_identity']['version_id'] = null;
                $result['products'][$type]['reason_codes'][] = $decision['status'];
            }
        }
        foreach (['observed', 'bridge', 'D+1', 'D+2', 'D+3'] as $key) {
            $decision = $selection[$key === 'observed' ? 'observation' : 'forecast'];
            if ($decision['selected'] === null) {
                if (isset($result['horizons'][$key])) {
                    $result['horizons'][$key]['expected_version_id'] = null;
                    $result['horizons'][$key]['reason_codes'][] = $decision['status'];
                } else {
                    $result[$key]['expected_version_id'] = null;
                    $result[$key]['reason_codes'][] = $decision['status'];
                }
            }
        }

        return $result;
    }

    public function replay(string $id): array
    {
        return $this->archive->transaction(function () use ($id) {
            $original = $this->archive->kalkulasi($id);
            if ($original['versions'] !== self::versions()) {
                throw new RuntimeException('Required implementation or policy unavailable.');
            }
            $result = $this->calculate($original['contracts'], $original['selection']);
            $hash = DokumenCuaca::hash($result);
            if ($original['result_sha256'] !== $hash || $original['result'] !== $result) {
                throw new RuntimeException('Replay mismatch.');
            }
            $now = $this->archive->now();
            if ($now < $original['calculated_at']) {
                throw new RuntimeException('Replay precedes calculation.');
            }
            $this->archive->catatReplay($id, $now, $hash);

            return [
                'calculation_id' => $id, 'calculated_at' => $original['calculated_at'], 'replayed_at' => $now,
                'result' => $result, 'result_sha256' => $hash, 'mode' => 'replay',
            ];
        });
    }
}
