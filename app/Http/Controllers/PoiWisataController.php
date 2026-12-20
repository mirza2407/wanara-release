<?php

namespace App\Http\Controllers;

use App\Models\PoiWisata;
use App\Services\KelolaPoiWisata;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class PoiWisataController extends Controller
{
    public function index(): View
    {
        abort_unless(PoiWisata::tersedia(), 503, 'Migrasi tabel POI wisata belum dijalankan.');
        $daftar = PoiWisata::with(['riwayat' => fn ($q) => $q->latest('id')->with('admin:id,nama')])
            ->orderBy('kode')->paginate(20);

        return view('admin.poi-wisata', compact('daftar'));
    }

    public function putuskan(Request $request, PoiWisata $poi, KelolaPoiWisata $pengelola): RedirectResponse
    {
        $pengelola->putuskan($poi, $request->only(['aksi', 'alasan', 'revisi']));

        return back()->with('pesan', "Keputusan untuk {$poi->kode} tersimpan.");
    }
}
