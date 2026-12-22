<?php

namespace App\Console\Commands;

use App\Services\ImporWilayah;
use Illuminate\Console\Command;

class ImportDatasetDesa extends Command
{
    protected $signature = 'app:import-dataset-desa {--file=} {--dry-run}';

    protected $description = 'Validasi dan impor 30 desa WANARA secara atomik';

    protected bool $wisata = false;

    public function handle(ImporWilayah $impor): int
    {
        $nama = $this->wisata ? 'Zona_Wisata_Wanara.geojson' : 'Desa_PyroGuard_Skor.geojson';
        $path = $this->option('file') ?: storage_path('app/datasets/'.$nama);
        $periksa = $this->option('dry-run');
        if ($periksa) {
            $this->line('DRY-RUN · tanpa perubahan');
        }
        try {
            $r = $impor->proses($path, $this->wisata, $periksa);
            foreach ($r['masalah'] as $pesan) {
                $this->warn($pesan);
            }
            $this->info(sprintf('Valid %d | Duplikat %d | Masalah %d | Disimpan %d | Tetap %d', $r['valid'], $r['duplikat'], count($r['masalah']), $r['disimpan'], $r['tetap']));
            $this->line('SHA-256 '.$r['versi']);

            return $r['masalah'] ? self::FAILURE : self::SUCCESS;
        } catch (\JsonException|\InvalidArgumentException $e) {
            $this->error('Impor dibatalkan. Disimpan 0. '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
