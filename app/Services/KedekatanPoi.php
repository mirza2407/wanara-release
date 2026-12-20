<?php

namespace App\Services;

use App\Models\PoiWisata;

final class KedekatanPoi
{
    /** Hanya konteks titik. Jangan memakai hasil ini untuk menentukan desa, zona, atau risiko. */
    public function cari(float $lat, float $lng, ?float $akurasi): array
    {
        $ambang = (int) config('wisata.radius_poi_meter', 1000);
        $info = ['ambang_meter' => $ambang, 'jenis_jarak' => 'garis_lurus'];
        // Saat peluncuran bertahap, laporan dan identifikasi desa tetap harus berjalan.
        if (! PoiWisata::tersedia()) {
            return ['poi_terdekat' => null, 'kedekatan_poi' => $info + [
                'status' => 'tidak_tersedia', 'pesan' => 'Data titik wisata belum tersedia.',
            ]];
        }
        $terdekat = null;
        $pertama = $kedua = INF;

        // Urutan kode pada scope tampil membuat pilihan saat jarak sama konsisten.
        foreach (PoiWisata::tampil()->get() as $poi) {
            $jarak = Haversine::meter($lat, $lng, $poi->latitude, $poi->longitude);
            if ($jarak < $pertama) {
                $kedua = $pertama;
                $pertama = $jarak;
                $terdekat = $poi;
            } elseif ($jarak < $kedua) {
                $kedua = $jarak;
            }
        }

        if (! $terdekat) {
            return ['poi_terdekat' => null, 'kedekatan_poi' => $info + [
                'status' => 'kosong', 'pesan' => 'Belum ada POI wisata yang dipublikasikan.',
            ]];
        }
        $potongAmbang = $akurasi !== null && abs($pertama - $ambang) <= $akurasi;
        if ($pertama > $ambang) {
            return ['poi_terdekat' => null, 'kedekatan_poi' => $info + [
                'status' => $potongAmbang ? 'tidak_pasti' : 'di_luar_ambang',
                'pesan' => $potongAmbang ? 'Rentang akurasi GPS melintasi ambang kedekatan. Coba lagi di tempat dengan sinyal lebih baik.'
                    : "Tidak ada POI yang dipublikasikan dalam radius $ambang m dari titik yang diperiksa.",
            ]];
        }

        // Masing-masing jarak dapat bergeser hingga satu kali radius akurasi.
        $alasan = [];
        if ($akurasi === null) {
            $alasan[] = 'Akurasi titik tidak diketahui.';
        } elseif ($potongAmbang) {
            $alasan[] = 'Rentang akurasi GPS melintasi ambang kedekatan.';
        }
        if ($kedua - $pertama <= 2 * ($akurasi ?? 0)) {
            $alasan[] = 'Titik wisata lain mungkin sama dekat atau lebih dekat.';
        }

        return [
            'poi_terdekat' => $terdekat->informasiPublik() + [
                'jarak_meter' => (int) round($pertama),
                'rentang_meter' => $akurasi === null ? null : [(int) max(0, floor($pertama - $akurasi)), (int) ceil($pertama + $akurasi)],
                'tidak_pasti' => (bool) $alasan,
            ],
            'kedekatan_poi' => $info + [
                'status' => $alasan ? 'tidak_pasti' : 'dekat', 'pesan' => implode(' ', $alasan),
            ],
        ];
    }
}
