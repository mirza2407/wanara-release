<template x-if="tiket">
    <div class="tanda-terima">
        <span class="ikon-berhasil"><x-ikon nama="check"/></span>
        <h1 tabindex="-1" x-ref="selesai">Laporan latihan diterima</h1>
        <p x-text="statusTiket"></p>
        <p class="keterangan">Simpan tautan tiket untuk mengikuti perkembangan latihan.</p>
        <div class="nomor-tiket">
            <small>Nomor tiket</small>
            <div class="baris">
                <strong x-text="tiket.nomor_tiket"></strong>
                <button type="button" class="alat" @click="salin(tiket.nomor_tiket)" aria-label="Salin nomor tiket"><x-ikon nama="copy"/></button>
            </div>
            <p x-text="[namaJenis, tiket.label_lokasi].filter(Boolean).join(' · ')"></p>
        </div>
        <a class="aksi" x-show="statusUrl" :href="statusUrl">Pantau status laporan <x-ikon nama="arrow"/></a>
        <button type="button" x-show="statusUrl" class="tautan" @click="salin(statusUrl)">Salin tautan status</button>
        <p class="keterangan" role="status" x-text="salinan || 'Simpan tautan ini untuk memeriksa laporan.'"></p>
        <a class="aksi garis" href="{{ route('pantauan') }}"><x-ikon nama="map"/>Kembali ke Pantauan</a>
        <a class="tautan" x-show="jeda === 0" href="{{ route('lapor.index') }}">Lapor temuan lain</a>
        @include('lapor.darurat')
    </div>
</template>
