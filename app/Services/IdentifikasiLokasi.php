<?php

namespace App\Services;

use App\Models\Zona;
use App\Models\ZonaWisata;
use App\Services\Risiko\GerbangCuaca;
use Illuminate\Validation\ValidationException;

final class IdentifikasiLokasi
{
    public function __construct(private GerbangCuaca $cuaca, private KedekatanPoi $poi) {}

    public function cari(float $lat, float $lng, ?float $akurasi = null): array
    {
        if (! is_finite($lat) || ! is_finite($lng) || abs($lat) > 90 || abs($lng) > 180 || ($akurasi !== null && (! is_finite($akurasi) || $akurasi < 0 || $akurasi > 999999.99))) {
            throw ValidationException::withMessages(['lokasi' => 'Koordinat atau akurasi GPS tidak valid.']);
        }
        $pt = [$lng, $lat];
        $kandidat = [];
        $dekat = [];
        $batas = false;
        $desas = Zona::desa()->orderBy('kode')->get();
        foreach ($desas as $d) {
            $h = Geometri::posisi($pt, $d->poligon_geojson);
            if ($h['posisi'] !== 'luar') {
                $kandidat[] = $d;
            }
            if ($h['posisi'] === 'batas') {
                $batas = true;
            }
            if ($akurasi !== null && $h['jarak'] <= $akurasi) {
                $dekat[] = $d->kode;
            }
        }
        $status = match (true) {
            $desas->isEmpty() => 'data_tidak_tersedia',
            $batas => 'batas',
            count($kandidat) > 1 => 'tumpang_tindih',
            ! $kandidat => 'di_luar_cakupan',
            default => 'teridentifikasi',
        };
        $desa = $status === 'teridentifikasi' ? $kandidat[0] : null;
        $wisata = [];
        $indikasi = [];
        $dekatWisata = [];
        foreach (ZonaWisata::where('aktif', true)->whereNotNull('poligon_geojson')->orderBy('kode')->get() as $w) {
            $g = $w->geometriLayak();
            if (! $g) {
                continue;
            }
            $h = Geometri::posisi($pt, $g);
            $ragu = $h['posisi'] === 'batas' || ($akurasi !== null && $h['jarak'] <= $akurasi);
            if ($ragu) {
                $dekatWisata[] = $w->kode;
            }
            if ($h['posisi'] === 'luar') {
                continue;
            }
            $item = $w->only(['id', 'kode', 'nama', 'sumber_geografi', 'status_verifikasi']) + ['diperbarui_pada' => $w->updated_at?->toIso8601String(), 'tidak_pasti' => $ragu || $w->status_verifikasi !== 'terverifikasi', 'posisi' => $h['posisi']];
            if ($w->status_verifikasi === 'terverifikasi') {
                $wisata[] = $item;
            } else {
                $indikasi[] = $item + ['label' => 'Belum diverifikasi'];
            }
        }
        $cuaca = $this->cuaca->cekKesegaranData($desa);
        $ragu = $batas || count($kandidat) > 1 || count($dekat) > 0 || count($dekatWisata) > 0;
        $pesan = match ($status) {
            'batas' => 'Titik berada di batas desa. Verifikasi lokasi secara manual.',
            'tumpang_tindih' => 'Beberapa desa beririsan. Verifikasi lokasi secara manual.',
            'data_tidak_tersedia' => 'Data batas desa belum tersedia.',
            'di_luar_cakupan' => 'Di luar wilayah pemantauan desa.',
            default => 'Desa teridentifikasi menurut poligon.',
        };
        if ($ragu) {
            $pesan .= ' Posisi tidak pasti di dekat batas wilayah.';
        }

        return $this->poi->cari($lat, $lng, $akurasi) + [
            'status' => $status, 'pesan' => $pesan, 'desa' => $desa?->only(['id', 'kode', 'nama', 'kecamatan', 'kabupaten']),
            'kabupaten' => $desa?->kabupaten, 'kandidat_desa' => array_map(fn ($d) => $d->only(['kode', 'nama', 'kabupaten']), $kandidat),
            'zona_wisata' => $wisata, 'wisata_belum_diverifikasi' => $indikasi,
            'akurasi' => ['meter' => $akurasi, 'diketahui' => $akurasi !== null, 'tidak_pasti' => $ragu, 'dekat_batas_desa' => $dekat, 'dekat_batas_wisata' => $dekatWisata],
            'kerawanan_historis' => InformasiRisiko::historis($desa), 'risiko_dinamis' => InformasiRisiko::dinamis($desa, $cuaca),
            'panduan' => ['Hindari api terbuka dan jangan buang puntung rokok.', 'Jika melihat asap, menjauh dan laporkan kepada petugas.', 'Ikuti petunjuk petugas serta pembatasan resmi kawasan.'],
        ];
    }
}
