<?php

declare(strict_types=1);

namespace App\Services\Cuaca\Arsip;

use App\Services\Cuaca\KontrakCuaca;
use DateTimeImmutable;
use RuntimeException;

final readonly class PemilihVersiCuaca
{
    public function __construct(private ArsipCuaca $archive) {}

    /** Reconstruct from the current archive. Original decision replay never calls this method. */
    public function pilih(KontrakCuaca $contract): array
    {
        DokumenCuaca::policy($contract);
        $cutoff = DokumenCuaca::utc($contract->cutoff);
        $origin = $contract->productType === 'forecast' ? 'forecast_initialized_at' : 'observation_time';
        $candidates = $ranked = $superseded = [];
        $lastSuccess = $failure = $failureStatus = null;
        $latest = 'missing';
        foreach ($this->archive->riwayat($contract) as $event) {
            $key = $event['id'];
            $at = $event['recorded_at'];
            $id = $event['snapshot_id'];
            $latest = $event['status'];
            $candidate = [
                'attempt_id' => $key, 'recorded_at' => $at, 'snapshot_id' => $id, 'status' => $latest,
                'version_id' => $event['version'], 'sha256' => $event['content_sha'],
                'reason' => $at > $cutoff ? 'late' : $latest,
            ];
            if ($id === null) {
                if ($at <= $cutoff) {
                    $failure = $at;
                    $failureStatus = $latest === 'source_unavailable' ? $latest : 'invalid';
                }
                $candidates[$key] = $candidate;

                continue;
            }
            $snapshot = $this->archive->snapshot($id);
            $input = $snapshot['input'];
            if (DokumenCuaca::window(new KontrakCuaca(...$snapshot['policy'])) !== DokumenCuaca::window($contract)
                || $at !== $input['ready_at'] || $event['version'] !== $input['version_id']
                || $event['content_sha'] !== $snapshot['sha256']) {
                throw new RuntimeException('Attempt identity mismatch.');
            }
            $version = $input['version_id'];
            $checked = $this->archive->validator->periksaDependensi($contract, $version, $input);
            $report = $checked['product'];
            $status = ArsipCuaca::status($checked);
            $candidate['version_id'] = $version;
            $candidate['status'] = $candidate['reason'] = $status;
            $candidate += [
                'snapshot_sha256' => DokumenCuaca::hash($snapshot),
                'corrects' => $snapshot['corrects'], 'reason_codes' => $report['reason_codes'],
                'availability' => $report['availability_status'], 'freshness' => $report['freshness_status'],
            ];
            if ($at > $cutoff || $report['availability_status'] !== 'available') {
                if ($at > $cutoff) {
                    $candidate['reason'] = 'late';
                } else {
                    $failure = $at;
                    $failureStatus = 'invalid';
                }
                $candidates[$key] = $candidate;

                continue;
            }
            if ($event['status'] === 'fresh') {
                $lastSuccess = $at;
            }
            $candidate['rank'] = [
                DokumenCuaca::utc(new DateTimeImmutable($input[$origin])),
                DokumenCuaca::utc(new DateTimeImmutable($input['published_at'])),
            ];
            $candidates[$key] = $candidate;
            if ($snapshot['corrects'] !== null) {
                $superseded[$snapshot['corrects']] = true;
            }
            $ranked[] = $key;
        }

        $eligible = [];
        foreach ($ranked as $key) {
            if (isset($superseded[$candidates[$key]['version_id']])) {
                $candidates[$key]['reason'] = 'superseded';
            } else {
                $eligible[] = $key;
            }
        }
        // Stable tie order is earliest ready time then event key, ONLY for equivalent content.
        usort($eligible, fn ($a, $b) => $candidates[$b]['rank'] <=> $candidates[$a]['rank']);
        $best = $candidates[$eligible[0] ?? ''] ?? null;
        $selected = null;
        $status = $best['status'] ?? ($candidates ? 'late' : 'missing');
        if ($best) {
            foreach ($eligible as $key) {
                $row = $candidates[$key];
                if ($row['rank'] === $best['rank'] && $row['sha256'] !== $best['sha256']) {
                    $status = 'version_conflict';
                }
                // An explicit revalidation of the winning version may recover from a failed attempt.
                if ($failure !== null && $best['recorded_at'] <= $failure && $row['recorded_at'] > $failure
                    && $row['version_id'] === $best['version_id']) {
                    $best = $row;
                }
            }
        }
        if ($failure !== null && (! $best || $failure >= $best['recorded_at'])) {
            $status = $failureStatus;
        } elseif ($best) {
            if (in_array($status, ['fresh', 'partial'], true)) {
                $selected = array_intersect_key($best, array_flip(['snapshot_id', 'version_id', 'sha256', 'snapshot_sha256']));
            }
        }
        foreach ($eligible as $key) {
            $row = $candidates[$key];
            $candidates[$key]['reason'] = match (true) {
                $row['rank'] !== $best['rank'] => 'older_version',
                ! $selected => $status,
                $row['snapshot_id'] === $selected['snapshot_id'] => 'selected',
                default => 'equivalent_content',
            };
        }

        return [
            'status' => $status, 'selected' => $selected, 'candidates' => array_values($candidates),
            'last_success_at' => $lastSuccess, 'latest_attempt_status' => $latest,
            'fallback' => 'none',
        ];
    }
}
