<?php

namespace App\Http\Controllers;

use App\Models\LaporanAsap;
use App\Models\LogSiaran;
use App\Models\StatusSiaga;
use App\Models\TitikPanas;
use App\Models\Zona;
use App\Services\AntreanLaporan;
use App\Services\EditorSiaran;
use App\Services\InformasiRisiko;
use App\Services\LayananBotTelegram;
use App\Services\LayananNotifikasiPush;
use App\Services\LayananSiaga;
use App\Services\Risiko\GerbangCuaca;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    /**
     * Layar 1: Tinjauan Prediksi desa Bromo (§7.8 design.md).
     */
    public function tinjauan(Request $request): View
    {
        $hanyaPerluTinjauan = $request->boolean('perlu_tinjauan');

        $zonas = Zona::desa()->with([
            'risikoTerbaru',
            'siagaAktif',
            'sumberAir',
            'cuacaHarian' => fn ($q) => $q->where('sumber', 'aktual')->latest('tanggal')->limit(30),
        ])->get();

        foreach ($zonas as $z) {
            $dinamis = InformasiRisiko::dinamis($z, app(GerbangCuaca::class)->cekKesegaranData($z));
            if (! $dinamis['tersedia']) {
                $z->setRelation('risikoTerbaru', null);
            }
        }
        $jumlahHistoris = $zonas->whereNotNull('kelas_risiko')->count();
        if ($hanyaPerluTinjauan) {
            $zonas = $zonas->filter(function ($z) {
                $r = $z->risikoTerbaru;

                return $r?->status_siaga === 'SIAGA_OTOMATIS' || $r?->kategori_risiko === 'BAHAYA';
            });
        }

        $tertunda = LaporanAsap::whereIn('status_tiket', AntreanLaporan::PERLU);

        return view('admin.tinjauan', [
            'jumlahHistoris' => $jumlahHistoris,
            'perlu' => (clone $tertunda)->count(),
            'laporan' => $tertunda->with('zona:id,nama')->oldest('id')->limit(4)->get(),
            'berjalan' => LaporanAsap::whereIn('status_tiket', AntreanLaporan::AKTIF)->count(),
            'resmi' => Zona::with('siagaAktif')->orderBy('nama')->get()
                ->filter(fn ($z) => $z->siagaAktif?->status === 'SIAGA_1'),
            'anomali' => TitikPanas::whereBetween('terdeteksi_pada', [now()->subDays(7), now()])->count(),
            'zonas' => $zonas,
            'hanyaPerluTinjauan' => $hanyaPerluTinjauan,
        ]);
    }

    /**
     * Layar 2: Persetujuan Status Siaga 1 & ApprovalCard (§6.10 & §7.8).
     */
    public function siaga(LayananBotTelegram $telegram): View
    {
        $zonas = Zona::with(['risikoTerbaru', 'siagaAktif'])->get();
        $aktif = $zonas->filter(fn ($z) => $z->siagaAktif?->status === 'SIAGA_1');

        // Dahulukan peringatan resmi yang bisa dicabut, lalu usulan dengan cuaca mutakhir.
        $zonaSiaga = request()->filled('desa')
            ? $aktif->firstWhere('kode', request('desa'))
            : $aktif->first() ?? $zonas->first(fn ($z) => $z->risikoTerbaru?->status_siaga === 'SIAGA_OTOMATIS' && InformasiRisiko::dinamis($z, app(GerbangCuaca::class)->cekKesegaranData($z))['tersedia']);

        if (! $zonaSiaga) {
            return view('admin.siaga', ['zonaSiaga' => null, 'aktif' => $aktif, 'riwayatSiaga' => StatusSiaga::where('sumber', 'aktual')->with(['zona', 'penyetuju', 'pencabut'])->latest()->limit(10)->get()]);
        }
        if (! InformasiRisiko::dinamis($zonaSiaga, app(GerbangCuaca::class)->cekKesegaranData($zonaSiaga))['tersedia']) {
            $zonaSiaga->setRelation('risikoTerbaru', null);
        }
        // Kumpulkan bukti lapangan untuk ApprovalCard (§6.10)
        $bukti = [
            'titik_panas_7_hari' => TitikPanas::where('zona_id', $zonaSiaga?->id)
                ->whereBetween('terdeteksi_pada', [now()->subDays(7), now()])
                ->count(),
            'laporan_terverifikasi' => LaporanAsap::where('zona_id', $zonaSiaga?->id)
                ->where('hasil_verifikasi', 'api_nyata')
                ->count(),
            'estimasi_penerima' => null,
        ];

        // Format pratinjau pesan baku (§6.11 & §14.1)
        $risiko = $zonaSiaga?->risikoTerbaru;
        $pratinjauPesan = $telegram->formatPesan('siaga_1', $zonaSiaga, [
            'cdd' => $risiko?->hari_tanpa_hujan ?? '—',
            'fdi' => $risiko?->indeks_bahaya_api ?? '—',
            'angin' => $risiko?->kecepatan_angin_kmj ?? '—',
        ]);

        $pratinjauPencabutan = $telegram->formatPesan('pencabutan', $zonaSiaga, [
            'fdi' => null,
        ]);

        // Riwayat audit status siaga 10 terakhir
        $riwayatSiaga = StatusSiaga::where('sumber', 'aktual')->with(['zona', 'penyetuju', 'pencabut'])
            ->latest()
            ->take(10)
            ->get();

        return view('admin.siaga', [
            'zonas' => $zonas,
            'aktif' => $aktif,
            'zonaSiaga' => $zonaSiaga,
            'bukti' => $bukti,
            'pratinjauPesan' => $pratinjauPesan,
            'pratinjauPencabutan' => $pratinjauPencabutan,
            'riwayatSiaga' => $riwayatSiaga,
        ]);
    }

    /**
     * Konfirmasi 2 Langkah: Setujui Status Siaga 1 (§6.10).
     */
    public function setujuiSiaga(
        Request $request,
        Zona $zona,
        LayananSiaga $layananSiaga
    ): RedirectResponse {
        $catatan = $request->validate(['catatan_persetujuan' => 'nullable|string|max:500'])['catatan_persetujuan'] ?? null;

        $layananSiaga->prosesStatusSiaga($zona, 'setujui', $catatan, auth()->id());

        $waktu = Carbon::now()->format('H:i');
        $namaAdmin = auth()->user()->nama;

        return redirect()->route('admin.siaga')->with(
            'pesan',
            "Status SIAGA 1 resmi disetujui oleh {$namaAdmin} pukul {$waktu} WIB. Tidak ada pesan eksternal yang dikirim."
        );
    }

    /**
     * Konfirmasi 2 Langkah: Cabut Status Siaga 1 (§6.10).
     */
    public function cabutSiaga(
        Request $request,
        Zona $zona,
        LayananSiaga $layananSiaga
    ): RedirectResponse {
        $data = $request->validate([
            'catatan_pencabutan' => 'nullable|string|max:500',
            'keputusan_id' => 'sometimes|required|integer|min:1',
        ]);

        DB::transaction(function () use ($data, $zona, $layananSiaga) {
            $wilayah = Zona::lockForUpdate()->findOrFail($zona->id);
            abort_if(isset($data['keputusan_id']) && (int) $data['keputusan_id'] !== $wilayah->siagaAktif?->id,
                409, 'Keputusan berubah. Periksa kembali peringatan.');
            $layananSiaga->prosesStatusSiaga($wilayah, 'cabut', $data['catatan_pencabutan'] ?? null, auth()->id());
        });

        return redirect()->route('admin.siaga')->with(
            'pesan',
            "Status Siaga 1 untuk {$zona->nama} resmi dicabut. Tidak ada pesan eksternal yang dikirim."
        );
    }

    /**
     * Layar 3: Editor Siaran Berbasis Templat (§7.8).
     */
    public function siaran(Request $request, EditorSiaran $editor): View
    {
        return view('admin.siaran', [
            'zonas' => Zona::desa()->orderBy('nama')->get(),
            'format' => EditorSiaran::TEMPLAT,
            'kanal' => EditorSiaran::KANAL,
            'draf' => $editor->draf($request->user()),
        ]);
    }

    private function pesanEditor(Request $request, bool $simulasi): array
    {
        $data = $request->validate([
            'jenis_siaran' => ['required', 'string', Rule::in(array_keys(EditorSiaran::TEMPLAT))],
            'zona_id' => ['present', 'nullable', 'integer', 'exists:zona,id,jenis_wilayah,desa'],
            'kanal' => ['required', 'string', Rule::in(array_keys(EditorSiaran::KANAL))],
            'judul_pesan' => ['required', 'string', 'max:200'],
            'isi_pesan' => [$simulasi ? 'required' : 'nullable', 'string', 'max:1000'],
        ], [
            'judul_pesan.required' => 'Isi judul pesan.',
            'isi_pesan.required' => 'Lengkapi isi pesan sebelum simulasi.',
            'zona_id.exists' => 'Pilih desa yang masih tersedia.',
            'jenis_siaran.in' => 'Pilih templat yang tersedia.',
            'kanal.in' => 'Pilih kanal yang tersedia.',
            'judul_pesan.max' => 'Judul maksimal 200 karakter.',
            'isi_pesan.max' => 'Isi maksimal 1.000 karakter.',
        ]);
        $data['zona_id'] = $data['zona_id'] === null ? null : (int) $data['zona_id'];
        $data['isi_pesan'] ??= '';

        return $data;
    }

    public function simpanDraf(Request $request, EditorSiaran $editor): RedirectResponse
    {
        $pesan = $this->pesanEditor($request, false);
        $versi = $request->validate(['versi' => ['nullable', 'uuid']]);
        $editor->simpan($request->user(), $pesan, $versi['versi'] ?? null);

        return redirect()->route('admin.siaran')->with('pesan', 'Draf tersimpan. Hanya Anda yang dapat membukanya.');
    }

    public function simulasiSiaran(Request $request, EditorSiaran $editor): RedirectResponse
    {
        $pesan = $this->pesanEditor($request, true);
        $aksi = $request->validate([
            'konfirmasi' => ['required', 'accepted'],
            'id_simulasi' => ['required', 'uuid'],
        ], ['konfirmasi.*' => 'Konfirmasikan simulasi terlebih dahulu.']);
        $baru = $editor->simulasikan($request->user(), $pesan, $aksi['id_simulasi']);

        return redirect()->route('admin.log-siaran')->with('pesan', $baru
            ? 'Simulasi tercatat. Tidak ada pesan yang dikirim.'
            : 'Simulasi sudah tercatat. Tidak ada catatan tambahan.');
    }

    /**
     * Kirim siaran darurat baru dari formulir editor.
     */
    public function kirimSiaran(
        Request $request,
        LayananBotTelegram $telegram,
        LayananNotifikasiPush $push
    ): RedirectResponse {
        abort_unless(GerbangCuaca::regresi(), 409, 'Siaran eksternal dinonaktifkan.');
        $validated = $request->validate([
            'jenis_siaran' => ['required', 'in:waspada,siaga_1,titik_api,pencabutan'],
            'zona_id' => ['nullable', 'exists:zona,id,jenis_wilayah,desa'],
            'kanal' => ['required', 'in:telegram_publik,grup_petugas,web_push'],
            'judul_pesan' => ['required', 'string', 'max:200'],
            'isi_pesan' => ['required', 'string', 'max:1000'],
        ]);

        $zona = ($validated['zona_id'] ?? null) ? Zona::find($validated['zona_id']) : null;
        $isSimulasi = session('mode_demo', false);

        if ($validated['kanal'] === 'web_push') {
            $isSimulasi = true;
            $penerima = $push->kirimSiaranPush(
                $validated['judul_pesan'],
                $validated['isi_pesan'],
                $validated['zona_id'] ?? null,
                auth()->id(),
                $validated['jenis_siaran']
            );
        } else {
            // Kanal Telegram. Grup petugas WAJIB dikirim ke grup petugas sendiri,
            // jangan pernah jatuh ke kanal publik.
            $target = null;
            if ($validated['kanal'] === 'grup_petugas') {
                $target = (string) config('services.telegram.officer_group_id');
                if ($target === '') {
                    return back()->withInput()->withErrors([
                        'kanal' => 'Grup petugas belum diatur. Isi TELEGRAM_OFFICER_GROUP_ID di .env agar pesan petugas tidak salah terkirim ke kanal publik.',
                    ]);
                }
            }

            $hasil = $telegram->kirimSiaranKanal($validated['isi_pesan'], $target);
            if (! ($hasil['success'] ?? false)) {
                return back()->withInput()->withErrors([
                    'kanal' => 'Telegram menolak pesan. Pastikan bot sudah menjadi admin kanal atau anggota grup.',
                ]);
            }

            $isSimulasi = $isSimulasi || ($hasil['simulasi'] ?? false);
            $penerima = $isSimulasi
                ? 0
                : ($telegram->jumlahAnggota($target ?: (string) config('services.telegram.public_channel_id')) ?? 0);

            LogSiaran::create([
                'jenis_siaran' => $validated['jenis_siaran'],
                'zona_id' => $validated['zona_id'] ?? null,
                'kanal' => $validated['kanal'],
                'judul_pesan' => ($isSimulasi ? '[SIMULASI] ' : '').$validated['judul_pesan'],
                'isi_pesan' => $validated['isi_pesan'],
                'disetujui_oleh' => auth()->id(),
                'jumlah_penerima' => $penerima,
                'adalah_simulasi' => $isSimulasi,
                'dikirim_pada' => Carbon::now(),
            ]);
        }

        return redirect()->route('admin.log-siaran')->with(
            'pesan',
            $isSimulasi
                ? "Siaran ke kanal {$validated['kanal']} hanya disimulasikan (Mode Demo aktif atau Telegram belum dikonfigurasi)."
                : "Siaran berhasil dikirim ke kanal {$validated['kanal']}".($penerima > 0 ? " ({$penerima} anggota)." : '.')
        );
    }

    /**
     * Layar 4: Log Siaran & Jejak Audit (§7.8).
     */
    public function logSiaran(Request $request): View
    {
        $request->validate(['jenis' => 'nullable|string|max:60', 'kanal' => 'nullable|string|max:60']);
        $query = LogSiaran::with(['zona', 'penyetuju'])->orderByDesc('dikirim_pada')->orderByDesc('id');

        if ($request->filled('kanal')) {
            $query->where('kanal', $request->query('kanal'));
        }

        if ($request->filled('jenis')) {
            $query->where('jenis_siaran', $request->query('jenis'));
        }

        $logs = $query->paginate(20)->withQueryString();

        return view('admin.log-siaran', [
            'logs' => $logs,
        ]);
    }

    /**
     * Ekspor CSV Riwayat Log Siaran (FR-NOT-08).
     */
    public function eksporLogSiaranCsv(): StreamedResponse
    {
        $namaBerkas = 'log_siaran_wanara_'.Carbon::now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');

            // Header BOM UTF-8 untuk kompatibilitas Excel
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            // Kolom CSV
            fputcsv($handle, [
                'ID',
                'Jenis Siaran',
                'Kode Zona',
                'Nama Zona',
                'Kanal Pengiriman',
                'Judul Pesan',
                'Isi Pesan',
                'Disetujui Oleh',
                'Jumlah Penerima',
                'Status Simulasi',
                'Waktu Catatan',
            ]);

            LogSiaran::with(['zona', 'penyetuju'])
                ->orderBy('dikirim_pada', 'desc')
                ->chunk(100, function ($logs) use ($handle) {
                    // Simulasi memuat teks bebas dari editor. Ekspor sebagai teks, bukan formula.
                    $teks = static fn ($nilai) => preg_match('/^[\s\x{FEFF}]*[=+@-]/u', $nilai) ? "'".$nilai : $nilai;
                    foreach ($logs as $log) {
                        fputcsv($handle, [
                            $log->id,
                            $log->jenis_siaran,
                            $log->zona?->kode ?? 'SEMUA',
                            $teks($log->zona?->nama ?? 'Wilayah tidak dirinci'),
                            $log->kanal,
                            $teks($log->judul_pesan),
                            $teks(str_replace(["\r", "\n"], ' ', $log->isi_pesan)),
                            $teks($log->penyetuju?->nama ?? 'Sistem Otomatis'),
                            $log->jumlah_penerima,
                            $log->adalah_simulasi ? 'YA (SIMULASI)' : 'TIDAK (HASIL BELUM DIKETAHUI)',
                            $log->dikirim_pada?->format('Y-m-d H:i:s'),
                        ]);
                    }
                });

            fclose($handle);
        }, $namaBerkas, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$namaBerkas}\"",
        ]);
    }

    /**
     * Layar 5: Manajemen Laporan Warga Lengkap (§7.8).
     */
    public function laporan(Request $request): View
    {
        $laporans = AntreanLaporan::cari($request)
            ->with(['pelapor:id,nama,skor_kepercayaan', 'verifikator:id,nama', 'tiketInduk:id,nomor_tiket'])
            ->paginate(15)->withQueryString();

        return view('admin.laporan', [
            'laporans' => $laporans,
        ]);
    }

    /**
     * Sakelar Global Mode Demo (FR-DEM-01).
     */
    public function toggleDemo(Request $request): RedirectResponse
    {
        $statusSekarang = session('mode_demo', false);
        session()->forget('demo');
        session(['mode_demo' => ! $statusSekarang]);

        $pesan = ! $statusSekarang
            ? 'MODE DEMO AKTIF: Seluruh pesan dan simulasi akan berlabel [SIMULASI].'
            : 'MODE DEMO NONAKTIF: Kalkulasi operasional tetap ditahan.';

        return back()->with('pesan', $pesan);
    }
}
