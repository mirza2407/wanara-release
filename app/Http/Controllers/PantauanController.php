<?php

namespace App\Http\Controllers;

use App\Models\SumberAir;
use App\Models\TitikPanas;
use App\Models\Zona;
use App\Services\InformasiRisiko;
use App\Services\PeringatanPublik;
use App\Services\Risiko\GerbangCuaca;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;

class PantauanController extends Controller
{
    public function beranda(): View
    {
        $peringatan = Zona::desa()->with('siagaAktif')->get(['id', 'nama', 'kode'])
            ->filter(fn (Zona $desa) => $desa->siagaAktif?->status === 'SIAGA_1');

        return view('beranda', compact('peringatan'));
    }

    /**
     * Tampilkan halaman utama Pantauan Risiko Kawasan Bromo (§7.1 design.md).
     */
    public function __invoke(GerbangCuaca $layananCuaca): View
    {
        // The geographic catalogue never queries exercise zones or tickets.
        if (request()->query('mode') !== 'latihan') {
            return view('pantauan.jelajah', ['katalog' => true]);
        }

        // Only the training view may load simulated zones.
        $zonas = Zona::desa()->with([
            'risikoTerbaru',
            'siagaAktif',
            'sumberAir',
            'cuacaHarian' => fn ($q) => $q->where('sumber', 'aktual')->orderBy('tanggal', 'desc')->take(30),
        ])->withCount([
            // Ringkasan desa saja. Koordinat pelapor dan isi tiket tetap privat.
            'laporanAsap as jumlah_api_terverifikasi' => fn ($q) => $q
                ->where('hasil_verifikasi', 'api_nyata')->whereIn('status_tiket', ['terverifikasi', 'ditangani'])
                ->where('diverifikasi_pada', '>=', now()->subHours(72))->where('lokasi_tidak_pasti', false),
        ])->get();

        $peringatan = PeringatanPublik::ringkas($zonas);
        foreach ($zonas as $desa) {
            $desa->setAttribute('kesegaran_data', $layananCuaca->cekKesegaranData($desa));
            $desa->setAttribute('kerawanan_historis', InformasiRisiko::historis($desa));
            $desa->setAttribute('risiko_dinamis', InformasiRisiko::dinamis($desa, $desa->kesegaran_data));
            $desa->siagaAktif?->setVisible(['status']);
            $desa->unsetRelation('cuacaHarian')->unsetRelation('risikoTerbaru');
        }
        // Hanya kalkulasi mutakhir dan peringatan resmi yang menentukan prioritas.
        $zonasUrut = $zonas->sortByDesc(fn (Zona $d) => ($d->siagaAktif?->status === 'SIAGA_1' ? 1000 : 0) + ($d->risiko_dinamis['fdi'] ?? -1))->values();
        $zonaTertinggi = $zonasUrut->first(fn ($d) => $d->risiko_dinamis['tersedia'] || $d->siagaAktif?->status === 'SIAGA_1');
        $desaCuaca = $zonasUrut->first(fn ($desa) => in_array($desa->kesegaran_data['status'], ['segar', 'perhatian'], true))
            ?? $zonasUrut->first(fn ($desa) => $desa->kesegaran_data['status'] !== 'tidak_tersedia');
        $kesegaran = $desaCuaca?->kesegaran_data ?? $layananCuaca->cekKesegaranData(null);

        // 3. Titik panas satelit FIRMS (72 jam terakhir)
        $batasWaktu = Carbon::now()->subHours(72);
        $hotspots = TitikPanas::with('zona:id,kode,nama')
            ->where('terdeteksi_pada', '>=', $batasWaktu)
            ->orderBy('terdeteksi_pada', 'desc')
            ->get();

        // 5. Sumber air & titik kumpul
        $sumberAirs = SumberAir::with('zona:id,kode,nama')->get();

        return view('pantauan.index', [
            'zonas' => $zonasUrut,
            'peringatan' => $peringatan,
            'zonaTertinggi' => $zonaTertinggi,
            'kesegaran' => $kesegaran,
            'desaCuaca' => $desaCuaca,
            'hotspots' => $hotspots,
            'sumberAirs' => $sumberAirs,
        ]);
    }
}
