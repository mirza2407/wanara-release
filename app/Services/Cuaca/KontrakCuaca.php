<?php

declare(strict_types=1);

namespace App\Services\Cuaca;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/** Trusted request for one village, product version and contiguous daily window. */
final readonly class KontrakCuaca
{
    public const string ZONE = 'Asia/Jakarta';

    public DateTimeImmutable $cutoff;

    public DateTimeImmutable $issuance;

    public DateTimeImmutable $anchor;

    public DateTimeImmutable $target;

    public DateTimeImmutable $start;

    public DateTimeImmutable $endExclusive;

    public function __construct(
        public string $edition,
        public string $kodeDesa,
        public string $gridId,
        public string $source,
        public string $model,
        public string $productType,
        public string $firstDate,
        public string $lastDate,
        public ?int $maxAgeSeconds = null,
        public bool $requirePublication = true,
    ) {
        $day = self::date($edition);
        $start = self::date($firstDate);
        $end = self::date($lastDate);
        if (! $day || ! $start || ! $end || $end < $start || $maxAgeSeconds < 0
            || ! in_array($productType, ['observation', 'forecast'], true)
            || ($productType === 'observation' ? $end >= $day : $start < $day)) {
            throw new InvalidArgumentException('Invalid edition, product, date window or freshness policy.');
        }
        foreach ([$source, $model, $gridId] as $identity) {
            if (trim($identity) === '' || in_array(strtolower(trim($identity)), ['unknown', 'unspecified'], true)) {
                throw new InvalidArgumentException('Expected source, model and grid must be known.');
            }
        }

        $this->cutoff = $day->setTime(17, 0);
        $this->issuance = $day->setTime(18, 0);
        $this->anchor = $day->modify('-1 day');
        $this->target = $day->modify('+1 day');
        $this->start = $start;
        $this->endExclusive = $end->modify('+1 day');
    }

    public static function date(mixed $value): ?DateTimeImmutable
    {
        if (! is_string($value) || ! preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value)
            || str_starts_with($value, '0000-')) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone(self::ZONE));

        return $date && $date->format('Y-m-d') === $value ? $date : null;
    }

    public function dates(): array
    {
        $dates = [];
        for ($d = $this->start; $d < $this->endExclusive; $d = $d->modify('+1 day')) {
            $dates[] = $d->format('Y-m-d');
        }

        return $dates;
    }
}
