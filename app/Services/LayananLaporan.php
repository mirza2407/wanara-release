<?php

namespace App\Services;

use App\Models\LaporanAsap;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Layanan Penanganan Laporan Asap & Tiket Petugas Lapangan
 */
class LayananLaporan
{
    /**
     * Konstruktor layanan penanganan laporan dengan promosi properti.
     */
    public function __construct(
        public LayananKompresiFoto $kompresiFoto, private IdentifikasiLokasi $lokasi
    ) {}

    /**
     * Buat laporan asap baru dari warga/wisatawan/petugas.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function buatLaporan(array $data, ?int $pelaporId = null, ?string $ip = null): LaporanAsap
    {
        abort_if(session('mode_demo'), 403);
        // 1. Batas Laju Pelaporan: Maksimal 3 laporan per 15 menit (§6.8 design.md)
        $this->periksaBatasLaju($pelaporId, $ip);

        // zona_id dari formulir tidak pernah menjadi dasar penempatan.
        $hasil = $this->lokasi->cari($data['latitude'], $data['longitude'], $data['akurasi_gps'] ?? null);

        // 3. Generate nomor tiket unik (#LP-XXXX)
        $nomorTiket = $this->generateNomorTiket();

        $laporan = DB::transaction(function () use ($hasil, $nomorTiket, $pelaporId, $ip, $data) {
            $pathFoto1 = $this->simpanFoto($data['foto_1'] ?? null, 'foto_1');
            $pathFoto2 = $this->simpanFoto($data['foto_2'] ?? null, 'foto_2');

            $laporan = LaporanAsap::create([
                'nomor_tiket' => $nomorTiket,
                'kode_pantau' => Str::lower(Str::random(12)),
                'zona_id' => $hasil['desa']['id'] ?? null,
                'status_lokasi' => $hasil['status'],
                'lokasi_tidak_pasti' => $hasil['akurasi']['tidak_pasti'],
                'pelapor_id' => $pelaporId,
                'ip_pelapor' => $ip,
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'akurasi_gps' => $data['akurasi_gps'] ?? null,
                'jenis_temuan' => $data['jenis_temuan'],
                'foto_1' => $pathFoto1,
                'foto_2' => $pathFoto2,
                'catatan' => $data['catatan'] ?? null,
                'status_tiket' => 'baru',
                'hasil_verifikasi' => null,
                'sumber' => 'aktual',
            ]);

            foreach ($hasil['zona_wisata'] as $w) {
                $laporan->wisata()->attach($w['id'], ['tidak_pasti' => $w['tidak_pasti']]);
            }

            return $laporan;
        });
        // 6. Kabari petugas lewat Telegram. Kegagalan Telegram tidak boleh
        //    menggagalkan laporan warga, jadi dibungkus try/catch.
        $petugasDiberiTahu = false;
        try {
            $hasil = app(LayananBotTelegram::class)->kirimPeringatanLaporanBaru($laporan->load('zona'));
            $petugasDiberiTahu = ($hasil['success'] ?? false) && ! ($hasil['simulasi'] ?? false);
        } catch (\Throwable $e) {
            Log::warning('Peringatan Telegram laporan baru gagal: '.$e->getMessage());
        }

        // Penanda sesaat (tidak disimpan) agar layar sukses jujur soal pengiriman.
        $laporan->setAttribute('petugas_diberi_tahu', $petugasDiberiTahu);

        return $laporan;
    }

    /**
     * Verifikasi laporan oleh petugas lapangan TNBTS (§6.9 & §7.7 design.md).
     *
     * @param  array<string, mixed>  $data
     */
    public function verifikasiLaporan(LaporanAsap $laporan, array $data, ?int $petugasId = null): LaporanAsap
    {
        abort_unless(! session('mode_demo') && (auth()->user()?->isPetugas() || auth()->user()?->isAdmin()), 403);

        return DB::transaction(function () use ($laporan, $data) {
            $laporan = LaporanAsap::lockForUpdate()->findOrFail($laporan->id);
            $user = auth()->user()->fresh();
            abort_unless($user?->isPetugas() || $user?->isAdmin(), 403);
            abort_unless(in_array($laporan->status_tiket, ['baru', 'ditugaskan', 'menuju_lokasi'], true)
                && $laporan->hasil_verifikasi === null, 409, 'Laporan sudah diperiksa.');
            if ($data['hasil_verifikasi'] === 'ganda') {
                $induk = LaporanAsap::whereKey($data['tiket_induk_id'] ?? 0)->whereKeyNot($laporan->id)
                    ->where('status_tiket', '!=', 'selesai')->lockForUpdate()->first();
                abort_unless($induk, 409, 'Pilih tiket induk lain yang masih aktif.');
            }
            $petugasId = $user->id;
            $hasil = $data['hasil_verifikasi']; // 'api_nyata', 'bukan_api', 'ganda'

            $statusBaru = match ($hasil) {
                'api_nyata' => 'terverifikasi',
                'bukan_api' => 'selesai',
                'ganda' => 'selesai',
                default => 'terverifikasi',
            };

            $pathFotoVerifikasi = $this->simpanFoto($data['foto_verifikasi'] ?? null, 'foto_verifikasi') ?? $laporan->foto_verifikasi;

            $laporan->update([
                'status_tiket' => $statusBaru,
                'hasil_verifikasi' => $hasil,
                'tiket_induk_id' => $hasil === 'ganda' ? ($data['tiket_induk_id'] ?? null) : null,
                'foto_verifikasi' => $pathFotoVerifikasi,
                'catatan' => isset($data['catatan']) && ! empty($data['catatan']) ? ($laporan->catatan ? $laporan->catatan."\n[Petugas]: ".$data['catatan'] : '[Petugas]: '.$data['catatan']) : $laporan->catatan,
                'diverifikasi_oleh' => $petugasId ?? $laporan->diverifikasi_oleh,
                'diverifikasi_pada' => Carbon::now(),
            ]);

            // Jika terverifikasi api_nyata, naikkan skor kepercayaan pelapor (§7.7)
            if ($hasil === 'api_nyata' && $laporan->pelapor) {
                $laporan->pelapor->increment('skor_kepercayaan', 10);
            }

            return $laporan->fresh(['zona', 'pelapor', 'verifikator', 'tiketInduk']);
        });
    }

    /**
     * Perbarui status alur kerja petugas (mis. Menuju Lokasi atau Tandai Ditangani).
     */
    public function perbaruiStatusTiket(LaporanAsap $laporan, string $statusBaru, ?int $petugasId = null): LaporanAsap
    {
        abort_unless(! session('mode_demo') && (auth()->user()?->isPetugas() || auth()->user()?->isAdmin()), 403);
        $petugasId = auth()->id();
        $updateData = [
            'status_tiket' => $statusBaru,
        ];

        if ($petugasId && ! $laporan->diverifikasi_oleh) {
            $updateData['diverifikasi_oleh'] = $petugasId;
        }

        $laporan->update($updateData);

        return $laporan->fresh(['zona', 'pelapor', 'verifikator', 'tiketInduk']);
    }

    /**
     * Hitung sisa batas laju pelaporan (3 laporan per 15 menit) beserta waktu tunggu detik.
     *
     * @return array{kuota_terpakai: int, sisa_kuota: int, terkunci: bool, detik_tunggu: int}
     */
    public function hitungSisaBatasLaju(?int $pelaporId, ?string $ip): array
    {
        $batasWaktu = Carbon::now()->subMinutes(15);
        $query = LaporanAsap::where('created_at', '>=', $batasWaktu);

        if ($pelaporId) {
            $query->where('pelapor_id', $pelaporId);
        } elseif ($ip) {
            $query->where('ip_pelapor', $ip);
        } else {
            return [
                'kuota_terpakai' => 0,
                'sisa_kuota' => 3,
                'terkunci' => false,
                'detik_tunggu' => 0,
            ];
        }

        $laporanTerakhir = (clone $query)->latest('created_at')->first();
        $jumlah = $query->count();
        $sisaKuota = max(0, 3 - $jumlah);
        $detikTunggu = 0;

        if ($sisaKuota === 0 && $laporanTerakhir) {
            $resetWaktu = Carbon::parse($laporanTerakhir->created_at)->addMinutes(15);
            $detikTunggu = max(0, Carbon::now()->diffInSeconds($resetWaktu, false));
        }

        return [
            'kuota_terpakai' => $jumlah,
            'sisa_kuota' => $sisaKuota,
            'terkunci' => $sisaKuota === 0,
            'detik_tunggu' => (int) $detikTunggu,
        ];
    }

    /**
     * Periksa pembatasan laju laporan: 3 laporan per 15 menit.
     *
     * @throws ValidationException
     */
    protected function periksaBatasLaju(?int $pelaporId, ?string $ip): void
    {
        $statusBatas = $this->hitungSisaBatasLaju($pelaporId, $ip);

        if ($statusBatas['terkunci']) {
            throw ValidationException::withMessages([
                'laporan' => ['Terlalu banyak laporan dari perangkat ini. Silakan coba lagi dalam beberapa menit (§6.8 design.md).'],
            ]);
        }
    }

    /**
     * Generate nomor tiket berurutan unik, contoh: #LP-0233
     */
    protected function generateNomorTiket(): string
    {
        $lastId = LaporanAsap::withoutGlobalScope('operasional')->max('id') ?? 0;
        $urutan = $lastId + 1;

        return sprintf('#LP-%04d', $urutan);
    }

    /**
     * Simpan file foto yang diunggah ke penyimpanan privat dengan kompresi maksimal 1200 px.
     */
    protected function simpanFoto(?UploadedFile $foto, string $kolom): ?string
    {
        if ($foto instanceof UploadedFile) {
            return $this->kompresiFoto->kompresDanSimpan($foto, 'laporan-privat', disk: 'local', kolom: $kolom);
        }

        return null;
    }
}
