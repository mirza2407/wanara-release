<?php

namespace App\Services;

use App\Models\Pengguna;
use App\Models\PoiWisata;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class KelolaPoiWisata
{
    public function putuskan(PoiWisata $poi, array $input): void
    {
        abort_unless(auth()->user()?->isAdmin() && ! session('mode_demo'), 403);
        $data = Validator::make($input, [
            'aksi' => 'required|in:setujui,tolak,aktifkan,nonaktifkan',
            'alasan' => 'required|string|min:5|max:500',
            'revisi' => 'required|integer|min:1',
        ])->validate();

        DB::transaction(function () use ($poi, $data) {
            $admin = Pengguna::lockForUpdate()->find(auth()->id());
            abort_unless($admin?->isAdmin(), 403);
            $p = PoiWisata::lockForUpdate()->findOrFail($poi->id);
            abort_if($p->revisi !== (int) $data['revisi'], 409, 'POI telah berubah. Muat ulang halaman sebelum memutuskan.');
            $sebelum = $p->only(['status_verifikasi', 'aktif', 'revisi']);
            $disetujui = $p->status_verifikasi === 'terverifikasi';
            $perubahan = match (true) {
                // Status aktif lama tidak boleh menerbitkan titik saat admin baru menyetujuinya.
                $data['aksi'] === 'setujui' && ! $disetujui => ['status_verifikasi' => 'terverifikasi', 'aktif' => false],
                $data['aksi'] === 'tolak' && $p->status_verifikasi !== 'ditolak' => ['status_verifikasi' => 'ditolak', 'aktif' => false],
                $data['aksi'] === 'aktifkan' && $disetujui && ! $p->aktif => ['aktif' => true],
                $data['aksi'] === 'nonaktifkan' && $p->aktif => ['aktif' => false],
                default => throw ValidationException::withMessages(['aksi' => 'Tindakan tidak sesuai dengan status POI saat ini.']),
            };
            $p->fill($perubahan);
            $p->revisi++;
            $p->saveOrFail();
            $p->riwayat()->create([
                'admin_id' => $admin->id, 'aksi' => $data['aksi'], 'alasan' => $data['alasan'],
                'sebelum' => $sebelum, 'sesudah' => $p->only(array_keys($sebelum)), 'dibuat_pada' => now(),
            ]);
        }, 3);
    }
}
