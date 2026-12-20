<section class="peringatan-desa" :class="{'siaga-desa':desaTerpilih.resmi}" aria-live="polite">
    <template x-if="desaTerpilih.resmi">
        <div>
            <strong><x-ikon nama="bell"/> SIAGA 1 · Peringatan aktif saat ini</strong>
            <details>
                <summary>Lihat arahan resmi</summary>
                <p x-text="'Desa ' + desaTerpilih.nama + ' · Admin WANARA'"></p>
                <p x-text="peringatan[desaTerpilih.kode]?.waktu ? 'Disetujui ' + jamWib(peringatan[desaTerpilih.kode].waktu) : 'Waktu persetujuan tidak tersedia'"></p>
                {{-- Arahan baku SIAGA_1 dari LayananSiaga, tanpa catatan internal. --}}
                <p>Dilarang keras membuat api terbuka sampai status dicabut. Siapkan masker dan ketahui jalur keluar.</p>
                <a href="{{ route('notifikasi') }}">Lihat siaran publik</a>
            </details>
        </div>
    </template>
    <template x-if="!desaTerpilih.resmi && !gagalPeriksa">
        <div>
            <strong>Tidak ada peringatan aktif yang tercatat</strong>
            <small x-text="'Diperiksa ' + jamWib(diperiksa)"></small>
        </div>
    </template>
    <template x-if="gagalPeriksa">
        <div>
            <strong x-text="desaTerpilih.resmi ? 'Pembaruan belum berhasil' : 'Peringatan belum dapat diperiksa'"></strong>
            <small x-show="desaTerpilih.resmi" x-text="'Terakhir diketahui ' + jamWib(diperiksa)"></small>
            <button type="button" class="tautan" :disabled="memeriksa" @click="periksaPeringatan()" x-text="memeriksa ? 'Memeriksa…' : 'Coba lagi'"></button>
        </div>
    </template>
    <small x-show="tanggalPilih">Status saat ini bisa berubah sebelum kunjungan.</small>
</section>
