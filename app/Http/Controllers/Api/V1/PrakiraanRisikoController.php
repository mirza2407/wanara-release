<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Zona;
use App\Services\InformasiRisiko;
use App\Services\Risiko\GerbangCuaca;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Controller Prakiraan Risiko Kebakaran Zona Bromo
 * Mengembalikan kontrak JSON persis sesuai spesifikasi §16.2 design.md.
 */
class PrakiraanRisikoController extends Controller
{
    /**
     * Dapatkan detail prakiraan risiko kebakaran untuk satu zona.
     *
     * Endpoint: GET /api/v1/forecast/risk-zone?zone=DS-BB43FC4335E5
     */
    public function show(Request $request, GerbangCuaca $layananCuaca): JsonResponse
    {
        $kodeZona = $request->validate(['zone' => 'required|string|max:16'])['zone'];

        $zona = Zona::where('kode', strtoupper($kodeZona))
            ->with(['risikoTerbaru'])
            ->first();

        if (! $zona) {
            return response()->json([
                'pesan' => "Zona dengan kode '{$kodeZona}' tidak ditemukan.",
            ], 404);
        }

        $risiko = $zona->risikoTerbaru;

        $cuaca = $layananCuaca->cekKesegaranData($zona);
        $dinamis = InformasiRisiko::dinamis($zona, $cuaca);
        if (! GerbangCuaca::regresi() || ($zona->jenis_wilayah === 'desa' && ! $dinamis['tersedia'])) {
            return response()->json(GerbangCuaca::tertahan() + ['zone_id' => $zona->kode, 'name' => $zona->nama, 'jenis_wilayah' => $zona->jenis_wilayah, 'risk_category' => $dinamis['kategori'], 'risiko_dinamis' => $dinamis, 'data_state' => 'unavailable', 'computed_at' => null, 'consecutive_dry_days' => null,
                'projection' => ['h24' => null, 'h48' => null, 'h72' => null], 'fire_danger_index' => null,
                'factor_contribution' => ['cdd' => null, 'humidity' => null, 'wind' => null],
                'peak_risk_window' => null, 'wind' => ['speed_kmh' => null, 'from' => null],
                'alert_status' => $zona->siagaAktif?->status, 'kesegaran_data' => $cuaca]);
        }
        if (! $risiko) {
            return response()->json([
                'pesan' => "Data kalkulasi risiko untuk zona '{$zona->kode}' belum tersedia.",
            ], 404);
        }

        // Kontrak Data Mengikat §16.2 design.md
        return response()->json([
            'zone_id' => $zona->kode,
            'name' => $zona->nama, 'jenis_wilayah' => $zona->jenis_wilayah, 'risiko_dinamis' => $zona->jenis_wilayah === 'desa' ? $dinamis : null,
            'consecutive_dry_days' => (int) $risiko->hari_tanpa_hujan,
            'projection' => [
                'h24' => (int) $risiko->proyeksi_cdd_24j,
                'h48' => (int) $risiko->proyeksi_cdd_48j,
                'h72' => (int) $risiko->proyeksi_cdd_72j,
            ],
            'fire_danger_index' => (int) $risiko->indeks_bahaya_api,
            'risk_category' => $zona->jenis_wilayah === 'desa' ? $dinamis['kategori'] : $risiko->kategori_risiko,
            'factor_contribution' => [
                'cdd' => (int) round($risiko->poin_cdd),
                'humidity' => (int) round($risiko->poin_kelembapan),
                'wind' => (int) round($risiko->poin_angin),
            ],
            'peak_risk_window' => $risiko->jam_rentan,
            'wind' => [
                'speed_kmh' => (int) round($risiko->kecepatan_angin_kmj),
                'from' => $risiko->arah_angin,
            ],
            'alert_status' => $risiko->status_siaga,
            'data_state' => $zona->jenis_wilayah === 'legacy' ? 'legacy' : ($risiko->status_data === 'aktual' ? 'actual' : 'forecast'),
            'computed_at' => $risiko->dihitung_pada?->toIso8601String(),
            'kesegaran_data' => $cuaca,
        ]);
    }
}
