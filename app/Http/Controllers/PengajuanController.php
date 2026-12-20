<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengajuanController extends Controller
{
    public function index(): View
    {
        return view('admin.pengajuan', [
            'daftar' => Pengguna::where('status_pengajuan', 'pending')->where('peran', 'publik')->paginate(20),
        ]);
    }

    public function putuskan(Request $request, Pengguna $pengguna): RedirectResponse
    {
        $status = $request->validate(['status' => 'required|in:approved,rejected'])['status'];
        abort_unless($request->user()->fresh()?->isAdmin() && ! session('mode_demo'), 403);
        $changed = Pengguna::whereKey($pengguna)->where('peran', 'publik')
            ->where('status_pengajuan', 'pending')->update([
                'status_pengajuan' => $status,
                'peran' => $status === 'approved' ? 'petugas' : 'publik',
                'remember_token' => null,
            ]);
        abort_unless($changed, 409, 'Pengajuan sudah diproses atau tidak tersedia.');

        return back()->with('pesan', $status === 'approved' ? 'Pengajuan disetujui.' : 'Pengajuan ditolak.');
    }
}
