<details class="rinci" data-riwayat>
    <summary>Sumber acuan 2023</summary>
    <p x-text="'Kerawanan historis · ' + (desaTerpilih.historis?.sumber || 'sumber belum tersedia') + ' · ' + (desaTerpilih.historis?.tanggal_referensi || 'periode tidak diketahui') + (desaTerpilih.historis?.diimpor_pada ? ' · diimpor ' + formatWaktu(desaTerpilih.historis.diimpor_pada) : ' · waktu impor belum tersedia')"></p>
    <p x-text="'Kode desa ' + desaTerpilih.kode + ' · Versi ' + (desaTerpilih.historis?.versi_dataset || 'belum tersedia')"></p>
    <div class="meters">
        <div class="meter-row"><div><span>Skor gabungan</span><strong x-text="skor2(desaTerpilih.skor)"></strong></div><span class="meter is-big" :style="`--v:${persen(desaTerpilih.skor)}%; --c:${warna(desaTerpilih.kelas)}`"><i></i></span></div>
        <div class="meter-row"><div><span>Kerentanan sebelum kebakaran</span><strong x-text="skor2(desaTerpilih.kerentanan)"></strong></div><span class="meter" :style="`--v:${persen(desaTerpilih.kerentanan)}%; --c:#4a5d58`"><i></i></span></div>
        <div class="meter-row"><div><span>Dampak teramati</span><strong x-text="skor2(desaTerpilih.dampak)"></strong></div><span class="meter" :style="`--v:${persen(desaTerpilih.dampak)}%; --c:#4a5d58`"><i></i></span></div>
    </div>
    <div class="detail-block">
        <h3>Faktor pembanding pada 2023</h3>
        <template x-if="penyebab(desaTerpilih).length"><ul class="cause-list"><template x-for="f in penyebab(desaTerpilih)" :key="f.judul"><li><strong x-text="f.judul"></strong><span x-text="f.jelas"></span><small x-text="'Di atas ' + f.persen + '% desa lain pada perbandingan faktor ini'"></small></li></template></ul></template>
        <p class="detail-lead" x-show="!penyebab(desaTerpilih).length" x-cloak>Tidak ada satu faktor yang sangat menonjol dibanding desa lain. Lihat angka rinci di bawah.</p>
    </div>
    <div x-data="{ kejadian: null }" x-effect="kejadian = waktuKejadianHistoris(desaTerpilih)">
        <template x-if="kejadian">
            <div class="detail-block">
                <h3>Kapan rawan terjadi?</h3>
                <p class="detail-lead">Kejadian yang dianalisis: <strong x-text="kejadian.tanggal"></strong>, pada <span x-text="kejadian.musim"></span>.<span x-show="kejadian.luas"> Citra Sentinel-2 menunjukkan sekitar <strong x-text="kejadian.luas + ' ha'"></strong> lahan desa ini terdampak<span x-show="kejadian.persenLuas !== null" x-text="' (' + kejadian.persenLuas + '% luas desa)'"></span>.</span> Waspadai masa kemarau, terutama saat beberapa hari tanpa hujan.</p>
            </div>
        </template>
    </div>
    <h3 class="detail-subhead">Angka rinci dari satelit</h3>
    <dl class="zone-facts"><template x-for="f in fakta(desaTerpilih)" :key="f[0]"><div><dt x-text="f[0]"></dt><dd><span x-text="formatAngka(f[1])"></span> <small x-text="f[2]"></small></dd></div></template></dl>
    <p class="inspector-disclaimer">Skor 2023 membandingkan kerentanan dan dampak antardesa saat itu. Sumber memperlakukan nilai kosong sebagai netral (0,5). Tanda — berarti data tidak tersedia.</p>
</details>
