<?php

namespace App\Http\Controllers;

use App\Models\LogSiaran;
use App\Models\SumberAir;
use App\Models\Zona;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    /**
     * Halaman "Terima peringatan": kondisi kawasan, peringatan resmi terbaru,
     * panduan per desa, tautan Telegram, dan daftar periksa pengunjung.
     */
    public function index(): View
    {
        $desas = Zona::desa()->get()->sortBy(fn ($z) => $z->data_analisis['Label'] ?? $z->nama)->values();
        $titik = SumberAir::all()->groupBy('zona_id');

        $dataDesa = $desas->map(fn (Zona $z) => [
            'kode' => $z->kode,
            'label' => $z->data_analisis['Label'] ?? $z->nama,
            'kecamatan' => $z->data_analisis['Kecamatan'] ?? null,
            'kelas' => $z->kelas_risiko,
            'skor' => $z->data_analisis['Skor_Gabungan'] ?? null,
            'titik' => ($titik[$z->id] ?? collect())->map(fn (SumberAir $t) => [
                'nama' => $t->nama,
                'jenis' => $t->jenis,
                'contoh' => $t->adalah_contoh,
            ])->values(),
        ])->values();

        $hitung = $desas->countBy(fn ($z) => $z->kelas_risiko ?? 'Belum ada');
        $teratas = $desas->sortByDesc(fn ($z) => $z->data_analisis['Skor_Gabungan'] ?? 0)->first();

        // Hanya siaran kanal publik Telegram (bukan grup petugas; Web Push belum aktif).
        // Siaran untuk zona BRM lama (data awal/seeder) tidak ditampilkan agar tidak
        // terbaca sebagai peringatan resmi: hanya siaran kawasan atau untuk desa.
        $siaran = LogSiaran::where('kanal', 'telegram_publik')
            ->where('adalah_simulasi', false)
            ->where(fn ($q) => $q->whereNull('zona_id')->orWhereHas('zona', fn ($z) => $z->desa()))
            ->orderByDesc('dikirim_pada')
            ->limit(5)
            ->get();

        return view('notifikasi.index', [
            'dataDesa' => $dataDesa,
            'hitung' => $hitung,
            'desaTeratas' => $teratas,
            'siaran' => $siaran,
            'botUsername' => ltrim((string) config('services.telegram.bot_username'), '@'),
            'botInteraktif' => (bool) config('services.telegram.bot_interaktif'),
            'kanalUsername' => ltrim((string) config('services.telegram.public_channel_id'), '@'),
        ]);
    }
}
