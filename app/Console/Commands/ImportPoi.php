<?php

namespace App\Console\Commands;

use App\Services\ImportPoiWisata;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use InvalidArgumentException;
use JsonException;

class ImportPoi extends Command
{
    protected $signature = 'wanara:import-poi {--dry-run : Periksa tanpa menulis} {--file= : Berkas GeoJSON lokal}';

    protected $description = 'Validasi dan tambahkan titik wisata WANARA tanpa menimpa keputusan admin';

    public function handle(ImportPoiWisata $importer): int
    {
        $file = $this->option('file') ?? storage_path('app/datasets/POI_Wisata_Wanara.geojson');
        $simulasi = (bool) $this->option('dry-run');
        $path = realpath($file);
        if (! $path || ! is_file($path) || ! is_readable($path) || ($isi = file_get_contents($path)) === false) {
            $this->error('Berkas GeoJSON lokal tidak dapat dibaca.');

            return self::FAILURE;
        }
        try {
            $r = $importer->jalankan($isi, $simulasi);
        } catch (InvalidArgumentException|JsonException $e) {
            $this->error('Berkas ditolak. '.$e->getMessage());
            $this->line('Valid 0 · Bermasalah 1 berkas · Ditambahkan 0 · Tetap 0');

            return self::FAILURE;
        } catch (QueryException $e) {
            $this->error('Transaksi gagal. Periksa koneksi, migrasi dan konflik data, lalu ulangi dry-run. SQLSTATE '.$e->getCode());

            return self::FAILURE;
        }
        foreach ($r['masalah'] as $n => $alasan) {
            $this->error("Fitur $n — ".implode(', ', $alasan));
        }
        $this->line(($simulasi ? 'DRY-RUN · ' : '')."Valid {$r['valid']} · Bermasalah ".count($r['masalah'])." · Baru {$r['baru']} · Ditambahkan {$r['ditambahkan']} · Tetap {$r['tetap']}");
        if ($r['masalah']) {
            $this->error('Seluruh impor dibatalkan.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
