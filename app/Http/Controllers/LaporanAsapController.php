<?php

namespace App\Http\Controllers;

use App\Models\LaporanAsap;
use App\Models\Zona;
use App\Services\LayananLaporan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LaporanAsapController extends Controller
{
    /**
     * Tampilkan formulir Lapor Asap (§6.8 & §7.3 design.md).
     */
    public function create(Request $request, LayananLaporan $layananLaporan): View
    {
        $zonas = Zona::desa()->select('id', 'kode', 'nama', 'titik_tengah_lat', 'titik_tengah_lng', 'poligon_geojson')->orderBy('nama')->get();

        $batasLaju = $layananLaporan->hitungSisaBatasLaju(
            auth()->id(),
            $request->ip()
        );

        $zonaPilihan = null;
        if ($request->filled('zona')) {
            $zonaPilihan = $zonas->firstWhere('kode', strtoupper($request->query('zona')));
        }

        return view('lapor.index', [
            'statusUrl' => session('status_url'),
            'zonas' => $zonas,
            'batasLaju' => $batasLaju,
            'zonaPilihan' => $zonaPilihan,
        ]);
    }

    /**
     * Simpan laporan asap baru dari warga/wisatawan.
     */
    public function store(Request $request, LayananLaporan $layananLaporan): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'akurasi_gps' => 'nullable|numeric|between:0,999999.99',
            'jenis_temuan' => 'required|in:asap_tipis,asap_tebal,api_terlihat,bekas_terbakar',
            'foto_1' => 'nullable|file|mimes:jpeg,jpg,png,webp|max:5120',
            'foto_2' => 'nullable|file|mimes:jpeg,jpg,png,webp|max:5120',
            'catatan' => 'nullable|string|max:500',
            'zona_id' => 'nullable|exists:zona,id',
        ], [
            'latitude.required' => 'Koordinat lintang lokasi wajib ditentukan.',
            'longitude.required' => 'Koordinat bujur lokasi wajib ditentukan.',
            'jenis_temuan.required' => 'Pilih salah satu jenis temuan asap atau api.',
            'foto_1.max' => 'Ukuran foto maksimal 5 MB.',
            'foto_2.max' => 'Ukuran foto maksimal 5 MB.',
            'foto_1.mimes' => 'Gunakan JPG, PNG atau WebP. HEIC belum didukung.',
            'foto_2.mimes' => 'Gunakan JPG, PNG atau WebP. HEIC belum didukung.',
        ]);

        // Only the interactive form opts into a session-bound receipt.
        // Legacy JSON clients and the normal HTML redirect keep their contract.
        $key = null;
        if ($request->wantsJson() && $request->hasHeader('X-Wanara-Submission')) {
            abort_if(session('mode_demo'), 403);
            $key = $this->kunciBukti($request);
            abort_unless(Cache::add($key, 'pending', 86400), 409);
        }

        try {
            $laporan = $layananLaporan->buatLaporan(
                $validated,
                auth()->id(),
                $request->ip()
            );

            if ($key !== null) {
                Cache::put($key, $laporan->id, 86400);

                return $this->tandaTerima($laporan, 201);
            }

            $laporan->load('zona:id,kode,nama,data_analisis', 'wisata:id,nama,kode')->append('label_lokasi');

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'pesan' => "Tiket {$laporan->nomor_tiket} dibuat.".($laporan->petugas_diberi_tahu ? ' Petugas sudah diberi tahu.' : ' Laporan masuk antrean petugas.'),
                    'data' => $laporan,
                ], 201);
            }

            return redirect()->route('lapor.index')
                ->with('tiket_berhasil', $laporan)
                ->with('status_url', route('lapor.status', $laporan->kode_pantau));
        } catch (ValidationException $e) {
            if ($key !== null) {
                Cache::forget($key);
            }
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                    'errors' => $e->errors(),
                ], 422);
            }

            return back()->withErrors($e->errors())->withInput();
        }
    }

    private function kunciBukti(Request $request): string
    {
        $id = $request->header('X-Wanara-Submission');
        abort_unless(is_string($id) && preg_match('/^[0-9a-f]{32}$/D', $id), 400);

        return 'lapor:'.hash('sha256', $request->session()->getId().'|'.$id);
    }

    public function bukti(Request $request): JsonResponse
    {
        $id = Cache::get($this->kunciBukti($request));
        $laporan = (is_int($id) || (is_string($id) && ctype_digit($id))) ? LaporanAsap::with('zona:id,nama')->find($id) : null;

        // A cache miss cannot establish that no report was committed.
        if (! $laporan) {
            return response()->json(['success' => false], 202, ['Cache-Control' => 'private, no-store']);
        }

        return $this->tandaTerima($laporan, 200);
    }

    private function tandaTerima(LaporanAsap $laporan, int $status): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $laporan->only(['nomor_tiket', 'status_tiket', 'jenis_temuan', 'label_lokasi']),
        ], $status, [
            'Location' => route('lapor.status', $laporan->kode_pantau, false),
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    public function foto(LaporanAsap $laporan, string $urutan)
    {
        $path = $laporan->getAttribute('foto_'.$urutan);
        abort_unless(is_string($path) && preg_match('~^(laporan-privat|laporan)/[a-zA-Z0-9]+\.(jpg|jpeg|png|webp|heic)$~iD', $path), 404);
        $disk = Storage::disk(str_starts_with($path, 'laporan-privat/') ? 'local' : 'public');
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    /**
     * Halaman status publik laporan. Hanya menampilkan status dan desa,
     * tanpa koordinat, foto, atau data pelapor.
     */
    public function status(string $kode)
    {
        $laporan = LaporanAsap::with('zona:id,nama,data_analisis')
            ->where('kode_pantau', $kode)
            ->firstOrFail();

        return response()->view('lapor.status', ['laporan' => $laporan])->withHeaders([
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
