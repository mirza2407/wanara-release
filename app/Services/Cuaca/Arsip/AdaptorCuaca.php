<?php

declare(strict_types=1);

namespace App\Services\Cuaca\Arsip;

use App\Services\Cuaca\KontrakCuaca;

interface AdaptorCuaca
{
    /**
     * Trusted adapter, never bind request JSON here. The fixture body contains ONLY
     * daily and daily_units. Source evidence is supplied separately from that body.
     * Null means no source response. There is no historical/backdating API.
     *
     * @return array{body:string,sha256:string,metadata:array,corrects:?string}|null
     */
    public function ambil(KontrakCuaca $contract): ?array;
}
