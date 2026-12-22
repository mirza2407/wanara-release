<?php

namespace App\Services;

use App\Models\LaporanAsap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class AntreanLaporan
{
    public const STATUS = [
        'baru' => 'Baru', 'ditugaskan' => 'Ditugaskan', 'menuju_lokasi' => 'Menuju lokasi',
        'terverifikasi' => 'Terverifikasi', 'ditangani' => 'Ditangani', 'selesai' => 'Selesai',
    ];

    public const PERLU = ['baru', 'ditugaskan'];

    public const AKTIF = ['menuju_lokasi', 'terverifikasi', 'ditangani'];

    public static function cari(Request $request): Builder
    {
        $filter = $request->validate([
            'q' => 'nullable|string|max:80',
            'status' => ['nullable', Rule::in(['semua', 'perlu', 'aktif', ...array_keys(self::STATUS)])],
            'urut' => 'nullable|in:terbaru,terlama,prioritas',
        ]);
        $query = LaporanAsap::with('zona:id,kode,nama');
        $status = $filter['status'] ?? 'semua';
        match ($status) {
            'perlu' => $query->whereIn('status_tiket', self::PERLU),
            'aktif' => $query->whereIn('status_tiket', self::AKTIF),
            'semua' => null,
            default => $query->where('status_tiket', $status),
        };
        if ($request->filled('q')) {
            $kata = '%'.str_replace(' ', '%', $filter['q']).'%';
            $acuan = [];
            foreach (app(KatalogAcuan::class)->daftar() as $id => $desa) {
                $nama = implode(' ', [$desa['nama'], $desa['alias'] ?? '', $desa['kecamatan'], $desa['kabupaten'], $id]);
                if (stripos($nama, trim($filter['q'])) !== false) {
                    $acuan[] = KatalogAcuan::PREFIX.$id;
                }
            }
            $query->where(fn ($q) => $q->where('nomor_tiket', 'like', $kata)
                ->orWhereIn('status_lokasi', $acuan)
                ->orWhere('jenis_temuan', 'like', $kata)
                ->orWhereHas('zona', fn ($z) => $z->where('nama', 'like', $kata)));
        }

        $urutan = $filter['urut'] ?? ($request->routeIs('petugas.index') ? 'prioritas' : 'terbaru');
        if ($urutan === 'prioritas') {
            $query->orderByRaw("case when status_tiket in ('baru', 'ditugaskan') then 0 when status_tiket = 'selesai' then 2 else 1 end");
        }
        $arah = ($filter['urut'] ?? null) === 'terlama' ? 'asc' : 'desc';

        return $query->orderBy('created_at', $arah)->orderBy('id', $arah);
    }
}
