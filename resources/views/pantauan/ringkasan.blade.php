<div class="tempat">
    <div class="asal" x-text="lokasiPengguna && jenisLokasi === 'gps' ? 'Perkiraan lokasimu' : 'Tujuan pilihanmu'"></div>
    <h2 x-text="tujuan?.nama || desaTerpilih.nama"></h2>
    <p x-show="tujuan" x-text="'Ringkasan Desa ' + desaTerpilih.nama + ', sekitar titik tujuan'"></p>
    <p x-text="[desaTerpilih.kecamatan,desaTerpilih.kabupaten].filter(Boolean).join(', ')"></p>
    <p x-show="lokasiPengguna && jenisLokasi === 'gps' && hasilLokasi?.akurasi?.meter != null" x-text="'Ketelitian ±' + Math.ceil(hasilLokasi?.akurasi?.meter) + ' m'"></p>
</div>
@include('pantauan.peringatan')
<div class="jadwal" role="group" aria-label="Tanggal kunjungan">
    <button type="button" :aria-pressed="!tanggalPilih" @click="pilihTanggal(hariIni)">Hari ini</button>
    <button type="button" :aria-pressed="tanggalPilih === besok()" @click="pilihTanggal(besok())">Besok</button>
    <label :class="{dipilih:tanggalPilih && tanggalPilih !== besok()}">
        <span x-text="tanggalLokal(tanggalAktif())"></span>
        <input type="date" aria-label="Pilih tanggal kunjungan" :min="hariIni" :value="tanggalAktif()" @change="if($el.validity.valid && $el.value) pilihTanggal($el.value); $el.value=tanggalAktif()">
    </label>
</div>
@include('pantauan.cuaca')
<p class="akses-tujuan"><span x-show="tujuan">Titik ini tidak mewakili seluruh tempat wisata atau jalur perjalanan. </span>Konfirmasi akses ke pengelola sebelum berangkat.</p>
<section class="kelas-detail">
    <strong x-text="acuan(desaTerpilih)"></strong>
    <small x-show="desaTerpilih.kelas && desaTerpilih.a.Tanggal_Kebakaran === '2023-08-29'">Perbandingan 30 desa pada saat itu</small>
</section>
<section x-show="tema === 'riwayat'" class="nilai-riwayat" aria-label="Riwayat cuaca">
    <div>Riwayat · <span x-text="periode()"></span></div>
    <div class="baris"><span x-text="judulMetrik()"></span><strong x-text="nilaiTeks(desaTerpilih)"></strong></div>
    <template x-if="pesanRiwayat() || nilai(desaTerpilih) === null">
        <div class="status-riwayat">@include('pantauan.status-riwayat')</div>
    </template>
</section>
@include('pantauan.statistik')
<details class="rinci"><summary>Panduan keselamatan</summary>
    <ul class="locate-advice"><template x-for="langkah in panduan(null).langkah" :key="langkah"><li x-text="langkah"></li></template></ul>
    <a href="{{ route('evakuasi') }}" class="tautan">Jalur evakuasi</a> · <a href="tel:112" class="tautan">Darurat 112</a>
</details>
@include('pantauan.historis')
