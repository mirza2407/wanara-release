<?php

declare(strict_types=1);

namespace App\Services\Risiko\Simulasi;

use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;

/** Offline channel simulator. Provider acceptance and delivery are never inferred from a queue entry. */
final class OutboxLatihan
{
    public static function record(int $id, int $attempt, string $status, ?string $reason = null): void
    {
        DB::table('risk_exercise_events')->insert([
            'message' => $id, 'attempt' => $attempt, 'status' => $status,
            'reason' => $reason, 'recorded_at' => now()->toAtomString(),
        ]);
    }

    public function proses(int $id, int $expectedAttempts, bool $simulateFailure = false): string
    {
        LatihanRisiko::authorize();

        return DB::transaction(function () use ($id, $expectedAttempts, $simulateFailure) {
            $claimed = DB::table('risk_exercise_outbox')->where('id', $id)
                ->where('attempts', $expectedAttempts)->whereIn('status', ['queued', 'failed'])
                ->update(['status' => 'checking']);
            $message = DB::table('risk_exercise_outbox')->find($id);
            abort_unless($message, 404);
            if (! $claimed) {
                return $message->status;
            }
            $row = DB::table('risk_exercises')->find($message->exercise);
            $allowed = $row && $row->state === 'simulation_approved' && $row->role === 'admin'
                && Pengguna::find($row->reviewer)?->isAdmin();
            $reason = $allowed ? LatihanRisiko::masalah($row) : 'authority_changed';
            $status = (match (true) {
                $reason !== null => StatusKanal::Withheld,
                $simulateFailure => StatusKanal::Failed,
                default => StatusKanal::Simulation,
            })->value;
            $attempt = $expectedAttempts + 1;
            DB::table('risk_exercise_outbox')->where('id', $id)->update(['status' => $status, 'attempts' => $attempt]);
            self::record($id, $attempt, $status, $reason);

            return $status;
        });
    }
}
