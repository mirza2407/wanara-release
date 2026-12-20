<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Zona;
use Illuminate\Http\JsonResponse;

class DatasetGeospasialController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'sukses', 'data' => ['sumber' => 'SIMULASI'],
            'tautan' => ['geojson' => route('api.dataset.batas'), 'wilayah' => null],
        ]);
    }

    public function wilayah(): JsonResponse
    {
        abort(404);
    }

    public function batas(): JsonResponse
    {
        $features = Zona::desa()->where('sumber_geografi', 'SIMULASI')->get()->map(fn (Zona $zona) => [
            'type' => 'Feature', 'properties' => ['sumber' => 'SIMULASI'], 'geometry' => $zona->poligon_geojson,
        ]);

        return response()->json(['type' => 'FeatureCollection', 'features' => $features]);
    }
}
