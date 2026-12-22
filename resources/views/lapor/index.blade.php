@extends('layouts.publik')
@section('judul', 'Lapor Asap atau Api')
@section('konten')
@php
    $sukses = session('tiket_berhasil');
    $jenis = [
        'asap_tipis' => 'Asap tipis', 'asap_tebal' => 'Asap tebal',
        'api_terlihat' => 'Api terlihat', 'bekas_terbakar' => 'Bekas terbakar',
    ];
    $opsi = [
        'tiket' => $sukses?->only(['nomor_tiket', 'label_lokasi', 'jenis_temuan', 'status_tiket']),
        'statusUrl' => $statusUrl, 'buktiUrl' => route('lapor.bukti', [], false),
        'zonas' => $sukses ? [] : $zonas, 'jenis' => $jenis,
        'lat' => $zonaPilihan?->titik_tengah_lat ?? -7.965,
        'lng' => $zonaPilihan?->titik_tengah_lng ?? 112.968,
        'pusatDesa' => (bool) $zonaPilihan, 'kuota' => $batasLaju,
        'demo' => (bool) session('mode_demo'),
    ];
@endphp
<section class="lapor" x-data="laporAsap({{ Js::from($opsi) }})" @offline.window="luring = true" @online.window="luring = false">
    <noscript>Aktifkan JavaScript untuk memilih titik dan meninjau laporan.</noscript>
    <div x-show="!tiket" x-cloak>
        <div class="kepala-lapor">
            <div>
                <h1>Lapor Asap atau Api</h1>
                <p>Tandai lokasi temuan untuk diperiksa petugas.</p>
            </div>
            @include('lapor.darurat')
        </div>
        @if($errors->any())
            <p class="salah" role="alert">Laporan belum dikirim. Periksa lokasi, jenis temuan, dan ukuran foto.</p>
        @endif
        <form x-ref="form" method="POST" action="{{ route('lapor.store') }}" enctype="multipart/form-data"
            @submit.prevent="tinjau()" novalidate autocomplete="off">
            @csrf
            <fieldset class="pilih-titik" :disabled="terkunci">
                <legend><span class="urutan">1</span>Titik Lokasi Temuan</legend>
                <p id="petunjuk-titik">Ketuk peta di lokasi asap atau api. GPS menunjukkan posisimu.</p>
                <button class="aksi garis gps-lapor" type="button" @click="gps()" :disabled="mencari" aria-describedby="privasi-lapor">
                    <x-ikon nama="gps"/><span x-text="mencari ? 'Mencari lokasi…' : 'Gunakan lokasi saya'"></span>
                </button>
                <p id="privasi-lapor" class="keterangan">WANARA memeriksa titik sebelum laporan dikirim.</p>
                <p x-show="galatGps" x-text="galatGps" role="alert" class="salah"></p>
                <div class="bidang-lapor">
                    <div id="petaMiniLapor" x-ref="peta" tabindex="0" role="region" aria-label="Peta lokasi temuan"
                        aria-describedby="petunjuk-titik cara-papan" :aria-invalid="!!galatTitik"></div>
                    <span class="bidik" aria-hidden="true"></span>
                    <span id="cara-papan">Gunakan panah untuk menggeser peta. Tekan Enter untuk memilih tengah peta.</span>
                </div>
                <p class="keterangan" x-show="ubinGagal">Peta dasar belum lengkap. Pastikan titiknya sebelum melanjutkan.</p>
                <div class="titik-pilihan" role="status">
                    <x-ikon nama="pin"/>
                    <div><strong x-text="namaTitik"></strong>
                        <p x-show="dipilih" x-text="sumberTitik"></p>
                        <p x-show="catatanTitik" x-text="catatanTitik"></p>
                    </div>
                </div>
                <details class="data-titik" x-show="dipilih">
                    <summary>Rincian titik</summary>
                    <p x-text="koordinat"></p><p x-text="wisata"></p><p x-text="riwayat"></p>
                </details>
                <p role="alert" class="salah" x-show="galatTitik" x-text="galatTitik"></p>
                <button type="button" class="aksi pasti" x-show="dipilih" :class="{ 'garis': pasti }" x-ref="pasti"
                    :disabled="mencari" :aria-pressed="pasti" @click="konfirmasi()">
                    <x-ikon nama="check"/><span x-text="pasti ? 'Titik dikonfirmasi · Ubah' : 'Konfirmasi titik temuan'"></span>
                </button>
                <input type="hidden" name="latitude" :value="pasti ? lat : ''">
                <input type="hidden" name="longitude" :value="pasti ? lng : ''">
                <input type="hidden" name="akurasi_gps" :value="akurasi ?? ''">
            </fieldset>

            <div class="isi-lapor">
                <fieldset class="jenis-lapor" :disabled="terkunci" aria-describedby="galat-jenis">
                    <legend><span class="urutan">2</span>Apa yang kamu lihat?</legend>
                    <div class="pilihan-temuan">
                        @foreach($jenis as $id => $label)
                            <label>
                                <input type="radio" required name="jenis_temuan" value="{{ $id }}" x-model="temuan" @change="galatJenis = false">
                                <x-ikon :nama="$id"/>{{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <p role="alert" class="salah" x-show="galatJenis" id="galat-jenis">Pilih satu jenis temuan.</p>
                </fieldset>
                <fieldset class="tambahan" :disabled="terkunci">
                    <legend><span class="urutan">3</span>Detail tambahan <small>Opsional</small></legend>
                    <div class="baris"><strong>Foto Lapangan</strong><small>Maks. 2 foto · 5 MB per foto</small></div>
                    <div class="galeri">
                        @foreach([0,1] as $i)
                            <div class="lampiran" x-show="{{ $i ? 'foto[0] || foto[1]' : 'true' }}">
                                <label class="unggah" x-show="!foto[{{ $i }}]">
                                    <input type="file" name="foto_{{ $i+1 }}" accept="image/jpeg,image/png,image/webp"
                                        aria-label="Tambah foto {{ $i+1 }}" @change="pilihFoto($event, {{ $i }})">
                                    <x-ikon nama="camera"/>{{ $i ? 'Foto kedua' : 'Tambah foto' }}
                                </label>
                                <div class="contoh" x-show="foto[{{ $i }}]">
                                    <template x-if="foto[{{ $i }}]?.url"><img :src="foto[{{ $i }}]?.url" alt="Pratinjau foto {{ $i+1 }}" x-on:error="tanpaPratinjau({{ $i }})"></template>
                                    <span>Foto {{ $i+1 }}</span>
                                    <button class="alat" type="button" aria-label="Hapus foto {{ $i+1 }}" @click="hapusFoto({{ $i }})"><x-ikon nama="close"/></button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <p role="alert" tabindex="-1" x-ref="galatFoto" x-show="galatFoto" class="salah" x-text="galatFoto"></p>
                    <p class="keterangan">Gunakan JPG, PNG atau WebP. HEIC belum didukung. Hindari wajah dan data pribadi.</p>
                    <div class="baris"><label for="catatan">Keterangan singkat</label><small x-text="catatan.length + '/500'"></small></div>
                    <textarea name="catatan" id="catatan" rows="3" maxlength="500" x-model="catatan"
                        placeholder="Misalnya, asap terlihat di sisi timur bukit."></textarea>
                </fieldset>
                @if(session('mode_demo'))
                    <p class="salah">Keluar dari simulasi untuk membuat laporan.</p>
                @else
                    <p class="salah" role="status" x-show="tunggu > 0" x-text="'Batas laporan tercapai. Tunggu ' + sisaWaktu + '.'"></p>
                    <p x-show="luring && !belumPasti" role="status" class="salah">Koneksi terputus. Biarkan halaman ini terbuka agar isian tetap ada.</p>
                    <p x-show="belumPasti" role="status" class="salah">Pengiriman belum pasti. Periksa tiket tanpa mengirim ulang.</p>
                    <button x-show="!belumPasti" type="submit" class="aksi tinjau" :disabled="terkunci || tunggu > 0">
                        Tinjau laporan <x-ikon nama="arrow"/>
                    </button>
                    <button x-show="belumPasti" class="aksi" type="button" @click="bukaDialog()">Periksa pengiriman</button>
                    <p class="keterangan batas"><x-ikon nama="lock"/>Foto dan titik hanya untuk pemeriksaan petugas.</p>
                    <p class="keterangan batas" x-show="kuota < 3" x-text="'Sisa kuota ' + kuota + ' dari 3 laporan per 15 menit'"></p>
                @endif
            </div>
        </form>
    </div>
    @include('lapor.tinjau')
    @include('lapor.diterima')
</section>
@endsection
