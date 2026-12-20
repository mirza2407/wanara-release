@extends('layouts.admin')
@section('judul','Persetujuan Status Siaga 1')
@section('konten')
<header class="judul-kerja">
    <div><h1>Peringatan resmi</h1><p>Keputusan otoritas berlaku sampai dicabut.</p></div>
</header>
<div class="ringkasan">
    <section class="bidang">
        <h2>Siaga 1 aktif</h2>
        @forelse($aktif ?? [] as $item)
            <a href="{{ route('admin.siaga',['desa'=>$item->kode]) }}" class="baris-resmi"
                @if($zonaSiaga && $item->is($zonaSiaga)) aria-current="true" @endif>
                <x-ikon nama="alert"/><span>{{ $item->nama }} · {{ $item->kode }}</span><x-ikon nama="right"/>
            </a>
        @empty
            <p class="kosong">Tidak ada peringatan resmi aktif.</p>
        @endforelse
        @if(request()->filled('desa') && !$zonaSiaga)
            <p class="peringatan-kerja">Peringatan pilihan tidak aktif. Periksa daftar terbaru.</p>
        @endif
        @if($zonaSiaga?->siagaAktif?->status === 'SIAGA_1')
            @php
                $keputusan = $zonaSiaga->siagaAktif;
                $waktu = $keputusan->disetujui_pada?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H.i') ?? 'Waktu belum tersedia';
                $sumber = $keputusan->penyetuju?->nama ?? 'Penyetuju belum tercatat';
            @endphp
            <dl class="fakta-kerja">
                <div><dt>Disetujui</dt><dd>{{ $waktu }} WIB · {{ $sumber }}</dd></div>
                <div><dt>Dasar keputusan</dt><dd>{{ $keputusan->catatan_persetujuan ?: 'Catatan belum tersedia' }}</dd></div>
                <div><dt>Bahaya cuaca</dt><dd>Ditahan</dd></div>
                <div><dt>Kerawanan historis</dt><dd>{{ $zonaSiaga->kelas_risiko ?? 'Belum tersedia' }}</dd></div>
                <div><dt>Anomali panas · 7 hari</dt><dd>{{ $bukti['titik_panas_7_hari'] ? $bukti['titik_panas_7_hari'].' catatan' : 'Cakupan belum diketahui' }}</dd></div>
                <div><dt>Api terverifikasi</dt><dd>{{ $bukti['laporan_terverifikasi'] }} laporan sepanjang riwayat</dd></div>
            </dl>
            <details class="buka-kerja">
                <summary>Contoh pesan · Pengiriman ditahan</summary>
                <p class="catatan">{{ $pratinjauPesan }}</p>
                <p class="catatan">{{ $pratinjauPencabutan }}</p>
            </details>
            @unless(session('mode_demo'))
                <details class="buka-kerja">
                    <summary>Konfirmasi Pencabutan</summary>
                    <form class="susun" action="{{ route('admin.siaga.cabut',$zonaSiaga->id) }}" method="POST"
                        data-sasaran="Siaga 1 · {{ $zonaSiaga->nama }} · {{ $zonaSiaga->kode }}"
                        data-dasar="Keputusan {{ $sumber }} · {{ $waktu }} WIB · {{ $keputusan->catatan_persetujuan ?: 'Tanpa catatan' }} · Cuaca ditahan.">
                        @csrf
                        <input type="hidden" name="keputusan_id" value="{{ $keputusan->id }}">
                        <label>Alasan pencabutan (opsional)<textarea name="catatan_pencabutan" maxlength="500" rows="3">{{ old('catatan_pencabutan') }}</textarea></label>
                        <button disabled :disabled="false" class="tombol bahaya" data-akibat="Status resmi wilayah akan dicabut dan keputusan dicatat. Tidak ada pesan eksternal yang dikirim.">Cabut Siaga 1</button>
                    </form>
                </details>
            @endunless
        @endif
    </section>
    <div class="susun">
        <section class="bidang">
            <h2>Usulan otomatis</h2>
            <p class="peringatan-kerja">Persetujuan ditahan. Bukti cuaca operasional belum lengkap.</p>
            <p>Data cuaca yang hilang tidak mencabut peringatan. Pengiriman notifikasi eksternal dinonaktifkan.</p>
            <a class="teks" href="{{ route('admin.log-siaran') }}">Riwayat siaran <x-ikon nama="right"/></a>
            @if(app()->environment('testing'))
                <a class="teks" href="{{ route('demo') }}">Simulasi terpisah</a>
            @endif
        </section>
        <section class="bidang">
            <h2>Riwayat keputusan</h2>
            @forelse($riwayatSiaga as $r)
                <details class="buka-kerja">
                    <summary>{{ $r->zona?->nama ?? 'Wilayah tidak tersedia' }} · {{ $r->status === 'SIAGA_1' ? 'Disetujui' : ($r->status === 'DICABUT' ? 'Dicabut' : 'Usulan otomatis') }}
                        <small>{{ ($r->dicabut_pada ?? $r->disetujui_pada ?? $r->created_at)?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H.i') }} WIB</small>
                    </summary>
                    <p>{{ $r->pencabut?->nama ?? $r->penyetuju?->nama ?? 'Aktor belum tercatat' }}</p>
                    <p>{{ $r->catatan_persetujuan ?: 'Tanpa catatan' }}</p>
                </details>
            @empty
                <p class="kosong">Belum ada keputusan.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection
