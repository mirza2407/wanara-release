<?php

namespace App\Services;

use App\Models\Zona;
use Illuminate\Support\Collection;

final class PeringatanPublik
{
    // Relasi siagaAktif membaca keputusan aktual terakhir, termasuk pencabutan.
    public static function ringkas(Collection $desa): array
    {
        $kode = array_column(config('desa'), 'kode');
        $data = $desa->mapWithKeys(function (Zona $zona) {
            $keputusan = $zona->siagaAktif;
            $waktu = $keputusan?->status === 'DICABUT' ? $keputusan->dicabut_pada : $keputusan?->disetujui_pada;

            return [$zona->kode => [
                'status' => $keputusan?->status ?? 'NIHIL',
                'revisi' => $keputusan?->id ?? 0,
                'waktu' => $waktu?->toIso8601String(),
            ]];
        });

        return [
            'lengkap' => count($kode) === 30 && $data->count() === 30 && ! array_diff($kode, $data->keys()->all()),
            'diperiksa' => now()->toIso8601String(),
            'desa' => $data,
        ];
    }
}
