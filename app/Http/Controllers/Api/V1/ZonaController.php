<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Zona;
use App\Services\InformasiRisiko;
use App\Services\PeringatanPublik;
use App\Services\Risiko\GerbangCuaca;
use Illuminate\Http\JsonResponse;

class ZonaController extends Controller
{
    /**
     * Dapatkan daftar seluruh zona pemantauan Bromo beserta status risiko dan poligon GeoJSON.
     *
     * Endpoint: GET /api/v1/zones
     */
    public function index(GerbangCuaca $layananCuaca): JsonResponse
    {
        if (request('layer') === 'peringatan') {
            $desa = Zona::desa()->with('siagaAktif')->get(['id', 'kode']);

            return response()->json(PeringatanPublik::ringkas($desa))->header('Cache-Control', 'no-store');
        }

        $zonas = Zona::where('jenis_wilayah', request('layer') === 'legacy' ? 'legacy' : 'desa')->with(['risikoTerbaru', 'siagaAktif', 'cuacaHarian' => fn ($q) => $q->where('sumber', 'aktual')->latest('tanggal')->limit(30)])->orderBy('kode')->get();

        $data = $zonas->map(function (Zona $zona) use ($layananCuaca) {
            $risiko = $zona->risikoTerbaru;
            $kesegaran = $layananCuaca->cekKesegaranData($zona);
            $dinamis = InformasiRisiko::dinamis($zona, $kesegaran);
            if (! $dinamis['tersedia'] || $zona->jenis_wilayah !== 'desa') {
                $risiko = null;
            }

            return [
                'weather_gate' => GerbangCuaca::tertahan(),
                'id' => $zona->id,
                'kode' => $zona->kode,
                'nama' => $zona->nama, 'jenis_wilayah' => $zona->jenis_wilayah, 'kabupaten' => $zona->kabupaten, 'kecamatan' => $zona->kecamatan,
                'kerawanan_historis' => InformasiRisiko::historis($zona), 'risiko_dinamis' => $zona->jenis_wilayah === 'desa' ? $dinamis : null,
                'deskripsi_lokasi' => $zona->deskripsi_lokasi,
                'jenis_lahan' => $zona->jenis_lahan,
                'akses_wisata' => $zona->akses_wisata,
                'titik_tengah' => [
                    'lat' => $zona->titik_tengah_lat,
                    'lng' => $zona->titik_tengah_lng,
                ],
                'poligon_geojson' => $zona->poligon_geojson,
                'data_analisis' => $zona->data_analisis,
                'kelas' => $zona->data_analisis['Kelas'] ?? null,
                'label' => $zona->data_analisis['Label'] ?? $zona->nama,
                'status_peringatan' => $zona->siagaAktif?->status,
                'risiko' => $risiko ? [
                    'cdd' => $risiko->hari_tanpa_hujan,
                    'proyeksi' => [
                        'h24' => $risiko->proyeksi_cdd_24j,
                        'h48' => $risiko->proyeksi_cdd_48j,
                        'h72' => $risiko->proyeksi_cdd_72j,
                    ],
                    'fdi' => $risiko->indeks_bahaya_api,
                    'kategori' => $dinamis['kategori'],
                    'status_siaga' => $risiko->status_siaga,
                    'jam_rentan' => $risiko->jam_rentan,
                    'kecepatan_angin_kmj' => (float) $risiko->kecepatan_angin_kmj,
                    'arah_angin' => $risiko->arah_angin,
                    'dihitung_pada' => $risiko->dihitung_pada?->toIso8601String(),
                ] : null,
                'kesegaran_data' => $kesegaran,
            ];
        });

        return response()->json([
            'status' => 'sukses',
            'total' => $data->count(),
            'data' => $data,
        ]);
    }

    /**
     * Dapatkan detail satu zona beserta riwayat cuaca tren.
     *
     * Endpoint: GET /api/v1/zones/{kode}
     */
    public function show(string $kode, GerbangCuaca $layananCuaca): JsonResponse
    {
        $zona = Zona::where('kode', strtoupper($kode))
            ->when(ctype_digit($kode), fn ($q) => $q->orWhere('id', $kode))
            ->with(['risikoTerbaru', 'siagaAktif', 'sumberAir', 'cuacaHarian' => function ($q) {
                $q->where('sumber', 'aktual')->orderBy('tanggal', 'desc')->take(30);
            }])
            ->first();

        if (! $zona) {
            return response()->json([
                'pesan' => "Zona '{$kode}' tidak ditemukan.",
            ], 404);
        }

        $zona->kerawanan_historis = InformasiRisiko::historis($zona);
        $zona->risiko_dinamis = $zona->jenis_wilayah === 'desa' ? InformasiRisiko::dinamis($zona, $layananCuaca->cekKesegaranData($zona)) : null;
        $zona->weather_gate = GerbangCuaca::tertahan();
        $zona->status_peringatan = $zona->siagaAktif?->status;
        $zona->unsetRelation('risikoTerbaru')->unsetRelation('cuacaHarian')->unsetRelation('siagaAktif');

        return response()->json([
            'status' => 'sukses',
            'data' => $zona,
            'kesegaran_data' => $layananCuaca->cekKesegaranData($zona),
        ]);
    }
}
