@extends('layouts.publik')

@section('judul', 'Status Laporan ' . $laporan->nomor_tiket)

@section('konten')
@php
    $labelJenis = [
        'asap_tipis' => 'Asap tipis',
        'asap_tebal' => 'Asap tebal',
        'api_terlihat' => 'Api terlihat',
        'bekas_terbakar' => 'Bekas terbakar',
    ][$laporan->jenis_temuan] ?? ucfirst(str_replace('_', ' ', $laporan->jenis_temuan));

    $desa = $laporan->zona?->data_analisis['Label'] ?? $laporan->zona?->nama ?? $laporan->label_lokasi;
    $kelas = $laporan->zona?->kelas_risiko;

    $hasil = $laporan->hasil_verifikasi;
    $status = $laporan->status_tiket;
    $final = $status === 'selesai' || in_array($hasil, ['ganda', 'bukan_api'], true);
    [$judul, $pesan] = match (true) {
        $hasil === 'bukan_api' => ['Laporan ditutup', 'Menurut pemeriksaan petugas, temuan ini bukan api.'],
        $hasil === 'ganda' => ['Laporan digabung', 'Petugas mengaitkan temuan ini dengan laporan lain.'],
        $status === 'selesai' => ['Selesai', 'Petugas telah menutup laporan.'],
        $status === 'ditangani' => ['Sedang ditangani', 'Petugas sedang menangani temuan ini.'],
        $status === 'terverifikasi' => ['Terverifikasi', $hasil === 'api_nyata' ? 'Petugas mengonfirmasi adanya api.' : 'Petugas sudah memeriksa laporan.'],
        $status === 'menuju_lokasi' => ['Menuju lokasi', 'Petugas sedang menuju lokasi untuk memeriksa laporan.'],
        $status === 'ditugaskan' => ['Petugas ditugaskan', 'Temuan masih menunggu pemeriksaan.'],
        $status === 'baru' => ['Laporan diterima', 'Menunggu pemeriksaan petugas.'],
        default => ['Status belum tersedia', 'Coba periksa kembali nanti.'],
    };
@endphp
<section class="lapor status-lapor">
    <h1>Status laporan {{ $laporan->nomor_tiket }}</h1>
    <p>Diperbarui {{ $laporan->updated_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') }} WIB</p>
    <div role="status" class="nomor-tiket">
        <strong>{{ $judul }}</strong>
        <p>{{ $pesan }}</p>
    </div>
    <dl class="rangkuman">
        <div><dt>Temuan</dt><dd>{{ $labelJenis }}</dd></div>
        <div><dt>Desa</dt><dd>{{ $desa }}</dd></div>
        <div><dt>Dikirim</dt><dd>{{ $laporan->created_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') }} WIB</dd></div>
    </dl>
    @if($kelas)
        <details class="rinci"><summary>Kerawanan historis desa</summary><p>{{ $kelas }} · Data historis tidak menunjukkan kondisi saat ini.</p></details>
    @endif
    @unless($final)
        <div class="baris" x-data="{ otomatis: true, interval: null }"
            x-init="interval = setInterval(() => { if (otomatis && navigator.onLine && !document.hidden) location.reload() }, 30000)">
            <p x-text="otomatis ? 'Diperbarui setiap 30 detik.' : 'Pembaruan dijeda.'"></p>
            <button type="button" class="tautan" @click="otomatis = !otomatis" x-text="otomatis ? 'Jeda pembaruan' : 'Lanjutkan pembaruan'"></button>
        </div>
    @endunless
    <a class="aksi" href="{{ route('pantauan') }}"><x-ikon nama="map"/>Kembali ke Pantauan</a>
    <a class="tautan" href="{{ route('lapor.index') }}">Buat laporan lain</a>
    @include('lapor.darurat')
</section>
@endsection
