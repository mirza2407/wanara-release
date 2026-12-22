<?php

namespace App\Console\Commands;

use App\Models\Zona;
use App\Services\LayananCuacaOpenMeteo;
use App\Services\Risiko\GerbangCuaca;
use Illuminate\Console\Command;

class SinkronCuacaCommand extends Command
{
    /**
     * Nama dan tanda tangan perintah konsol.
     *
     * @var string
     */
    protected $signature = 'pyroguard:sinkron-cuaca {--zona= : Kode desa DS-…}';

    /**
     * Deskripsi perintah konsol.
     *
     * @var string
     */
    protected $description = 'Sinkronkan data cuaca Open-Meteo dan kalkulasi risiko kebakaran kawasan Bromo';

    /**
     * Jalankan perintah konsol.
     */
    public function handle(): int
    {
        if (! GerbangCuaca::regresi()) {
            $this->error('Sinkronisasi ditahan. Bukti versi dan kesiapan operasional belum tersedia.');

            return self::FAILURE;
        }
        $layananCuaca = app(LayananCuacaOpenMeteo::class);
        $kodeZona = $this->option('zona');

        $this->info('Memulai sinkronisasi cuaca Open-Meteo Kawasan Bromo...');

        if ($kodeZona) {
            $zona = Zona::desa()->where('kode', strtoupper($kodeZona))->first();

            if (! $zona) {
                $this->error("Zona dengan kode '{$kodeZona}' tidak ditemukan.");

                return self::FAILURE;
            }

            $this->line("Menghubungi Open-Meteo untuk {$zona->nama} ({$zona->kode})...");
            $hasil = $layananCuaca->sinkronCuacaZona($zona);

            if ($hasil['sukses']) {
                $this->info("✓ {$hasil['pesan']}");
            } else {
                $this->warn("⚠ {$hasil['pesan']}");
            }

            return self::SUCCESS;
        }

        $zonas = Zona::desa()->orderBy('kode')->get();
        $this->info("Ditemukan {$zonas->count()} zona pemantauan.");

        $bar = $this->output->createProgressBar($zonas->count());
        $bar->start();

        $ringkasan = [];
        foreach ($zonas as $zona) {
            $hasil = $layananCuaca->sinkronCuacaZona($zona);
            $ringkasan[] = [
                'Kode' => $zona->kode,
                'Nama' => $zona->nama,
                'Status' => $hasil['sukses'] ? 'Sukses' : 'Gagal (Data Cache)',
                'Kesegaran' => $hasil['status_kesegaran'],
                'Keterangan' => $hasil['pesan'],
            ];
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->table(['Kode', 'Nama', 'Status', 'Kesegaran', 'Keterangan'], $ringkasan);
        $this->info('Sinkronisasi cuaca dan kalkulasi risiko selesai.');

        return self::SUCCESS;
    }
}
