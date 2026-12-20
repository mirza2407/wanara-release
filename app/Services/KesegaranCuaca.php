<?php

namespace App\Services;

use App\Models\CuacaHarian;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class KesegaranCuaca
{
    private const WIB = 'Asia/Jakarta';

    public static function kosong(): array
    {
        return [
            'jenis' => 'tidak_tersedia',
            'status' => 'tidak_tersedia',
            'label' => 'DATA CUACA BELUM TERSEDIA',
            'tanggal' => null,
            'terakhir_diperbarui' => null,
            'durasi_jam' => null,
        ];
    }

    /** Tanggal berlaku mengikuti WIB. updated_at adalah waktu simpan, bukan waktu pengamatan. */
    public static function dariRiwayat(Collection $riwayat): array
    {
        $sekarang = CarbonImmutable::now(self::WIB);
        $hariIni = $sekarang->toDateString();
        $data = $riwayat->filter(fn (CuacaHarian $c) => $c->sumber === 'aktual'
            && $c->tanggal && $c->updated_at && $c->updated_at->lte($sekarang)
            && in_array($c->status_data, ['aktual', 'prakiraan'], true));
        $data = $data->sortByDesc('updated_at');
        $urut = $data->sortByDesc('tanggal');
        $cuaca = $urut->first(fn ($c) => $c->tanggal->toDateString() === $hariIni && $c->status_data === 'aktual')
            ?? $data->sortBy('tanggal')->first(fn ($c) => $c->tanggal->toDateString() >= $hariIni && $c->status_data === 'prakiraan')
            ?? $urut->first(fn ($c) => $c->tanggal->toDateString() < $hariIni);

        if (! $cuaca) {
            return self::kosong();
        }

        $tanggal = $cuaca->tanggal->toDateString();
        $jenis = $tanggal < $hariIni ? 'historis' : $cuaca->status_data;
        $waktu = $cuaca->updated_at->toImmutable()->setTimezone(self::WIB);
        $jam = $waktu->diffInHours($sekarang);
        $status = match (true) {
            $jenis === 'historis' => 'historis',
            $jam > 6 => 'kedaluwarsa',
            $jenis === 'prakiraan' => 'prakiraan',
            $jam >= 2 => 'perhatian',
            default => 'segar',
        };
        $label = match ($jenis) {
            'historis' => 'DATA CUACA HISTORIS · '.$tanggal,
            'prakiraan' => 'PRAKIRAAN CUACA · '.$tanggal,
            default => 'DATA CUACA AKTUAL',
        };
        if ($status === 'kedaluwarsa') {
            $label = 'KEDALUWARSA · '.$label;
        } elseif ($status === 'perhatian') {
            $label .= ' · PERLU PEMBARUAN';
        }

        return [
            'jenis' => $jenis,
            'status' => $status,
            'label' => $label.' · TERSIMPAN '.$waktu->format('d/m/Y H:i').' WIB',
            'tanggal' => $tanggal,
            'terakhir_diperbarui' => $waktu->toIso8601String(),
            'durasi_jam' => (int) $jam,
        ];
    }
}
