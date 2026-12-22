<dialog x-ref="dialog" class="tinjauan" aria-labelledby="judul-tinjau" @cancel="if (sibuk) $event.preventDefault()">
    <div class="baris">
        <h2 id="judul-tinjau" x-text="belumPasti ? 'Pengiriman belum pasti' : 'Tinjau laporan'"></h2>
        <button type="button" class="alat" @click="$refs.dialog.close()" :disabled="sibuk" aria-label="Tutup tinjauan"><x-ikon nama="close"/></button>
    </div>
    <dl class="rangkuman">
        <div><dt>Titik temuan</dt><dd><strong x-text="namaTitik"></strong><small x-text="koordinat"></small><small x-text="sumberTitik"></small></dd></div>
        <div><dt>Temuan</dt><dd x-text="namaJenis"></dd></div>
        <div x-show="foto.some(Boolean)"><dt>Foto</dt><dd class="pratinjau-foto">
            <template x-for="(f,i) in foto" :key="i"><span x-show="f">
                <template x-if="f?.url"><img :src="f.url" :alt="'Foto ' + (i+1)"></template>
                <span x-show="f && !f.url" x-text="'Foto ' + (i+1) + ' terlampir'"></span>
            </span></template>
        </dd></div>
        <div x-show="catatan.trim()"><dt>Keterangan</dt><dd class="teks-catatan" x-text="catatan"></dd></div>
    </dl>
    <p x-show="!belumPasti && !pesan" class="keterangan">Simulasi saja. Laporan ini tidak memanggil bantuan.</p>
    <p x-ref="pesan" class="salah" tabindex="-1" role="alert" x-text="pesan"></p>
    <div role="status" x-show="sibuk" class="proses"><span class="putar" aria-hidden="true"></span><span x-text="proses"></span></div>
    <div x-show="!sibuk" class="aksi-tinjau">
        <button x-show="!belumPasti" type="button" class="aksi garis" @click="$refs.dialog.close()">Ubah</button>
        <button x-show="!belumPasti && !perluEdit" type="button" class="aksi" @click="kirim()" :disabled="sibuk" aria-label="Kirim laporan sekarang">
            <x-ikon nama="send"/>Kirim Laporan
        </button>
        <button x-show="belumPasti" type="button" class="aksi" @click="cekBukti()" :disabled="sibuk">Periksa tiket</button>
    </div>
    <p class="keterangan" x-show="belumPasti">Tetap di halaman ini. Pemeriksaan tiket tidak mengirim ulang laporan.</p>
</dialog>
