@extends('layouts.publik')
@section('judul', 'Pantauan')
@section('konten')
<div x-data="pantauanPeta({{ Js::from($zonas->values()) }}, {{ Js::from($hotspots) }}, {{ Js::from($sumberAirs) }}, {{ Js::from(route('api.dataset.index')) }}, {{ Js::from(\App\Services\Risiko\GerbangCuaca::tertahan()['operational_ready']) }}, {{ Js::from($peringatan) }})" style="display:contents" @visibilitychange.document="if (!document.hidden) perbaruiHari()">
@php($aktif = $zonas->filter(fn ($d) => $d->siagaAktif?->status === 'SIAGA_1'))
<div class="resmi" role="status" x-show="desa.some(d=>d.resmi)" @if($aktif->isEmpty()) x-cloak @endif>
    <x-ikon nama="bell"/><strong>SIAGA 1 resmi aktif</strong>
    <span x-text="desa.filter(d=>d.resmi).map(d=>d.label || d.nama).join(', ')">{{ $aktif->pluck('nama')->join(', ') }}</span>
    <span x-show="gagalPeriksa" x-cloak x-text="'Pembaruan tertunda · ' + jamWib(diperiksa)"></span>
    <a href="{{ route('notifikasi') }}">Lihat peringatan</a>
</div>
<div class="atlas pengunjung" :class="{ 'ada-detail': desaTerpilih || lokasiPengguna, 'ada-daftar': daftarBuka, 'diperluas': luas }"
    @keydown.escape.window="if (!$refs.lapis.open && !$event.defaultPrevented) tutupPanel()">
    <h1 class="sr-only">Peta risiko desa sekitar Bromo</h1>
    <button class="buka-cari" x-ref="buka" @click="bukaDaftar()" :aria-expanded="daftarBuka" aria-controls="wilayah"><x-ikon nama="search"/><span x-text="petunjukCari()">Cari desa tujuan</span></button>
    <aside id="wilayah" class="panel-desa" aria-label="Daftar dan detail desa">
        <div x-show="!desaTerpilih && !lokasiPengguna" class="hasil-desa">
            <div class="baris">
                <h2>Cari tujuan</h2>
                <span class="jumlah">{{ $zonas->count() }} desa</span>
                <button class="alat seluler" type="button" aria-label="Tutup daftar" @click="tutupPanel()"><x-ikon nama="close"/></button>
            </div>
            <label class="cari"><x-ikon nama="search"/><input type="search" x-ref="cari" x-model="pencarian"  :aria-label="petunjukCari()" :placeholder="petunjukCari()" @keydown.enter.prevent="pilihHasil()"></label>
            <div x-show="tema === 'riwayat'" class="judul-riwayat">
                <strong x-text="judulMetrik()"></strong>
                <button type="button" class="tautan" aria-label="Ubah periode" @click="$refs.lapis.showModal()"><span x-text="periode()"></span><x-ikon nama="right"/></button>
            </div>
            <div x-show="tema === 'kelas'" class="baris"><strong class="judul-kecil">Kerawanan historis</strong><span>2023</span></div>
            <div x-cloak x-show="tema === 'kelas'" class="saring" role="group" aria-label="Saring kerawanan historis">
                <template x-for="k in kelasList" :key="k.nama">
                    <button type="button" :aria-pressed="kelasAktif === k.nama" @click="saring(k.nama)" :title="k.catatan">
                        <i class="risk-glyph" :data-kelas="k.nama"></i><span x-text="k.nama"></span>
                    </button>
                </template>
            </div>
            <p class="kecil" x-show="tema === 'kelas'" data-cuaca="{{ $kesegaran['status'] }}">
                @if($kesegaran['status'] === 'tidak_tersedia')
                    <span title="{{ $kesegaran['label'] }}">Cuaca terkini belum tersedia</span>
                @else
                    {{ $kesegaran['label'] }}@if($desaCuaca) · {{ $desaCuaca->nama }}@endif
                @endif
            </p>
            <div x-cloak x-show="tema === 'riwayat' && pesanRiwayat()" class="status-riwayat">
                @include('pantauan.status-riwayat')
            </div>
            <p class="sr-only" role="status" x-text="daftarTampil.length + ' desa dan ' + hasilPoi().length + ' titik wisata ditemukan'"></p>
            <div class="daftar-desa" x-ref="pilihan">
                <template x-for="p in hasilPoi()" :key="p.kode">
                    <button type="button" class="pilih-poi" @click="pilihPoi(p)">
                        <x-ikon nama="pin"/><span><strong x-text="p.nama"></strong><small x-text="'Titik wisata · ' + p.wilayah"></small></span><x-ikon nama="right"/>
                    </button>
                </template>
                <template x-for="d in daftarTampil" :key="d.kode">
                    <button type="button" class="desa-row" :class="{'netral':tema === 'ringkas'}" @click="pilihDesa(d.kode)">
                        <i x-show="tema !== 'ringkas'" :class="tema === 'kelas' ? 'risk-glyph' : 'tinta'" :data-kelas="d.kelas" :style="tema === 'riwayat' ? {background:tinta(d)} : {}"></i>
                        <span><strong x-text="d.nama"></strong><small x-text="[d.kecamatan,d.kabupaten].filter(Boolean).join(', ')"></small></span>
                        <span class="kelas-desa"><small x-show="d.resmi" class="resmi-baris">Siaga 1</small><span x-show="tema !== 'ringkas'" x-text="tema === 'riwayat' ? nilaiTeks(d) : d.kelas || 'Belum dinilai'"></span></span><x-ikon nama="right"/>
                    </button>
                </template>
                @if($zonas->isEmpty())
                    <p>Peta risiko desa belum tersedia. <a class="tautan" href="{{ route('pantauan') }}">Coba lagi</a></p>
                @else
                    <p x-show="!daftarTampil.length && !hasilPoi().length" x-cloak>Desa tidak ditemukan. <button class="tautan" @click="pencarian=''; if (kelasAktif) saring(kelasAktif)">Hapus saringan</button></p>
                @endif
            </div>
        </div>
        <div x-cloak x-show="desaTerpilih || lokasiPengguna" class="rail-detail" x-ref="rail">
            <div class="baris kontrol-detail" @touchstart.passive="awalSentuh=$event.touches[0].clientY" @touchend.passive="if($event.changedTouches[0].clientY-awalSentuh>55) luas=false; if(awalSentuh-$event.changedTouches[0].clientY>55) luas=true">
                <button class="tautan" x-ref="kembali" @click="bukaDaftar()"><x-ikon nama="search"/>Ganti tempat</button>
                <button class="seluler tautan" type="button" @click="luas=!luas" :aria-expanded="luas" x-text="luas ? 'Perkecil' : 'Perluas'"></button>
                <button class="alat" aria-label="Tutup detail" @click="tutupPanel()"><x-ikon nama="close"/></button>
            </div>
            <template x-if="desaTerpilih">
                <div>@include('pantauan.ringkasan')</div>
            </template>
            @include('pantauan.lokasi')
            <template x-if="desaTerpilih">
                <div class="aksi-lapor">
                    <a class="aksi laporkan" :class="{'sekunder':desaTerpilih.resmi}" :href="'{{ route('lapor.index') }}?zona=' + encodeURIComponent(desaTerpilih.kode)"><x-ikon nama="report"/>Lapor asap</a>
                </div>
            </template>
        </div>
        <a class="sumber" title="Pelajari sumber dan batasan data" href="{{ route('metode') }}#dataset"><x-ikon nama="info"/>Sumber dan batasan data</a>
    </aside>
    <div id="petaPantauan" class="monitor-map" role="region" aria-label="Peta interaktif desa"></div>
    <button type="button" class="cek-gps" :aria-label="memuatLokasi ? 'Mencari lokasi' : lokasiPengguna && jenisLokasi === 'gps' ? 'Perbarui lokasi' : 'Cek lokasi saya'" aria-describedby="privasi" @click="lokasiSaya()" :disabled="memuatLokasi">
        <x-ikon nama="gps"/><span x-text="memuatLokasi ? 'Mencari…' : lokasiPengguna && jenisLokasi === 'gps' ? 'Perbarui lokasi' : 'Cek lokasi saya'">Cek lokasi saya</span>
    </button>
    <div class="kendali">
        <button class="alat tombol-lapis" type="button" title="Lapisan peta" aria-label="Lapisan peta" aria-haspopup="dialog" @click="$refs.lapis.showModal()"><x-ikon nama="layers"/><span>Lapisan</span></button>
        <button type="button" class="alat kembali-ringkas" x-cloak x-show="tema !== 'ringkas'" @click="gantiTema('ringkas')">Ringkasan</button>
        <button class="alat" type="button" :title="modeSimulasiKlik ? 'Klik peta atau batalkan' : 'Pilih titik manual'" :aria-label="modeSimulasiKlik ? 'Klik peta atau batalkan' : 'Pilih titik manual'" aria-describedby="privasi" @click="aktifkanPilihLokasi()" :aria-pressed="modeSimulasiKlik"><x-ikon nama="pin"/></button>
        <button class="alat" type="button" title="Seluruh kawasan" aria-label="Seluruh kawasan" @click="tutupPanel(); fokusBromo()"><x-ikon nama="fit"/></button>
    </div>
    <div class="panduan-peta">
        <div class="legenda netral" x-show="tema === 'ringkas'"><i></i>Garis tebal = desa terpilih</div>
        <section class="legenda riwayat-legenda" aria-label="Riwayat cuaca" x-show="tema === 'riwayat'" aria-live="polite">
            <strong x-text="judulMetrik()"></strong>
            <span x-text="periode()"></span>
            <template x-if="!pesanRiwayat()">
                <section>
                    <i class="gradasi" :style="{background:gradasi()}"></i>
                    <div class="skala"><template x-for="(v,i) in skala()" :key="v"><span :style="{'--i':i}" x-text="v"></span></template></div>
                    <small x-text="metrik === 'fdi' ? 'Poin FDI · Riwayat cuaca' : '% hari kering · Riwayat cuaca'"></small>
                </section>
            </template>
            <template x-if="pesanRiwayat()"><section>@include('pantauan.status-riwayat')</section></template>
        </section>
        <div class="legenda" x-cloak x-show="tema === 'kelas' && lapisan.desa">
            <strong>Kerawanan historis · 29 Agu 2023</strong>
            <div>@foreach(['Rendah','Sedang','Tinggi'] as $kelas)<span><i class="risk-glyph" data-kelas="{{ $kelas }}"></i>{{ $kelas }}</span>@endforeach</div>
        </div>
        <p id="privasi">GPS memperkirakan lokasi Anda. Titik dikirim untuk pengecekan sesaat tanpa disimpan.</p>
    </div>
    <div class="atribusi">POI · <a href="https://www.openstreetmap.org/copyright">© OpenStreetMap contributors</a> · <a href="https://opendatacommons.org/licenses/odbl/1-0/">ODbL</a></div>
    <div class="umpan">
        <div class="map-loading" x-show="memuat" role="status">Memuat batas wilayah…</div>
        <div class="map-error" x-show="kesalahan && !luas" x-cloak role="status"><span x-text="kesalahan"></span><button type="button" @click="ulangi()">Coba lagi</button></div>
        <div x-show="modeSimulasiKlik || memuatLokasi" x-cloak role="status" x-text="memuatLokasi ? 'Mencari lokasi…' : 'Pilih titik di peta'"></div>
        <div x-show="kesalahanLokasi" x-cloak role="alert"><span x-text="kesalahanLokasi"></span><button class="alat" aria-label="Tutup pesan lokasi" @click="kesalahanLokasi=''"><x-ikon nama="close"/></button></div>
    </div>
    @include('pantauan.lapisan')
</div>
</div>
@endsection
