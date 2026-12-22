@extends('layouts.admin')
@section('judul', 'POI wisata')
@section('konten')
<div class="judul-kerja">
    <div>
        <h1>Titik wisata</h1>
        <p>Periksa sumber dan lokasi. Aktifkan terpisah untuk tampil di peta dan GPS.</p>
        <p class="deret"><a class="underline" href="https://www.openstreetmap.org/copyright">© OpenStreetMap contributors</a> <a class="underline" href="https://opendatacommons.org/licenses/odbl/1-0/">ODbL</a></p>
    </div>
</div>

@forelse($daftar as $p)
    <article class="bidang blok-kerja titik-wisata" style="overflow-wrap:anywhere">
        <h2 class="font-bold">{{ $p->kode }} · {{ $p->nama }}</h2>
        <p>{{ $p->deskripsi }} · {{ $p->latitude }}, {{ $p->longitude }}</p>
        <p>{{ $p->sumber }} ·
            @if(preg_match('~^(node|way|relation)/[0-9]+$~D', $p->id_sumber))
                <a class="underline" href="https://www.openstreetmap.org/{{ $p->id_sumber }}" rel="noreferrer" target="_blank">{{ $p->id_sumber }} ↗</a>
            @else
                {{ $p->id_sumber }}
            @endif
        </p>
        <strong>{{ ucfirst(str_replace('_', ' ', $p->status_verifikasi)) }} · {{ $p->aktif ? 'Aktif' : 'Nonaktif' }}</strong>
        @if($p->aktif && $p->status_verifikasi !== 'terverifikasi')
            <p>Disembunyikan dari publik. Persetujuan akan mengatur titik ini menjadi nonaktif sampai Anda memilih Aktifkan.</p>
        @endif
        @unless(session('mode_demo'))
            <form class="deret keputusan-poi" data-sasaran="{{ $p->kode }} · {{ $p->nama }} · {{ $p->latitude }}, {{ $p->longitude }}" data-dasar="{{ $p->sumber }} · {{ $p->diimpor_pada?->timezone('Asia/Jakarta')->format('d/m/Y H.i') }} WIB · {{ str_replace('_',' ',$p->status_verifikasi) }} · {{ $p->aktif ? 'Aktif' : 'Nonaktif' }}" method="POST" action="{{ route('admin.poi-wisata.putuskan', $p) }}">
                @csrf
                <input type="hidden" name="revisi" value="{{ $p->revisi }}">
                <label class="grow">Alasan keputusan
                    <input class="block border border-line rounded-lg p-2 w-full" name="alasan" required minlength="5" maxlength="500" placeholder="Cantumkan bukti pemeriksaan">
                </label>
                @if($p->status_verifikasi !== 'terverifikasi')
                    <button disabled :disabled="false" class="tombol utama" name="aksi" value="setujui" data-akibat="Titik disetujui dan tetap nonaktif hingga diaktifkan terpisah.">Setujui</button>
                @elseif(!$p->aktif)
                    <button disabled :disabled="false" class="tombol utama" name="aksi" value="aktifkan" data-akibat="Titik akan tampil di peta publik dan hasil GPS.">Aktifkan</button>
                @endif
                @if($p->aktif)
                    <button disabled :disabled="false" class="tombol" name="aksi" value="nonaktifkan" data-akibat="Titik akan disembunyikan dari publik.">Nonaktifkan</button>
                @endif
                @if($p->status_verifikasi !== 'ditolak')
                    <button disabled :disabled="false" class="tombol bahaya" name="aksi" value="tolak" data-akibat="Titik akan ditolak dan dinonaktifkan.">{{ $p->aktif ? 'Tolak dan nonaktifkan' : 'Tolak' }}</button>
                @endif
            </form>
        @endunless
        <details class="text-sm">
            <summary class="cursor-pointer">Riwayat keputusan ({{ $p->riwayat->count() }}) dan asal data</summary>
            <p>Impor {{ $p->diimpor_pada->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB · SHA-256 {{ $p->sha256_sumber }}</p>
            @foreach($p->riwayat as $r)
                <p class="mt-2">{{ $r->dibuat_pada->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB · {{ $r->admin->nama }} · {{ $r->aksi }} · {{ $r->alasan }}</p>
                <p>{{ str_replace('_', ' ', $r->sebelum['status_verifikasi']) }} ({{ $r->sebelum['aktif'] ? 'aktif' : 'nonaktif' }}) → {{ str_replace('_', ' ', $r->sesudah['status_verifikasi']) }} ({{ $r->sesudah['aktif'] ? 'aktif' : 'nonaktif' }})</p>
            @endforeach
        </details>
    </article>
@empty
    <p>Belum ada titik wisata yang diimpor.</p>
@endforelse
@include('internal.halaman',['data'=>$daftar])
@endsection
