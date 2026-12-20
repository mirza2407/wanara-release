<details class="rinci statistik-cuaca" @toggle="if ($el.open && !Object.keys(riwayat).length) muatRiwayat()">
    <summary>Riwayat cuaca</summary>
    <strong x-text="periode()"></strong>
    <template x-if="pesanRiwayat() || !riwayat[desaTerpilih.kode]">
        <div class="status-riwayat">@include('pantauan.status-riwayat')</div>
    </template>
    <template x-for="r in (riwayat[desaTerpilih.kode] ? [riwayat[desaTerpilih.kode]] : [])">
        <div>
            <p x-text="r?.rain_n && r.dry_days != null ? formatAngka(r.dry_days) + ' dari ' + formatAngka(r.rain_n) + ' hari tergolong kering (hujan di bawah 1 mm).' : 'Data hujan belum tersedia.'"></p>
            <p x-text="r?.cdd_max != null ? 'Terpanjang ' + formatAngka(r.cdd_max) + ' hari kering berturut-turut.' : 'Lama hari kering belum tersedia.'"></p>
            <p x-text="r?.fdi_mean != null ? 'Rata-rata FDI ' + desimal(r.fdi_mean) + ' poin.' : 'FDI belum tersedia.'"></p>
        </div>
    </template>
    <p>FDI adalah indeks bahaya cuaca berbasis aturan pada skala 0–100 poin. Rata-rata dihitung dari hari yang tersedia.</p>
    <template x-for="r in (riwayat[desaTerpilih.kode] ? [riwayat[desaTerpilih.kode]] : [])">
        <dl>
            <dt>Hari dalam periode</dt><dd x-text="formatAngka(r.expected)"></dd>
            <dt>Hari dengan FDI</dt><dd x-text="formatAngka(r.fdi_n)"></dd>
            <dt>FDI rata-rata / maksimum (poin)</dt><dd x-text="desimal(r.fdi_mean)+' / '+desimal(r.fdi_max)"></dd>
            <dt>FDI di atas 80</dt><dd x-text="cakupan(r.fdi80_days, r.fdi_n)"></dd>
            <dt>Hari kering (hujan &lt; 1 mm)</dt><dd x-text="cakupan(r.dry_days,r.rain_n)"></dd>
            <dt>Persentase hari kering</dt><dd x-text="r.dry_share == null ? '—' : desimal(100*r.dry_share)+'%'"></dd>
            <dt>CDD rata-rata / maksimum (hari)</dt><dd x-text="desimal(r.cdd_mean)+' / '+formatAngka(r.cdd_max)"></dd>
            <dt>CDD minimal 15 hari</dt><dd x-text="cakupan(r.cdd15_days,r.cdd_n)"></dd>
            <dt>CDD ≥ 15 dan FDI &gt; 80</dt><dd x-text="cakupan(r.joint_days,r.joint_n)"></dd>
        </dl>
    </template>
    <p>CDD menghitung hari kering berturut-turut, termasuk yang dimulai sebelum periode pilihan. Hitungan di atas menunjukkan hari, bukan jumlah kebakaran.</p>
    <p>Open-Meteo · ECMWF IFS · 15 grid untuk 30 desa. Riwayat berakhir November 2026. Bandingkan periode dengan cakupan setara.</p>
    <details class="rinci metadata-cuaca">
        <summary>Sumber dan waktu cuaca</summary>
        <p x-text="desaTerpilih.cuaca"></p>
        <p x-text="'Risiko dinamis · ' + (desaTerpilih.dinamis?.tersedia ? 'Lihat sumber' : 'Data Tidak Tersedia')"></p>
        <p x-show="desaTerpilih.dinamis?.tersedia" x-text="'CDD dan FDI · ' + (desaTerpilih.dinamis?.sumber || 'sumber belum tersedia') + ' · ' + formatWaktu(desaTerpilih.dinamis?.dihitung_pada)"></p>
        <p>CDD menghitung hari kering berturut-turut. Tanda ≥ menunjukkan batas bawah saat awal periode kering tidak diketahui.</p>
        <p>FDI menilai hari kering, kelembapan dan angin. Skor ini bukan probabilitas kebakaran.</p>
        <table><caption>Cuaca desa · waktu setempat</caption>
            <thead><tr><th>Periode</th><th>CDD</th><th>FDI</th></tr></thead>
            <tbody><template x-for="hari in hariCuaca()" :key="hari.label">
                <tr><th scope="row"><span x-text="hari.label"></span><small x-text="hari.tanggal"></small></th><td x-text="hari.cdd"></td><td x-text="hari.fdi"></td></tr>
            </template></tbody>
        </table>
        <p>Tanda — berarti data belum tersedia.</p>
        <template x-if="cuaca">
            <div>
                <p x-text="'Edisi ' + cuaca.edition + ' · Observasi hingga ' + cuaca.anchor"></p>
                <p x-text="'Batas data ' + formatWaktu(cuaca.cutoff)"></p>
                <p x-text="'ID perhitungan ' + cuaca.calculation_id"></p>
                <template x-for="hari in hariCuaca()" :key="hari.label">
                    <p x-text="hari.rincian"></p>
                </template>
            </div>
        </template>
    </details>
</details>
