<?php

declare(strict_types=1);

namespace App\Services\Risiko;

use App\Services\Cuaca\KontrakCuaca;
use DateTimeImmutable;
use InvalidArgumentException;

/** One chronological series per instance. Only a wet day establishes an exact count. */
final class KalkulatorCdd
{
    private ?DateTimeImmutable $previous = null;

    private ?int $lower = null;

    private bool $exact = false;

    public static function kategori(int $cdd): string
    {
        return match (true) {
            $cdd < 0 => throw new InvalidArgumentException('Negative CDD.'),
            $cdd <= 7 => 'AMAN',
            $cdd <= 14 => 'WASPADA',
            default => 'BAHAYA',
        };
    }

    public function lanjut(string $date, int|float|null $rain): array
    {
        $day = KontrakCuaca::date($date);
        if (! $day || ($this->previous && $day <= $this->previous)
            || ($rain !== null && (! is_finite($rain) || $rain < 0))) {
            throw new InvalidArgumentException('Expected increasing dates and valid rain or an explicit gap.');
        }
        if ($rain === null) {
            $this->lower = null;
            $this->exact = false;
        } elseif ($rain >= 1) {
            $this->lower = 0;
            $this->exact = true;
        } elseif (! $this->previous || $day != $this->previous->modify('+1 day') || $this->lower === null) {
            $this->lower = 1;
            $this->exact = false;
        } else {
            $this->lower++;
        }
        $this->previous = $day;
        $cdd = $this->exact ? $this->lower : null;

        return [
            'cdd' => $cdd,
            'cdd_lower_bound' => $this->lower,
            'cdd_left_censored' => $this->lower === null ? null : ! $this->exact,
            'cdd_category' => $cdd === null ? null : self::kategori($cdd),
        ];
    }
}
