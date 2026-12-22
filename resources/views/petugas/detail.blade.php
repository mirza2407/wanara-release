@php
    $waktu = $t->created_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') ?? 'Waktu belum tersedia';
    $temuan = ucfirst(str_replace('_',' ',$t->jenis_temuan));
@endphp
<div class="sejajar">
    <span class="kode">{{ $t->nomor_tiket }}</span>
    @include('internal.status')
</div>
<h2 class="judul-tugas">{{ $t->label_lokasi }}</h2>
<p>{{ $temuan }} · {{ $waktu }} WIB</p>
@if($t->zona?->siagaAktif?->status === 'SIAGA_1')
    <p class="baris-resmi"><x-ikon nama="alert"/>Siaga 1 resmi aktif · {{ $t->zona->nama }}</p>
@endif
@if(!$t->hasil_verifikasi)
    <p class="catatan-kecil">Temuan latihan belum diperiksa.</p>
@else
    <p class="tebal">Hasil pemeriksaan · {{ $t->hasil_verifikasi === 'api_nyata' ? 'Skenario api' : ucfirst(str_replace('_',' ',$t->hasil_verifikasi)) }}
        {{ $t->tiketInduk?->nomor_tiket }}</p>
@endif
@if($t->lokasi_tidak_pasti)
    <p class="peringatan-kerja">Lokasi dekat batas atau belum pasti. Periksa titik latihan.</p>
@endif
@if($t->latitude !== null && $t->longitude !== null)
    @include('internal.peta',['titik'=>[$t->latitude, $t->longitude], 'acuan'=>str_starts_with((string) $t->status_lokasi, 'latihan:')])
    <div class="sejajar titik-kerja">
        <div><strong>{{ $t->latitude }}, {{ $t->longitude }}</strong><small>{{ $t->akurasi_gps !== null ? 'Akurasi GPS ±'.$t->akurasi_gps.' m' : 'Akurasi GPS tidak tersedia' }}</small></div>
    </div>
@else
    <p>Koordinat belum tersedia.</p>
@endif
@if($t->wisata->isNotEmpty())
    <p>Zona wisata · {{ $t->wisata->pluck('nama')->join(', ') }}</p>
@endif
@if($t->catatan)
    <p class="catatan">{{ $t->catatan }}</p>
@endif
<div class="gambar-kerja">
    @foreach(['1'=>'Foto 1','2'=>'Foto 2','verifikasi'=>'Foto pemeriksaan'] as $slot=>$label)
        @if($t->{'foto_'.$slot})
            <a class="tombol" href="{{ route('petugas.foto',[$t->id,$slot]) }}" rel="noreferrer" target="_blank"><x-ikon nama="camera"/>{{ $label }}<x-ikon nama="arrowUp"/></a>
        @endif
    @endforeach
</div>
@include('petugas.tindakan')
<details class="buka-kerja">
    <summary>Riwayat penanganan</summary>
    <p>{{ $waktu }} WIB · Laporan diterima</p>
    @if($t->diverifikasi_pada)
        <p>{{ $t->diverifikasi_pada->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') }} WIB · Diperiksa {{ $t->verifikator?->nama }}</p>
    @endif
    <p>{{ $t->updated_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') }} WIB · Status terakhir {{ str_replace('_',' ',$t->status_tiket) }}</p>
</details>
