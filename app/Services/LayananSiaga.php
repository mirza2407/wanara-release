<?php

namespace App\Services;

use App\Models\LogSiaran;
use App\Models\PrakiraanRisiko;
use App\Models\StatusSiaga;
use App\Models\Zona;
use App\Services\Risiko\GerbangCuaca;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Layanan Otoritas Persetujuan & Pencabutan Status Siaga 1 oleh Admin BPBD
 * Mengimplementasikan alur dua langkah & jejak audit sesuai §6.10 & §7.8 design.md.
 */
class LayananSiaga
{
    /**
     * Proses persetujuan atau pencabutan status siaga satu zona.
     *
     * @param  string  $aksi  'setujui' | 'cabut'
     */
    public function prosesStatusSiaga(Zona $zona, string $aksi, ?string $catatan = null, ?int $adminId = null): StatusSiaga
    {
        abort_unless(! session('mode_demo') && auth()->user()?->isAdmin(), 403);
        abort_unless(in_array($aksi, ['setujui', 'cabut'], true), 422);
        abort_if($zona->jenis_wilayah !== 'desa' && ($aksi !== 'cabut' || $zona->siagaAktif?->status !== 'SIAGA_1'), 422, 'Zona legacy diarsipkan.');
        abort_if($aksi === 'setujui' && ! GerbangCuaca::regresi(), 409, 'Persetujuan resmi ditahan. Bukti operasional belum tersedia.');

        return DB::transaction(function () use ($zona, $aksi, $catatan) {
            $locked = Zona::lockForUpdate()->findOrFail($zona->id);
            abort_unless(auth()->user()->fresh()?->isAdmin(), 403);
            if ($aksi === 'cabut') {
                abort_unless($locked->siagaAktif?->status === 'SIAGA_1', 409, 'Tidak ada peringatan aktif.');
            }

            return $this->catat($locked, $aksi, $catatan, auth()->id());
        });
    }

    private function catat(Zona $zona, string $aksi, ?string $catatan, int $adminId): StatusSiaga
    {
        $now = Carbon::now();

        if ($aksi === 'setujui') {
            $status = StatusSiaga::create([
                'zona_id' => $zona->id,
                'status' => 'SIAGA_1',
                'disetujui_oleh' => $adminId,
                'catatan_persetujuan' => $catatan ?? "Siaga 1 disetujui otoritas BPBD untuk kawasan {$zona->nama}.",
                'disetujui_pada' => $now,
                'sumber' => 'aktual',
            ]);

            // Sinkronkan ke prakiraan_risiko zona
            PrakiraanRisiko::where('zona_id', $zona->id)
                ->where('sumber', 'aktual')
                ->update(['status_siaga' => 'SIAGA_1']);

            // Catat log siaran resmi (§14.1 design.md)
            $risiko = $zona->risikoTerbaru;
            $cdd = $risiko?->hari_tanpa_hujan ?? '—';
            $fdi = $risiko?->indeks_bahaya_api ?? '—';
            $angin = $risiko?->kecepatan_angin_kmj ?? '—';

            $pesanSiaga = "SIAGA 1 — {$zona->nama} ({$zona->kode})\n"
                ."Hari ke-{$cdd} tanpa hujan. FDI {$fdi}/100. Angin {$angin} km/j.\n"
                ."Dilarang keras membuat api terbuka sampai status dicabut.\n"
                ."Siapkan masker dan ketahui jalur keluar.\n"
                .'Darurat: 112 · Info: '.config('app.url');

            LogSiaran::create([
                'jenis_siaran' => 'siaga_1',
                'zona_id' => $zona->id,
                'kanal' => 'telegram_publik',
                'judul_pesan' => "SIAGA 1 — {$zona->nama} ({$zona->kode})",
                'isi_pesan' => $pesanSiaga,
                'disetujui_oleh' => $adminId,
                'jumlah_penerima' => 0,
                'adalah_simulasi' => true,
                'dikirim_pada' => $now,
            ]);

            return $status;
        }

        // Aksi 'cabut' status siaga
        $status = StatusSiaga::create([
            'zona_id' => $zona->id,
            'status' => 'DICABUT',
            'dicabut_oleh' => $adminId,
            'catatan_persetujuan' => $catatan ?? "Status Siaga 1 resmi dicabut untuk kawasan {$zona->nama}.",
            'dicabut_pada' => $now,
            'sumber' => 'aktual',
        ]);

        PrakiraanRisiko::where('zona_id', $zona->id)
            ->where('sumber', 'aktual')
            ->update(['status_siaga' => 'DICABUT']);

        $pesanCabut = "SIAGA 1 DICABUT — {$zona->nama}\n"
            ."Status dicabut oleh admin.\n"
            ."Tetap jaga kebersihan lahan dan jangan membakar sampah.\n"
            .'Darurat: 112 · Pantau: '.config('app.url');

        LogSiaran::create([
            'jenis_siaran' => 'pencabutan',
            'zona_id' => $zona->id,
            'kanal' => 'telegram_publik',
            'judul_pesan' => "SIAGA 1 DICABUT — {$zona->nama}",
            'isi_pesan' => $pesanCabut,
            'disetujui_oleh' => $adminId,
            'jumlah_penerima' => 0,
            'adalah_simulasi' => true,
            'dikirim_pada' => $now,
        ]);

        return $status;
    }
}
