<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditProvenance extends Command
{
    protected $signature = 'wanara:audit-data
        {--dry-run : Hanya membaca, juga berlaku jika opsi ini tidak diberikan}
        {--detail : Tampilkan ID internal dan alasan, tanpa kontak, foto, atau isi laporan}';

    protected $description = 'Periksa provenance data lama tanpa mengubah database';

    // Bidang yang dibaca dibatasi untuk menghindari pengambilan informasi kontak.
    private const FIELDS = [
        'cuaca_harian' => 'zona_id sumber tanggal arah_angin created_at updated_at',
        'prakiraan_risiko' => 'zona_id sumber hari_tanpa_hujan indeks_bahaya_api kecepatan_angin_kmj dihitung_pada created_at',
        'status_siaga' => 'sumber status catatan_persetujuan disetujui_oleh',
        'titik_panas' => 'sumber latitude longitude kecerahan sumber_satelit',
        'laporan_asap' => 'sumber nomor_tiket latitude longitude jenis_temuan',
        'sumber_air' => 'nama jenis latitude longitude sumber_data tanggal_verifikasi',
        'log_siaran' => 'adalah_simulasi kanal jenis_siaran judul_pesan jumlah_penerima',
    ];

    // CDD, FDI dan angin dari CuacaDanRisikoSeeder lama. Tidak cukup sebagai bukti tunggal.
    private const KALIBRASI = [
        'BRM-01' => [8, 48, 18.0], 'BRM-02' => [6, 40, 16.0],
        'BRM-03' => [12, 63, 22.0], 'BRM-04' => [19, 86, 28.0],
        'BRM-05' => [4, 31, 14.0], 'BRM-06' => [2, 20, 10.0],
    ];

    private const TITIK_CONTOH = [
        'titik_panas' => [
            '-7.972000,112.966000' => ['FIRMS VIIRS', 348.5],
            '-7.968000,112.961000' => ['FIRMS MODIS', 325.2],
            '-7.941000,112.950000' => ['FIRMS MODIS', 312.0],
        ],
        'laporan_asap' => [
            '-7.969500,112.963200' => ['#LP-0231', 'asap_tebal'],
            '-7.943000,112.951000' => ['#LP-0232', 'asap_tipis'],
        ],
        'sumber_air' => [
            '-7.965000,112.968000' => ['Embung Savana Blok Jemplang', 'embung'],
            '-7.921000,112.960000' => ['Sumber Mata Air Banyu Biru Cemoro Lawang', 'sumber_air'],
            '-7.898000,112.935000' => ['Pos Pantau & Embung Wonokitri', 'pos_jaga'],
            '-7.940000,112.952000' => ['Titik Kumpul Lapangan Pura Poten', 'titik_kumpul'],
            '-7.987000,112.906000' => ['Pos Logistik Pemadam Desa Ngadas', 'pos_jaga'],
            '-8.010000,112.947000' => ['Danau Alami Ranu Pani & Pos SAR', 'sumber_air'],
        ],
    ];

    public function handle(): int
    {
        $this->info('DRY-RUN · Hanya baca. Kecocokan seeder adalah indikasi, bukan bukti pasti.');
        $zona = Schema::hasTable('zona') ? DB::table('zona')->pluck('kode', 'id')->all() : [];
        $batch = [];
        $ringkasan = [];
        $lengkap = true;

        // Query langsung agar global scope operasional tidak menyembunyikan data demo.
        foreach (['prakiraan_risiko', 'cuaca_harian', 'status_siaga', 'titik_panas', 'laporan_asap', 'sumber_air', 'log_siaran'] as $tabel) {
            $kolom = Schema::getColumnListing($tabel);
            $wajib = array_diff(explode(' ', self::FIELDS[$tabel]), ['sumber_data', 'tanggal_verifikasi']);
            if (! in_array('id', $kolom, true) || array_diff($wajib, $kolom)) {
                $this->warn("$tabel tidak tersedia atau skema belum lengkap. Periksa manual.");
                $lengkap = false;

                continue;
            }

            $fields = array_intersect(explode(' ', 'id '.self::FIELDS[$tabel]), $kolom);
            $jumlah = ['simulasi' => 0, 'indikasi' => 0, 'tercatat' => 0, 'manual' => 0];
            foreach (DB::table($tabel)->select(array_values($fields))->lazyById(500) as $row) {
                [$kelas, $alasan] = $this->periksa($tabel, $row, $zona, $batch);
                $jumlah[$kelas]++;
                if ($this->option('detail')) {
                    $this->line("{$tabel} #{$row->id} · {$kelas} · {$alasan}");
                }
            }
            $ringkasan[] = [$tabel, array_sum($jumlah), ...array_values($jumlah)];
        }

        $this->table(['Tabel', 'Total', 'Simulasi', 'Indikasi', 'Tercatat', 'Manual'], $ringkasan);
        $this->line('Tinjau Indikasi (pola seeder) dan Manual (asal belum terbukti). Tercatat berarti ada sumber dan tanggal verifikasi, bukan validasi independen.');
        $this->line('Tidak ada perubahan data.');

        return $lengkap ? self::SUCCESS : self::FAILURE;
    }

    private function periksa(string $tabel, object $r, array $zona, array &$batch): array
    {
        if (($r->sumber ?? '') === 'demo' || ($r->adalah_simulasi ?? false)
            || str_starts_with($r->nomor_tiket ?? '', 'LP-DEMO-')
            || str_starts_with($r->judul_pesan ?? '', '[SIMULASI]')
            || str_starts_with($r->nama ?? '', '(Contoh)')
            || strtolower(trim($r->sumber_data ?? '')) === 'contoh') {
            return ['simulasi', 'penanda demo atau contoh eksplisit'];
        }

        if ($tabel === 'prakiraan_risiko') {
            $pola = self::KALIBRASI[$zona[$r->zona_id] ?? ''] ?? null;
            if ($pola === [(int) $r->hari_tanpa_hujan, (int) $r->indeks_bahaya_api, (float) $r->kecepatan_angin_kmj]
                && str_ends_with((string) $r->dihitung_pada, '07:00:00')
                && $r->created_at && substr($r->created_at, 0, 10) === substr($r->dihitung_pada, 0, 10)) {
                $batch[$r->zona_id][] = strtotime($r->created_at);

                return ['indikasi', 'kode BRM, CDD, FDI, angin dan jam kalkulasi cocok dengan kalibrasi'];
            }
        }

        if ($tabel === 'cuaca_harian' && $r->arah_angin === 'Tenggara' && $r->created_at && $r->created_at === $r->updated_at) {
            foreach ($batch[$r->zona_id] ?? [] as $waktu) {
                $hari = strtotime(substr($r->tanggal, 0, 10));
                if (abs($waktu - strtotime($r->created_at)) <= 5 && $hari <= $waktu && $hari > $waktu - 30 * 86400) {
                    return ['indikasi', 'satu zona, arah dan rentang 30 hari, dibuat dalam 5 detik dari kalibrasi'];
                }
            }
        }

        if (isset(self::TITIK_CONTOH[$tabel])) {
            $kunci = sprintf('%.6F,%.6F', $r->latitude, $r->longitude);
            $nilai = match ($tabel) {
                'titik_panas' => [$r->sumber_satelit, (float) $r->kecerahan],
                'laporan_asap' => [$r->nomor_tiket, $r->jenis_temuan],
                'sumber_air' => [$r->nama, $r->jenis],
            };
            if ((self::TITIK_CONTOH[$tabel][$kunci] ?? null) === $nilai) {
                return ['indikasi', 'koordinat dan dua atribut cocok dengan LogistikDanLaporanSeeder'];
            }
        }

        if ($tabel === 'status_siaga' && $r->status === 'SIAGA_OTOMATIS' && ! $r->disetujui_oleh
            && $r->catatan_persetujuan === 'Pemicu otomatis mesin risiko: CDD 19 hari dan FDI 86 melampaui batas ambang bahaya savana.') {
            return ['indikasi', 'status dan catatan kalibrasi identik dengan seeder'];
        }

        if ($tabel === 'log_siaran' && in_array([$r->jenis_siaran, $r->kanal, $r->judul_pesan, (int) $r->jumlah_penerima], [
            ['waspada', 'telegram_publik', 'WASPADA — Savana & Jemplang (BRM-04)', 342],
            ['siaga_1', 'grup_petugas', 'SIAGA 1 — Savana & Jemplang (BRM-04)', 24],
        ], true)) {
            return ['indikasi', 'jenis, kanal, judul dan jumlah penerima cocok dengan seeder'];
        }

        if ($tabel === 'sumber_air' && filled($r->sumber_data ?? null)
            && filled($r->tanggal_verifikasi ?? null) && $r->tanggal_verifikasi <= now('Asia/Jakarta')->toDateString()) {
            return ['tercatat', 'sumber dan tanggal verifikasi tersedia'];
        }

        return ['manual', 'label saja tidak membuktikan asal data'];
    }
}
