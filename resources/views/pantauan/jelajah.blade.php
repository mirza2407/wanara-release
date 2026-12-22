@extends('layouts.publik')
@section('judul', 'Pantauan')
@section('konten')
<section class="jelajah" x-data="jelajah" @keydown.escape="kembali()" :class="{'buka': buka, 'luas': luas, 'dipilih': pilihan}">
    <div class="medan">
        <div x-ref="peta" class="peta-asli" role="region" aria-label="Batas desa sekitar Bromo"></div>
        <div class="arah">
            <button class="alat" aria-label="Seluruh kawasan" title="Seluruh kawasan" @click="kembali()"><x-ikon nama="fit"/></button>
            <button class="alat" aria-label="Perbesar" @click="zoom(1)">+</button>
            <button class="alat" aria-label="Perkecil" @click="zoom(-1)">−</button>
        </div>
        @if(config('services.lokasi.disetujui') === true)
            <div class="lokasi-acuan">
                <button class="alat" @click="posisiSaya()" :disabled="melacak" aria-label="Pusatkan peta pada lokasi saya"><x-ikon nama="pin"/></button>
                <span role="status" x-text="infoLokasi"></span>
            </div>
        @endif
        <div class="kunci-peta"><i></i>Desa studi <span x-show="pilihan" x-cloak><i></i>Pilihan</span></div>
        <a href="{{ route('metode') }}#dataset" class="kredit-peta">BPS / HDX · Copernicus <x-ikon nama="info"/></a>
    </div>
    <aside class="katalog" aria-label="Cari dan lihat desa">
        <div class="cari-lokasi" x-show="!pilihan">
            <div class="judul-lokasi">
                <p>Bromo Tengger Semeru</p>
                <h1>Jelajahi desa</h1>
            </div>
            <div class="ketik">
                <x-ikon nama="search"/>
                <input x-ref="cari" type="search" x-model="kueri" @focus="buka=true" @click="buka=true" @input="buka=true"
                    @keydown.enter.prevent="if(hasil.length === 1) pilih(hasil[0])" autocomplete="off"
                    placeholder="Desa, kecamatan, kabupaten" aria-label="Cari desa, kecamatan atau kabupaten" aria-controls="daftar-desa">
                <button x-show="buka" type="button" @click="kembali()" class="tutup-cari" aria-label="Tutup pencarian"><x-ikon nama="close"/></button>
            </div>
            <div x-show="gagal" x-cloak role="alert">Peta belum tersedia. <a href="{{ route('pantauan') }}">Coba lagi</a></div>
            <div class="hasil-atas">
                <strong role="status" x-text="siap ? hasil.length+' desa' : 'Memuat…'"></strong>
                <span x-show="!kueri">4 kabupaten</span>
                <button x-show="kueri" @click="kueri=''; $refs.cari.focus()">Atur ulang</button>
            </div>
            <div id="daftar-desa">
                <template x-for="d in hasil" :key="d.id">
                    <button class="desa-asli" @click="pilih(d)" :data-kode="d.id">
                        <span><strong x-text="d.nama"></strong><small x-text="d.kecamatan+' · '+d.kabupaten"></small></span>
                        <x-ikon nama="right"/>
                    </button>
                </template>
                <p x-show="siap && !hasil.length" x-cloak>Desa tidak ditemukan. Coba nama kecamatan atau kabupaten.</p>
            </div>
        </div>
        <div x-cloak x-show="pilihan" class="profil-desa" x-ref="profil">
            <div class="kontrol-desa"><button class="ganti-desa" @click="kembali(true)"><x-ikon nama="search"/>Ganti desa</button>
                <button class="bentang" @click="luas=!luas" :aria-expanded="luas" x-text="luas ? 'Ringkas' : 'Perluas'"></button>
            </div>
            <template x-if="pilihan">
                <div>
                    <h2 tabindex="-1" x-text="pilihan.nama"></h2>
                    <p x-text="'Kec. '+pilihan.kecamatan+' · Kab. '+pilihan.kabupaten"></p>
                    <p x-show="pilihan.alias" x-text="'Nama lain · '+pilihan.alias"></p>
                    <section class="sekarang">
                        <h3>Bahaya kebakaran saat ini</h3>
                        <strong>Belum dapat dinilai</strong>
                        <p>Data cuaca terkini belum tersedia. Ikuti arahan petugas setempat.</p>
                    </section>
                    <section class="rekam">
                        <h3>Riwayat cuaca</h3>
                        <p>Ringkasan cuaca desa belum tersedia.</p>
                        <p class="periode-kajian">Periode kajian · 1 Jan 2020 – 30 Nov 2026 WIB</p>
                    </section>
                    <details>
                        <summary>Sumber dan batasan peta</summary>
                        <p>Batas desa dari BPS, April 2020. Kode wilayah pada peta ini <span x-text="pilihan.id"></span>. Batas dapat berubah.</p>
                        <p>Warna menandai desa dan pilihan Anda. Peta ini tidak menunjukkan tingkat bahaya, batas taman nasional atau izin masuk.</p>
                        <a href="{{ route('metode') }}#dataset">Lihat sumber lengkap</a>
                    </details>
                    <h3>Jika melihat asap atau api</h3>
                    <p>Jauhi lokasi dan hubungi petugas setempat. <strong>Laporan latihan tidak memanggil bantuan.</strong></p>
                    <a class="aksi" href="{{ route('lapor.index') }}" :href="'/lapor#'+pilihan.id"><x-ikon nama="report"/>Buat laporan latihan</a>
                </div>
            </template>
        </div>
        <div class="pindah-mode">
            <a href="{{ route('pantauan', ['mode'=>'latihan']) }}"><x-ikon nama="grid"/>Buka peta latihan<x-ikon nama="right"/></a>
        </div>
    </aside>
    <noscript>Aktifkan JavaScript untuk melihat peta desa.</noscript>
</section>
@endsection
