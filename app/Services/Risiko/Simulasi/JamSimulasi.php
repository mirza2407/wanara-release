<?php

declare(strict_types=1);

namespace App\Services\Risiko\Simulasi;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;

/** Scenario time only. After calculation the exercise ages with the server clock. */
final class JamSimulasi implements ClockInterface
{
    public function __construct(public DateTimeImmutable $instant) {}

    public function now(): DateTimeImmutable
    {
        return $this->instant;
    }

    public static function aksi(int $started): self
    {
        $elapsed = now()->getTimestamp() - $started;
        abort_if($elapsed < 0, 409);

        return new self((new DateTimeImmutable('2024-03-01T17:10:00+07:00'))->modify("+$elapsed seconds"));
    }
}
