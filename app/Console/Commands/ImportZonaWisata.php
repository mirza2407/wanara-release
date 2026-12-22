<?php

namespace App\Console\Commands;

class ImportZonaWisata extends ImportDatasetDesa
{
    protected $signature = 'wanara:import-wisata {--file=} {--dry-run}';

    protected $description = 'Impor zona wisata GeoJSON beserta irisan desa';

    protected bool $wisata = true;
}
