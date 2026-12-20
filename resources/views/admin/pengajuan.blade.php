@extends('layouts.admin')
@section('judul','Pengajuan petugas')
@section('konten')
<header class="judul-kerja"><div><h1>Pengajuan petugas</h1><p>Periksa identitas dan penugasan melalui instansi sebelum menyetujui.</p></div></header>
<section class="bidang">
    @forelse($daftar as $akun)
        <form class="sejajar permohonan" method="POST" action="{{ route('admin.putuskan',$akun) }}"
            data-sasaran="{{ $akun->nama }} · {{ $akun->email }}"
            data-dasar="Pendaftaran petugas · Menunggu pemeriksaan · {{ $akun->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H.i') }} WIB. Wilayah tidak ditetapkan oleh sistem.">
            @csrf
            <div><strong>{{ $akun->nama }}</strong><p>{{ $akun->email }} · {{ $akun->nomor_telepon }}</p>
                <small>{{ $akun->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H.i') }} WIB</small>
            </div>
            @unless(session('mode_demo'))
                <div class="deret">
                    <button disabled :disabled="false" class="tombol bahaya" name="status" value="rejected" data-akibat="Pengajuan ditolak. Akun tetap berperan publik.">Tolak</button>
                    <button disabled :disabled="false" class="tombol utama" name="status" value="approved" data-akibat="Akun akan memperoleh akses petugas ke antrean, detail privat dan verifikasi semua wilayah.">Setujui</button>
                </div>
            @endunless
        </form>
    @empty
        <p class="kosong">Belum ada pengajuan yang menunggu keputusan.</p>
    @endforelse
    @include('internal.halaman',['data'=>$daftar])
</section>
@endsection
