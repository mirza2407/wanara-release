<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PoiWisata;
use App\Models\Zona;
use App\Models\ZonaWisata;
use App\Services\Geometri;
use App\Services\IdentifikasiLokasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LokasiController extends Controller
{
    public function identifikasi(Request $request, IdentifikasiLokasi $lokasi): JsonResponse
    {
        // POST baca-saja, tanpa sesi. Jangan menaruh posisi pengunjung pada URL.
        $input = Validator::make($request->json()->all(), [
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'akurasi_gps' => 'nullable|numeric|between:0,999999.99',
        ])->validate();
        if ($request->json('peta') === 'acuan') {
            $acuan = app(\App\Services\KatalogAcuan::class)->cari($input['latitude'], $input['longitude']);

            return response()->json(['data' => $acuan])->header('Cache-Control', 'no-store, private');
        }
        $hasil = $lokasi->cari($input['latitude'], $input['longitude'], $input['akurasi_gps'] ?? null);

        return response()->json(['status' => 'sukses', 'data' => $hasil])->header('Cache-Control', 'no-store, private');
    }

    public function poi(): JsonResponse
    {
        if (! PoiWisata::tersedia()) {
            return response()->json(['pesan' => 'Data titik wisata belum tersedia.'], 503)
                ->header('Cache-Control', 'no-store');
        }
        $batas = Zona::desa()->get(['kode', 'poligon_geojson'])->pluck('poligon_geojson', 'kode')->all();
        $fitur = PoiWisata::tampil()->get()->map(fn (PoiWisata $p) => [
            'type' => 'Feature',
            'geometry' => ['type' => 'Point', 'coordinates' => [$p->longitude, $p->latitude]],
            'properties' => $p->informasiPublik() + $p->only(['deskripsi', 'latitude', 'longitude']) + [
                'kode_desa' => $this->desaTitik($p, $batas),
            ],
        ]);

        return response()->json([
            'type' => 'FeatureCollection', 'features' => $fitur,
            'pesan' => $fitur->isEmpty() ? 'Belum ada POI wisata yang dipublikasikan.' : null,
            'atribusi' => '© OpenStreetMap contributors (ODbL)',
        ])->header('Content-Type', 'application/geo+json')->header('Cache-Control', 'no-store');
    }

    // Hanya untuk pembeda nama di hasil pencarian. Pilihan diperiksa lagi lewat identifikasi.
    private function desaTitik(PoiWisata $poi, array $batas): ?string
    {
        $desa = null;
        foreach ($batas as $kode => $poligon) {
            if (! is_array($poligon)) {
                return null;
            }
            $posisi = Geometri::posisi([$poi->longitude, $poi->latitude], $poligon)['posisi'];
            if ($posisi === 'batas' || ($posisi === 'dalam' && $desa !== null)) {
                return null;
            }
            if ($posisi === 'dalam') {
                $desa = $kode;
            }
        }

        return $desa;
    }

    public function wisata(): JsonResponse
    {
        $fitur = [];
        foreach (ZonaWisata::where('aktif', true)->whereNotNull('poligon_geojson')->with('desa:id,kode')->orderBy('kode')->get() as $w) {
            $g = $w->geometriLayak();
            if (! $g) {
                continue;
            }
            $fitur[] = ['type' => 'Feature', 'geometry' => $g, 'properties' => $w->only(['kode', 'nama', 'deskripsi', 'sumber_geografi', 'versi_dataset', 'status_verifikasi']) + [
                'label' => $w->status_verifikasi === 'terverifikasi' ? 'Terverifikasi' : 'Belum diverifikasi',
                'desa' => $w->desa->pluck('kode')->sort()->values(), 'diperbarui_pada' => $w->updated_at?->toIso8601String()]];
        }

        return response()->json(['type' => 'FeatureCollection', 'features' => $fitur, 'pesan' => $fitur ? null : 'Zona wisata belum tersedia.'])
            ->header('Content-Type', 'application/geo+json')->header('Cache-Control', 'no-store');
    }
}
