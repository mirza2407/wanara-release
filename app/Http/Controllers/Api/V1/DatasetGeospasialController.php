<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\LayananDatasetGeospasial;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DatasetGeospasialController extends Controller
{
    public function index(LayananDatasetGeospasial $dataset): JsonResponse
    {
        $tersimpan = $dataset->tersimpan();

        return response()->json([
            'status' => 'sukses',
            // Jangan mengirim ID proyek, URL internal atau koordinat referensi pengguna.
            'data' => \Illuminate\Support\Arr::only($dataset->metadata(), [
                'nama', 'jenis', 'jumlah_fitur', 'crs', 'atribut_sumber', 'atribut_pembaruan',
                'status_verifikasi', 'bukan_batas_tnbts', 'geometri', 'bbox', 'wilayah',
            ]),
            'analisis' => $tersimpan['analisis'] ?? null,
            'tautan' => [
                'geojson' => route('api.dataset.batas'),
                'qgis' => is_file(public_path('data/bromo-qgis-portabel.zip')) ? asset('data/bromo-qgis-portabel.zip') : null,
                'wilayah' => isset($tersimpan['wilayah']) ? route('api.dataset.wilayah') : null,
            ],
        ]);
    }

    public function wilayah(LayananDatasetGeospasial $dataset): JsonResponse
    {
        $tersimpan = $dataset->tersimpan();
        abort_unless(isset($tersimpan['wilayah']), 404, 'Poligon wilayah analisis GEE belum diimpor.');

        return response()->json($tersimpan['wilayah'], headers: ['Content-Type' => 'application/geo+json; charset=UTF-8']);
    }

    public function batas(): BinaryFileResponse
    {
        $file = storage_path('app/private/acuan/bromo-administrasi.geojson');
        abort_unless(is_file($file), 503, 'Batas administrasi belum tersedia.');

        return response()->file($file, [
            'Content-Type' => 'application/geo+json; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
