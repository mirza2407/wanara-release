<?php

namespace App\Services;

final class Haversine
{
    private const RADIUS_BUMI_M = 6371000;

    /** Jarak lingkaran besar tanpa memperhitungkan medan atau jaringan jalan. */
    public static function meter(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;
        $a = max(0.0, min(1.0, $a));

        return self::RADIUS_BUMI_M * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
