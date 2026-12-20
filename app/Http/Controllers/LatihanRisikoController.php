<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Risiko\Simulasi\LatihanRisiko;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class LatihanRisikoController extends Controller
{
    public function mulai(Request $request, LatihanRisiko $service): Response
    {
        $request->validate(['gap' => 'sometimes|boolean']);
        $data = $service->mulai($request->boolean('gap'));

        return $request->is('api/*')
            ? response()->json($data, 201, ['Cache-Control' => 'no-store'])
            : response()->view('demo.risiko', compact('data'), 200, ['Cache-Control' => 'no-store']);
    }

    public function setujui(Request $request, string $id, LatihanRisiko $service): Response
    {
        $v = $request->validate(['kode_desa' => 'required|string|max:16', 'checksum' => 'required|string|size:64']);
        $data = $service->setujui($id, $v['kode_desa'], $v['checksum']);
        $status = $data['state'] === 'withheld' ? 409 : 200;

        return $request->is('api/*')
            ? response()->json($data, $status, ['Cache-Control' => 'no-store'])
            : response()->view('demo.risiko', compact('data'), $status, ['Cache-Control' => 'no-store']);
    }
}
