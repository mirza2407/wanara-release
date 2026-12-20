<section class="cuaca" aria-live="polite">
    <h3 x-text="tanggalPilih ? 'Bahaya kebakaran · ' + tanggalLokal(tanggalAktif()) : 'Bahaya kebakaran hari ini'"></h3>
    <small>Pengaruh cuaca · WIB</small>
    <strong>Belum bisa dinilai</strong>
    <p x-text="pesanKunjungan()"></p>
    <button type="button" class="tautan" x-show="gagalCuaca" @click="muatCuaca(desaTerpilih.kode)">Coba lagi</button>
</section>
