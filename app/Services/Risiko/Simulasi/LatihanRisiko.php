<?php

declare(strict_types=1);

namespace App\Services\Risiko\Simulasi;

use App\Services\Cuaca\Arsip\DokumenCuaca;
use App\Services\Cuaca\Arsip\PemilihVersiCuaca;
use App\Services\Cuaca\KontrakCuaca;
use App\Services\Risiko\AuditRisiko;
use App\Services\Risiko\GerbangCuaca;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/** Controlled demo only. No real publication path exists in this service. */
final class LatihanRisiko
{
    public static function authorize(): int
    {
        abort_unless(app()->environment('testing') && config('app.env') === 'testing'
            && ! GerbangCuaca::regresi() && session('mode_demo') === true
            && config('database.default') === 'sqlite' && ! config('database.connections.sqlite.url'), 403);
        $file = DB::connection()->getPdo()->query('PRAGMA database_list')->fetch(\PDO::FETCH_ASSOC)['file'];
        abort_unless($file === '' || (realpath(dirname($file)) === realpath(sys_get_temp_dir())
            && preg_match('/^wanara-[a-f0-9-]{36}\.sqlite$/D', basename($file))), 403);
        $user = auth()->user()?->fresh();
        abort_unless($user?->isAdmin(), 403);

        return $user->id;
    }

    public function mulai(bool $gap = false): array
    {
        self::authorize();
        $started = now()->getTimestamp();
        $clock = new JamSimulasi(new DateTimeImmutable('2024-03-01T16:30:00+07:00'));
        $store = new ArsipLatihan(bin2hex(random_bytes(16)), $clock, true);
        $obs = ProdukLatihan::kontrak(false);
        $fc = ProdukLatihan::kontrak(true);
        foreach ([$obs, $fc] as $contract) {
            $store->capture($contract, new ProdukLatihan($gap), $contract->productType);
            $pin = (new PemilihVersiCuaca($store->archive))->pilih($contract)['selected'];
            if (! $pin || ! $store->visible($pin, $contract)) {
                throw new RuntimeException('Snapshot not visible at cutoff.');
            }
        }
        $clock->instant = JamSimulasi::aksi($started)->now();
        $record = (new AuditRisiko($store->archive))->hitung($obs, $fc);
        $basis = self::basis($record);
        $r = $record['result'];
        $reviewable = $r['horizons']['D+1']['numeric_rule_met'] === true
            && $record['selection']['forecast']['status'] === 'fresh'
            && $record['selection']['observation']['status'] === 'fresh';
        DB::table('risk_exercises')->insert([
            'id' => $record['id'], 'archive_key' => $store->key, 'started' => $started,
            'village' => $r['kode_desa'], 'checksum' => $record['result_sha256'],
            'basis' => DokumenCuaca::json($basis), 'state' => $reviewable ? 'pending' : 'withheld',
            'reason' => $reviewable ? null : 'incomplete_or_below_rule',
        ]);

        return [
            'simulation' => true, 'label' => 'SIMULASI · DATA UJI', 'basis' => $basis,
            'calculation_id' => $record['id'], 'checksum' => $record['result_sha256'],
            'calculated_at' => $record['calculated_at'], 'reviewable' => $reviewable,
            'official_alert' => null, 'dispatch' => 'withheld',
        ] + $r;
    }

    private static function basis(array $record): array
    {
        $r = $record['result'];
        $target = $r['horizons']['D+1'];

        return [
            'kind' => 'weather_simulation', 'calculation_id' => $record['id'], 'checksum' => $record['result_sha256'],
            'village' => $r['kode_desa'], 'edition' => $r['edition'], 'cutoff' => $r['cutoff'],
            'horizon' => 'D+1', 'valid_from' => $target['valid_from'], 'valid_until' => $target['valid_until'],
            'formula' => $r['formula_version'], 'versions' => array_map(fn ($choice) => $choice['selected'], $record['selection']),
        ];
    }

    /** Recheck the original decision AND the current archive. Never recalculate a replacement silently. */
    public static function masalah(object $row): ?string
    {
        try {
            $clock = JamSimulasi::aksi((int) $row->started);
            $store = new ArsipLatihan($row->archive_key, $clock);
            $original = $store->archive->kalkulasi($row->id);
            $result = (new AuditRisiko($store->archive))->replay($row->id)['result'];
            if ($result['operational_ready'] !== false || $result['kode_desa'] !== $row->village
                || $original['result_sha256'] !== $row->checksum || DokumenCuaca::json(self::basis($original)) !== $row->basis
                || $result['horizons']['D+1']['numeric_rule_met'] !== true) {
                return 'basis_changed';
            }
            if ($clock->now() > new DateTimeImmutable($result['proposed_issuance'])) {
                return 'expired';
            }
            foreach ($original['contracts'] as $type => $policy) {
                $contract = new KontrakCuaca(...$policy);
                $current = (new PemilihVersiCuaca($store->archive))->pilih($contract);
                if ($current !== $original['selection'][$type] || $current['status'] !== 'fresh'
                    || ! $store->visible($current['selected'], $contract)) {
                    return 'review_required';
                }
                $time = $result['products'][$type]['timestamps'][$type === 'forecast' ? 'forecast_initialized_at' : 'observation_time'];
                if ($contract->maxAgeSeconds === null || $clock->now() > (new DateTimeImmutable($time))->modify("+{$contract->maxAgeSeconds} seconds")) {
                    return 'stale';
                }
            }

            return null;
        } catch (Throwable) {
            return 'archive_unavailable';
        }
    }

    public function setujui(string $id, string $village, string $checksum): array
    {
        self::authorize();

        return DB::transaction(function () use ($id, $village, $checksum) {
            // Conditional write is the SQLite serialization point, even without SELECT FOR UPDATE.
            $changed = DB::table('risk_exercises')->where(['id' => $id, 'village' => $village,
                'checksum' => $checksum, 'state' => 'pending'])->update(['state' => 'checking']);
            abort_unless($changed === 1, 409, 'Tinjau ulang kalkulasi.');
            $row = DB::table('risk_exercises')->find($id);
            $reason = self::masalah($row);
            $reviewer = self::authorize();
            $state = $reason ? 'withheld' : 'simulation_approved';
            DB::table('risk_exercises')->where('id', $id)->update([
                'state' => $state, 'reason' => $reason, 'reviewer' => $reviewer, 'role' => 'admin',
                'decided_at' => now()->toAtomString(),
            ]);
            if (! $reason) {
                foreach (['telegram', 'web_push'] as $channel) {
                    $message = DB::table('risk_exercise_outbox')->insertGetId([
                        'exercise' => $id, 'channel' => $channel, 'status' => StatusKanal::Queued->value,
                    ]);
                    OutboxLatihan::record($message, 0, StatusKanal::Queued->value);
                }
            }

            return ['simulation' => true, 'operational_ready' => false, 'state' => $state,
                'reason' => $reason, 'calculation_id' => $id, 'official_alert' => null];
        });
    }
}
