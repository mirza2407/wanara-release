<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Throwable;

class RiwayatCuacaController extends Controller
{
    private const VERSION = '6.2.1';

    private const MANIFEST = 'cbc681020636ce482a1e6563175c8b2591dffe5f1cde6db9292355d0743a6c13';

    private const FIELDS = [
        'expected', 'rain_n', 'dry_days', 'dry_share',
        'cdd_n', 'cdd_mean', 'cdd_max', 'cdd15_days',
        'fdi_n', 'fdi_mean', 'fdi_max', 'fdi80_days', 'joint_n', 'joint_days',
    ];

    public function __invoke(Request $request): JsonResponse
    {
        $codes = array_column(config('desa'), 'kode');
        $query = $request->validate([
            'period' => ['sometimes', 'required', 'string', 'not_in:ym:2026-12',
                'regex:/\A(?:all|y:202[0-6]|m:(?:0[1-9]|1[0-2])|ym:202[0-6]-(?:0[1-9]|1[0-2]))\z/'],
            'kode_desa' => ['sometimes', 'required', 'string', Rule::in($codes)],
        ]);
        $period = $query['period'] ?? 'all';
        $headers = ['Cache-Control' => 'no-store'];
        try {
            $data = $this->readPeriod($period, $codes);
        } catch (Throwable) {
            return response()->json(['message' => 'Riwayat cuaca belum tersedia.'], 503, $headers);
        }
        if (isset($query['kode_desa'])) {
            $data = Arr::only($data, [$query['kode_desa']]);
        }

        return response()->json(['version' => self::VERSION, 'period' => $period, 'data' => $data], 200, $headers);
    }

    protected function directory(): string
    {
        return base_path('WANARA-Data/webgis/phase62/v1');
    }

    private function readPeriod(string $period, array $codes): array
    {
        $dir = $this->directory();
        $manifest = file_get_contents($dir.'/manifest.json');
        if (hash('sha256', $manifest) !== self::MANIFEST) {
            throw new \UnexpectedValueException;
        }
        $release = json_decode($manifest, true, flags: JSON_THROW_ON_ERROR);
        $hash = $release['outputs']['webgis/phase62/v1/weather.json'];
        $file = $dir.'/weather.json';
        if ($release['version'] !== self::VERSION || hash_file('sha256', $file) !== $hash) {
            throw new \UnexpectedValueException;
        }

        return Cache::remember('weather-history:'.self::VERSION.':'.$hash.':'.$period, 3600, function () use ($period, $codes, $file, $hash) {
            $bytes = file_get_contents($file);
            if (hash('sha256', $bytes) !== $hash) {
                throw new \UnexpectedValueException;
            }
            $doc = json_decode($bytes, true, flags: JSON_THROW_ON_ERROR);
            $rows = $doc['periods'][$period] ?? [];
            if ($doc['version'] !== self::VERSION || count($rows) !== 30 || array_diff($codes, array_keys($rows))) {
                throw new \UnexpectedValueException;
            }

            return array_map(fn ($row) => Arr::only($row, self::FIELDS), $rows);
        });
    }
}
