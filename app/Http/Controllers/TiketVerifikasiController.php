<?php

namespace App\Http\Controllers;

use App\Models\LaporanAsap;
use App\Models\LogSiaran;
use App\Services\AntreanLaporan;
use App\Services\Haversine;
use App\Services\LayananLaporan;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TiketVerifikasiController extends Controller
{
    /**
     * Tampilkan antrean tiket verifikasi petugas lapangan TNBTS (§6.9 & §7.7 design.md).
     */
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'lat' => 'nullable|required_with:lng|numeric|between:-90,90',
            'lng' => 'nullable|required_with:lat|numeric|between:-180,180',
            'tiket' => 'nullable|string|max:80',
        ]);
        $tikets = AntreanLaporan::cari($request)->get();
        if (isset($filter['lat'], $filter['lng'])) {
            foreach ($tikets as $tiket) {
                $tiket->jarak_km = $this->hitungJarakHaversine($filter['lat'], $filter['lng'], $tiket->latitude, $tiket->longitude);
            }
            $tikets = $tikets->sortBy('jarak_km')->values();
        }
        $tiketAktif = $request->filled('tiket')
            ? $tikets->firstWhere('nomor_tiket', $filter['tiket'])
            : $tikets->first();
        $tiketAktif?->load(['zona.siagaAktif', 'wisata:id,kode,nama', 'verifikator:id,nama', 'tiketInduk:id,nomor_tiket']);
        $tiketLainAktif = $tiketAktif && ! $tiketAktif->hasil_verifikasi
            ? LaporanAsap::where('status_tiket', '!=', 'selesai')->whereKeyNot($tiketAktif->id)
                ->with('zona:id,nama')->latest('id')->get(['id', 'nomor_tiket', 'jenis_temuan', 'zona_id'])
            : collect();

        return view('petugas.index', compact('tikets', 'tiketAktif', 'tiketLainAktif'));
    }

    /**
     * Ubah status tiket menjadi 'menuju_lokasi' (§7.7).
     */
    public function menujuLokasi(Request $request, LaporanAsap $laporan, LayananLaporan $layananLaporan): RedirectResponse
    {
        $this->transisi($request, $laporan, $layananLaporan, 'menuju_lokasi');

        return redirect()->route('petugas.index', ['tiket' => $laporan->nomor_tiket])
            ->with('pesan', "Status diperbarui: Regu menuju lokasi laporan {$laporan->nomor_tiket}.");
    }

    /**
     * Proses hasil verifikasi lapangan 3 tombol (§6.9 & §7.7).
     */
    public function verifikasi(Request $request, LaporanAsap $laporan, LayananLaporan $layananLaporan): RedirectResponse
    {
        $validated = $request->validate([
            'hasil_verifikasi' => ['required', 'in:api_nyata,bukan_api,ganda'],
            'tiket_induk_id' => ['nullable', 'required_if:hasil_verifikasi,ganda', 'integer', 'exists:laporan_asap,id'],
            'foto_verifikasi' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'foto_verifikasi.mimes' => 'Gunakan JPG, PNG atau WebP. HEIC belum didukung.',
            'foto_verifikasi.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        DB::transaction(function () use ($request, $laporan, $validated, $layananLaporan) {
            $laporan = $this->bacaUlang($request, $laporan);
            $layananLaporan->verifikasiLaporan($laporan, $validated, auth()->id());

            // Catatan simulasi dalam transaksi yang sama, tanpa pengiriman.
            if ($validated['hasil_verifikasi'] === 'api_nyata') {
                LogSiaran::create([
                    'jenis_siaran' => 'titik_api',
                    'zona_id' => $laporan->zona_id,
                    'kanal' => 'grup_petugas',
                    'judul_pesan' => "TITIK API TERVERIFIKASI — {$laporan->label_lokasi}",
                    'isi_pesan' => "Asap terverifikasi pada koordinat {$laporan->latitude}, {$laporan->longitude}. Warga dan wisatawan dalam radius 3 km diimbau menjauh.",
                    'disetujui_oleh' => auth()->id(),
                    'jumlah_penerima' => 0,
                    'adalah_simulasi' => true,
                    'dikirim_pada' => Carbon::now(),
                ]);
            }

        });

        $pesanHasil = match ($validated['hasil_verifikasi']) {
            'api_nyata' => "Tiket {$laporan->nomor_tiket} diverifikasi sebagai API NYATA. Hasil dicatat untuk ditindaklanjuti.",
            'bukan_api' => "Tiket {$laporan->nomor_tiket} ditandai BUKAN API. Laporan ditutup tanpa siaran.",
            'ganda' => "Tiket {$laporan->nomor_tiket} digabungkan ke tiket induk.",
            default => 'Verifikasi berhasil disimpan.',
        };

        return redirect()->route('petugas.index', ['tiket' => $laporan->nomor_tiket])
            ->with('pesan', $pesanHasil);
    }

    /**
     * Tandai penanganan api di lapangan (Terverifikasi -> Ditangani -> Selesai).
     */
    public function tandaiDitangani(Request $request, LaporanAsap $laporan, LayananLaporan $layananLaporan): RedirectResponse
    {
        $statusBaru = $request->input('status_asal') === 'ditangani' ? 'selesai' : 'ditangani';
        $this->transisi($request, $laporan, $layananLaporan, $statusBaru);

        return redirect()->route('petugas.index', ['tiket' => $laporan->nomor_tiket])
            ->with('pesan', "Status tiket {$laporan->nomor_tiket} kini: ".strtoupper($statusBaru));
    }

    private function bacaUlang(Request $request, LaporanAsap $laporan): LaporanAsap
    {
        $terkini = LaporanAsap::lockForUpdate()->findOrFail($laporan->id);
        $user = $request->user()->fresh();
        abort_unless($user?->isPetugas() || $user?->isAdmin(), 403);
        abort_if($request->has('status_asal') && $request->input('status_asal') !== $terkini->status_tiket, 409, 'Status berubah. Buka kembali tiket.');

        return $terkini;
    }

    private function transisi(Request $request, LaporanAsap $laporan, LayananLaporan $layanan, string $tujuan): void
    {
        DB::transaction(function () use ($request, $laporan, $layanan, $tujuan) {
            $tiket = $this->bacaUlang($request, $laporan);
            $diizinkan = match ($tujuan) {
                'menuju_lokasi' => in_array($tiket->status_tiket, AntreanLaporan::PERLU, true) && ! $tiket->hasil_verifikasi,
                'ditangani' => $tiket->status_tiket === 'terverifikasi' && $tiket->hasil_verifikasi === 'api_nyata',
                'selesai' => $tiket->status_tiket === 'ditangani' && $tiket->hasil_verifikasi === 'api_nyata',
                default => false,
            };
            abort_unless($diizinkan, 409, 'Periksa kembali status tiket.');
            $layanan->perbaruiStatusTiket($tiket, $tujuan);
        });
    }

    /**
     * Hitung jarak garis lurus bola bumi (Haversine formula) dalam kilometer.
     */
    protected function hitungJarakHaversine(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        return round(Haversine::meter($lat1, $lon1, $lat2, $lon2) / 1000, 1);
    }
}
