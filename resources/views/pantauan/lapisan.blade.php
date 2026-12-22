<dialog class="lapis" x-ref="lapis" aria-labelledby="judul-lapis" @click.self="$el.close()">
    <div>
        <div class="baris"><h2 id="judul-lapis">Lapisan peta</h2><button class="alat" type="button" aria-label="Tutup lapisan" autofocus @click="$refs.lapis.close()"><x-ikon nama="close"/></button></div>
        <h3>Tampilan peta</h3>
        <div class="pilihan" role="group" aria-label="Tampilan peta">
            <button type="button" @click="gantiTema('ringkas')" :aria-pressed="tema === 'ringkas'">Ringkasan</button>
            <button type="button" @click="gantiTema('riwayat')" :aria-pressed="tema === 'riwayat'">Riwayat cuaca</button>
            <button type="button" @click="gantiTema('kelas')" :aria-pressed="tema === 'kelas'">Acuan 2023</button>
        </div>
        <div x-show="tema === 'riwayat'" class="pilih-riwayat">
            <label>Indikator cuaca
                <select :value="metrik" @change="metrik=$event.target.value; perbaruiGaya()">
                    <option value="fdi">Rata-rata FDI</option>
                    <option value="dry">Persentase hari kering</option>
                </select>
            </label>
            <div class="waktu-riwayat">
                <label>Tahun<select :value="tahun" @change="tahun=$event.target.value; muatRiwayat()">
                    <option value="">Semua</option>
                    @foreach(range(2020,2026) as $tahun)<option value="{{ $tahun }}">{{ $tahun }}</option>@endforeach
                </select></label>
                <label>Bulan<select x-model="bulan" @change="bulan=$event.target.value; muatRiwayat()">
                    <option value="">Semua</option>
                    <template x-for="(nama,i) in namaBulan" :key="nama">
                        <option :value="String(i+1).padStart(2,'0')" :disabled="tahun === '2026' && i === 11" x-text="nama"></option>
                    </template>
                </select></label>
            </div>
            <div class="aksi-periode"><span x-text="periode()"></span><button type="button" class="tautan" @click="resetRiwayat()">Atur ulang</button></div>
            <p>Data berakhir November 2026. Bandingkan periode dengan cakupan setara.</p>
        </div>
        <div x-show="tema === 'kelas'" x-cloak>
            <label><input type="checkbox" x-model="lapisan.desa" @change="aturLapisan('desa')">Kerawanan historis desa</label>
            <p>Acuan 29 Agustus 2023. Kondisi hari ini bisa berbeda.</p>
        </div>
        <label><input type="checkbox" aria-label="Bahaya cuaca terkini" disabled>Cuaca terkini belum tersedia</label>
        <h3>Peta dasar</h3>
        <div class="pilihan" role="group" aria-label="Peta dasar">
            @foreach(['topografi'=>'Topografi','jalan'=>'Jalan'] as $k=>$label)
                <button type="button" @click="gantiPeta('{{ $k }}')" :aria-pressed="petaDasar === '{{ $k }}'">{{ $label }}</button>
            @endforeach
        </div>
        <h3>Kejadian dan peringatan</h3>
        <label><input type="checkbox" x-model="lapisan.panas" @change="aturLapisan('panas')">Anomali panas satelit</label>
        <p>Lingkaran merah menunjukkan deteksi panas 72 jam terakhir. Kebakaran perlu dikonfirmasi. Tanpa deteksi pun kebakaran bisa terjadi.</p>
        <label><input type="checkbox" x-model="lapisan.laporan" @change="aturLapisan('laporan')">Laporan api terbuka (72 jam)</label>
        <p>Tanda seru menandai laporan terverifikasi di pusat desa untuk melindungi pelapor.</p>
        <label><input type="checkbox" x-model="lapisan.resmi" @change="aturLapisan('resmi')">Penanda peringatan resmi</label>
        <p>Peringatan aktif tetap tampil di atas peta.</p>
        <h3>Lokasi dan batas</h3>
        @foreach(['poi'=>'Titik wisata (POI)','wisata'=>'Zona wisata','air'=>'Sumber air dan logistik','titik'=>'Titik pusat desa','administrasi'=>'Batas administrasi','wilayah'=>'Wilayah analisis GEE','kejadian'=>'Lokasi analisis historis'] as $k=>$label)
            <label><input type="checkbox" x-model="lapisan.{{ $k }}" @change="aturLapisan('{{ $k }}')" :disabled="{{ match($k) {'poi'=>'!!statusPoi','wisata'=>'!!statusWisata','wilayah'=>'!wilayahTersedia','kejadian'=>'!analisis.length',default=>'false'} }}">{{ $label }}</label>
            @if($k==='poi')<p role="status" x-text="statusPoi"></p>@endif
            @if($k==='wisata')<p role="status" x-text="statusWisata"></p>@endif
        @endforeach
        <p>Kamera ungu menandai tempat wisata terverifikasi. Data air dan logistik perlu dikonfirmasi.</p>
        <p>Batas administrasi dari Lapak GIS 2024, bukan batas resmi TNBTS.</p>
        <a class="tautan" href="{{ route('metode') }}#dataset">Sumber dan batasan data</a>
        <section class="historical-analysis" x-show="analisis.length" x-cloak><div class="section-heading"><div><h2>Analisis historis GEE</h2><p>Nilai dari CSV yang diunggah pengelola; belum diverifikasi independen. Hotspot adalah jumlah deteksi piksel, bukan jumlah kejadian.</p></div></div><template x-for="(baris, index) in analisis" :key="index"><div class="analysis-result"><h3><span x-text="baris.Lokasi"></span> · <span x-text="baris.Tanggal_Kebakaran"></span></h3><dl class="analysis-metrics"><template x-for="kolom in kolomAnalisis" :key="kolom[0]"><div><dt x-text="kolom[1]"></dt><dd><span x-text="formatAngka(baris[kolom[0]])"></span> <small x-text="kolom[2]"></small></dd></div></template></dl></div></template></section>
    </div>
</dialog>
