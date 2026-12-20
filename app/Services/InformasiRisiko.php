<?php

namespace App\Services;

use App\Models\Zona;

final class InformasiRisiko
{
    public static function label(?string $nilai): string
    {
        return match ($nilai) {
            'AMAN','Rendah' => 'Risiko Rendah',
            'WASPADA','Sedang' => 'Risiko Sedang',
            'BAHAYA','Tinggi' => 'Risiko Tinggi',
            default => 'Data Tidak Tersedia',
        };
    }

    public static function historis(?Zona $z): array
    {
        $a = $z?->data_analisis;
        $kelas = $z?->kelas_risiko;

        return ['tersedia' => $kelas !== null, 'kategori' => self::label($kelas), 'kelas' => $kelas,
            'skor' => $a['Skor_Gabungan'] ?? null, 'tanggal_referensi' => $a['Tanggal_Kebakaran'] ?? null,
            'sumber' => $z?->sumber_geografi, 'versi_dataset' => $z?->versi_dataset,
            'diimpor_pada' => $z?->diimpor_pada?->toIso8601String()];
    }

    public static function dinamis(?Zona $z, array $cuaca): array
    {
        $r = Risiko\GerbangCuaca::regresi() ? $z?->risikoTerbaru : null;
        $waktu = $r?->dihitung_pada;
        $berlaku = $r?->sumber === 'aktual' && in_array($r->status_data, ['aktual', 'prakiraan'], true)
            && $waktu?->between(now()->subHours(6), now())
            && $waktu->copy()->timezone('Asia/Jakarta')->isToday()
            && in_array($cuaca['status'], ['segar', 'perhatian'], true)
            && $waktu->gte($cuaca['terakhir_diperbarui'])
            && self::label($r->kategori_risiko) !== 'Data Tidak Tersedia';

        return ['tersedia' => $berlaku, 'kategori' => self::label($berlaku ? $r->kategori_risiko : null),
            'cdd' => $berlaku ? $r->hari_tanpa_hujan : null, 'fdi' => $berlaku ? $r->indeks_bahaya_api : null,
            'sumber' => $berlaku ? 'Cuaca operasional WANARA' : null, 'metode' => 'Baseline berbasis aturan CDD dan FDI',
            'tanggal_cuaca' => $cuaca['tanggal'], 'status_cuaca' => $cuaca['status'], 'cuaca_diperbarui_pada' => $cuaca['terakhir_diperbarui'],
            'dihitung_pada' => $waktu?->toIso8601String(),
            'pesan' => $berlaku ? null : 'Risiko dinamis belum tersedia atau data tidak mutakhir.'];
    }
}
