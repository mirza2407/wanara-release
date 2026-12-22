@extends('layouts.admin')
@section('judul','Tinjauan Prediksi Risiko')
@section('konten')
<header class="judul-kerja">
    <div><h1>Ringkasan kawasan</h1><p>{{ now()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y · H.i') }} WIB</p></div>
    <a class="tombol utama" href="{{ route('petugas.index',['status'=>'perlu']) }}"><x-ikon nama="brief"/>Buka antrean</a>
</header>
<div class="ringkasan ringkasan-utama">
    <section class="bidang panel-tugas">
        <div class="sejajar">
            <h2>Perlu tindakan <span class="angka">{{ $perlu }}</span></h2>
            <a class="teks" href="{{ route('admin.laporan',['status'=>'perlu','urut'=>'terlama']) }}">Lihat semua <x-ikon nama="right"/></a>
        </div>
        @forelse($laporan as $t)
            @include('internal.tiket',['parameter'=>[]])
        @empty
            <p class="kosong">Belum ada laporan yang menunggu.</p>
        @endforelse
        <a class="sejajar baris-aktif" href="{{ route('petugas.index',['status'=>'aktif']) }}">
            <span><x-ikon nama="clock"/>Tugas aktif</span><strong>{{ $berjalan }} <x-ikon nama="right"/></strong>
        </a>
    </section>
    <div class="susun">
        <section class="bidang resmi-kerja {{ $resmi->isNotEmpty() ? 'ada-siaga' : '' }}">
            <div class="sejajar"><h2>Peringatan resmi</h2><a class="teks" href="{{ route('admin.siaga') }}">Tinjau <x-ikon nama="right"/></a></div>
            @forelse($resmi as $z)
                <a href="{{ route('admin.siaga',['desa'=>$z->kode]) }}" class="baris-resmi">
                    <x-ikon nama="alert"/><span>Siaga 1 · {{ $z->nama }}<small>{{ $z->siagaAktif->disetujui_pada?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H.i') ?? 'Waktu belum tercatat' }} WIB</small></span>
                </a>
            @empty
                <p>Tidak ada peringatan resmi aktif.</p>
            @endforelse
        </section>
        <section class="bidang wilayah-kerja">
            <div class="sejajar"><h2>Peta wilayah</h2><a class="teks" href="{{ route('pantauan') }}">Pantauan <x-ikon nama="arrowUp"/></a></div>
            @include('internal.peta')
        </section>
    </div>
</div>
<section class="bidang blok-kerja">
    <h2>Ketersediaan data</h2>
    <div class="sumber-kerja">
        <div><x-ikon nama="layers"/><div><strong>Kerawanan historis</strong><p>{{ $jumlahHistoris }} desa dengan kelas historis</p></div></div>
        <div><x-ikon nama="cloud"/><div><strong>Bahaya cuaca</strong><p>Ditahan · Bukti sumber belum lengkap</p></div></div>
        <div><x-ikon nama="asap_tebal"/><div><strong>Anomali panas · 7 hari</strong><p>{{ $anomali ? $anomali.' catatan · Belum terverifikasi' : 'Cakupan pengamatan belum diketahui' }}</p></div></div>
    </div>
    <details class="buka-kerja" @if($hanyaPerluTinjauan) open @endif>
        <summary>Tinjauan Prediksi Risiko per desa</summary>
        <p>FDI menunjukkan indeks bahaya cuaca. Nilai yang ditahan tidak menentukan keputusan resmi.</p>
        <a class="teks" href="{{ route('admin.tinjauan',['perlu_tinjauan'=>$hanyaPerluTinjauan ? 0 : 1]) }}">{{ $hanyaPerluTinjauan ? 'Semua desa' : 'Hanya yang perlu tinjauan cuaca' }}</a>
        @forelse($zonas as $z)
            @php($r = $z->risikoTerbaru)
            <div class="baris-data">
                <strong>{{ $z->nama }}</strong><span>Historis · {{ $z->kelas_risiko ?? 'Belum tersedia' }}</span>
                @if($r)
                    <span>Uji regresi · CDD {{ $r->hari_tanpa_hujan ?? '—' }} · FDI {{ $r->indeks_bahaya_api ?? '—' }} · {{ $r->kategori_risiko ?? '—' }}
                    <small>Proyeksi CDD +24 / 48 / 72 jam · {{ $r->proyeksi_cdd_24j ?? '—' }} / {{ $r->proyeksi_cdd_48j ?? '—' }} / {{ $r->proyeksi_cdd_72j ?? '—' }}</small></span>
                @else
                    <span>Cuaca ditahan</span>
                @endif
            </div>
        @empty
            <p class="kosong">Tidak ada data cuaca yang memenuhi filter.</p>
        @endforelse
    </details>
    <a class="teks" href="{{ route('metode') }}#dataset">Sumber dan batasan data <x-ikon nama="right"/></a>
</section>
@endsection
