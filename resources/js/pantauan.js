import { identifikasi, layerPoi, layerWisata, teksWisata } from './wilayah';
import kunjungan from './kunjungan';
import L from 'leaflet';
import riwayatCuaca from './riwayatCuaca';
import cuacaPublik from './cuacaPublik';

const textNode = (text) => { const el = document.createElement('span'); el.textContent = text; return el; };

const WARNA_KELAS = { Tinggi: '#c43d22', Sedang: '#dd9f17', Rendah: '#3f8f68' };
const WARNA_NETRAL = '#7b8a86';
const URUTAN_KELAS = ['Tinggi', 'Sedang', 'Rendah'];
const CATATAN_KELAS = { Tinggi: 'Skor relatif 0,66 ke atas', Sedang: 'Skor relatif 0,40–0,65', Rendah: 'Skor relatif di bawah 0,40' };
const PANDUAN_UMUM = {
    judul: 'Kelas risiko desa ini belum tersedia. Tetap berhati-hati.',
    langkah: ['Jangan membuat api unggun atau membakar sampah.', 'Matikan puntung rokok sepenuhnya.', 'Lihat asap atau api? Segera lapor.'],
};
// Faktor yang dibandingkan antar desa. arah 'tinggi' = makin besar makin rawan, 'rendah' = makin kecil makin rawan.
const FAKTOR = [
    { kunci: 'Fraksi_Rumput', arah: 'tinggi', judul: 'Banyak tutupan rumput/savana', jelas: 'Rumput kering cepat menyala dan merambat.' },
    { kunci: 'NDMI_sebelum', arah: 'rendah', judul: 'Vegetasi relatif kering', jelas: 'Kandungan air pada vegetasi (NDMI) rendah sebelum kebakaran.' },
    { kunci: 'Hujan_7_Hari_mm', arah: 'rendah', judul: 'Hujan sebelumnya sedikit', jelas: 'Curah hujan 7 hari (CHIRPS) rendah sehingga lahan kering.' },
    { kunci: 'Suhu_Permukaan_C', arah: 'tinggi', judul: 'Permukaan tanah panas', jelas: 'Suhu permukaan (MODIS) tinggi mempercepat pengeringan.' },
    { kunci: 'Lereng_derajat', arah: 'tinggi', judul: 'Lereng curam', jelas: 'Api merambat lebih cepat ke arah atas lereng.' },
    { kunci: 'Hotspot_Piksel', arah: 'tinggi', judul: 'Banyak titik panas terdeteksi', jelas: 'Satelit (VIIRS) merekam banyak deteksi panas saat kejadian 2023.' },
];
const gerakDikurangi = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const angka = (v) => (v === null || v === undefined || v === '' || !Number.isFinite(Number(v))) ? null : Number(v);

const daftar = (items) => Array.isArray(items) ? items.filter(Boolean) : [];
const bertitik = (item) => angka(item.latitude) !== null && angka(item.longitude) !== null;

function siapkanDesa(zona) {
    const a = zona.data_analisis || {};
    const kelas = zona.kelas || a.Kelas || null;
    return {
        kode: zona.kode,
        resmi: zona.siaga_aktif?.status === 'SIAGA_1',
        nama: zona.nama,
        laporan: Number(zona.jumlah_api_terverifikasi || 0),
        label: a.Label || zona.nama,
        kecamatan: a.Kecamatan || null,
        kabupaten: a.Kabupaten || null,
        kelas: URUTAN_KELAS.includes(kelas) ? kelas : null,
        skor: angka(a.Skor_Gabungan),
        kerentanan: angka(a.Skor_Kerentanan),
        dampak: angka(a.Skor_Dampak),
        a,
        historis: zona.kerawanan_historis,
        dinamis: zona.risiko_dinamis,
        cuaca: zona.kesegaran_data?.label || 'DATA CUACA BELUM TERSEDIA',
        lat: angka(zona.titik_tengah_lat),
        lng: angka(zona.titik_tengah_lng),
        deskripsi: zona.deskripsi_lokasi || '',
        jenisLahan: zona.jenis_lahan || '',
        geometri: zona.poligon_geojson || null,
    };
}

export default function pantauanPeta(zonas, hotspots, sumberAir, datasetUrl, izinServer, keputusan) {
    // Objek Leaflet disimpan di luar proxy reaktif Alpine.
    let map;
    const groups = {};
    const bases = {};
    const layerDesa = {};
    let markerLokasiPengguna = null;
    let sesiLokasi = 0;
    let requests = 0;
    const query = new URLSearchParams(location.search);
    let awal = query.get('desa') || query.get('zona');

    return {
        ...kunjungan(keputusan),
        ...cuacaPublik(izinServer),
        ...riwayatCuaca(),
        daftarBuka: false, awalSentuh: 0,
        desa: daftar(zonas).map(siapkanDesa),
        desaTerpilih: null,
        kelasAktif: null,
        pencarian: '',
        petaDasar: 'topografi',
        memuat: true, kesalahan: '', wilayahTersedia: false, analisis: [],
        lokasiPengguna: null, desaPengguna: null, memuatLokasi: false, luarWilayah: false, kesalahanLokasi: '',
        modeSimulasiKlik: false,
        jenisLokasi: 'gps', hasilLokasi: null, infoWisata: '', statusWisata: 'Memuat zona wisata…',
        statusPoi: 'Memuat titik wisata…',
        kelasList: URUTAN_KELAS.map(nama => ({ nama, kunci: nama.toLowerCase(), catatan: CATATAN_KELAS[nama] })),
        lapisan: { poi: true, laporan: false, wisata: true, administrasi: false, wilayah: false, desa: true, titik: false, air: false, panas: false, resmi: true, kejadian: false },
        kolomAnalisis: [['NDVI_sebelum', 'NDVI sebelum', ''], ['NDVI_sesudah', 'NDVI sesudah', ''], ['NDMI_sebelum', 'NDMI sebelum', ''], ['NDMI_sesudah', 'NDMI sesudah', ''], ['NBR_sebelum', 'NBR sebelum', ''], ['NBR_sesudah', 'NBR sesudah', ''], ['Hujan_Harian', 'Hujan harian', 'mm'], ['Hujan_7_Hari', 'Hujan 7 hari', 'mm'], ['Suhu_Permukaan', 'Suhu permukaan', '°C'], ['Jumlah_Hotspot_Piksel', 'Deteksi piksel VIIRS', '']],

        get daftarTampil() {
            const q = this.pencarian.trim().toLocaleLowerCase('id');
            return this.desa
                .filter(d => (!this.kelasAktif || d.kelas === this.kelasAktif))
                .filter(d => !q || `${d.nama} ${d.label} ${d.kode} ${d.kecamatan} ${d.kabupaten}`.toLocaleLowerCase('id').includes(q))
                .sort((a, b) => this.tema !== 'kelas' ? a.nama.localeCompare(b.nama, 'id') : (b.skor ?? -1) - (a.skor ?? -1));
        },

        tandaiSiaga() {
            if (!groups.resmi) return;
            groups.resmi.clearLayers();
            for (const d of this.desa) {
                if (!d.resmi || d.lat === null || d.lng === null) continue;
                const title = 'SIAGA 1 resmi aktif · ' + d.nama;
                L.marker([d.lat,d.lng], {title, alt:title, zIndexOffset:500,
                    icon:L.divIcon({className:'penanda-siaga',html:'S1',iconSize:[34,34]}),
                }).on('click',()=>this.pilihDesa(d.kode)).addTo(groups.resmi);
            }
            this.labelDesa();
        },

        init() {
            this.mulaiJam();
            this.$nextTick(() => {
                map = L.map('petaPantauan', { center: [-7.95, 112.95], zoom: 11, zoomControl: false, zoomSnap: 0.25, zoomAnimation: !gerakDikurangi(), scrollWheelZoom: false });
                L.control.zoom({ position: 'topright', zoomInTitle: 'Perbesar', zoomOutTitle: 'Perkecil' }).addTo(map);
                L.control.scale({ imperial: false, position: 'bottomleft' }).addTo(map);
                bases.topografi = L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', { referrerPolicy: 'origin', maxZoom: 17, attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors · SRTM, Sonny · © <a href="https://opentopomap.org/credits">OpenTopoMap</a> (<a href="https://opentopomap.org/about">CC BY-SA</a>)' });
                bases.jalan = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { referrerPolicy: 'origin', maxZoom: 19, attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors' });
                bases.topografi.on('tileerror', () => { if (this.petaDasar === 'topografi') { this.gantiPeta('jalan'); this.kesalahan = 'Peta topografi tidak tersedia. Peta jalan ditampilkan.'; } });
                bases.jalan.on('tileerror', () => { this.kesalahan = 'Sebagian peta dasar gagal dimuat. Batas dan desa tetap dapat dilihat.'; });
                bases.topografi.addTo(map);

                // Zoom dengan scroll baru aktif setelah peta diklik, supaya halaman tetap bisa di-scroll.
                map.on('click', (e) => {
                    map.scrollWheelZoom.enable();
                    if (this.modeSimulasiKlik) {
                        this.modeSimulasiKlik = false;
                        this.prosesLokasi(e.latlng.lat, e.latlng.lng, null, 'manual');
                    }
                });
                map.on('mouseout', () => map.scrollWheelZoom.disable());

                groups.desa = L.featureGroup().addTo(map);
                groups.nama = L.layerGroup().addTo(map);
                map.on('zoomend resize moveend', () => this.labelDesa());
                groups.titik = L.featureGroup();
                groups.panas = L.featureGroup();
                groups.air = L.featureGroup();
                groups.resmi = L.featureGroup().addTo(map);
                groups.laporan = L.featureGroup();
                this.desa.forEach(d => {
                    if (d.lat === null || d.lng === null) { return; }
                    const m = L.circleMarker([d.lat, d.lng], { radius: 5, color: '#fff', weight: 2, fillColor: '#172023', fillOpacity: 1 }).addTo(groups.titik);
                    m.bindTooltip(textNode(d.nama), { direction: 'top' });
                    m.on('click', () => this.pilihDesa(d.kode));
                    if (d.laporan > 0) {
                        const judul = d.nama + ' · ' + d.laporan + ' laporan api terverifikasi dalam 72 jam terakhir, masih terbuka. Penanda di pusat desa.';
                        L.marker([d.lat, d.lng], {
                            title: judul, bubblingMouseEvents: true,
                            icon: L.divIcon({ className: 'wanara-report', html: '!', iconSize: [24, 24] }),
                        }).bindPopup(textNode(judul)).addTo(groups.laporan);
                    }
                });
                daftar(hotspots).filter(bertitik).forEach(h => L.circleMarker([h.latitude, h.longitude], { radius: 5, color: '#a93632', fillOpacity: 0.7 }).bindTooltip(textNode('Anomali panas · kebakaran belum dikonfirmasi')).addTo(groups.panas));
                daftar(sumberAir).filter(bertitik).forEach(s => L.circleMarker([s.latitude, s.longitude], { radius: 5, color: '#276a8d', fillOpacity: 0.8 }).bindTooltip(textNode(`${s.nama} · data tersimpan belum diverifikasi`)).addTo(groups.air));

                this.tandaiSiaga();
                layerPoi().then(layer => {
                    layer?.eachLayer(marker => {
                        const p = marker.feature.properties;
                        const {lat,lng} = marker.getLatLng();
                        const d = this.desa.find(d => d.kode === p.kode_desa);
                        const wilayah = d ? [d.kecamatan,d.kabupaten].join(', ') : 'Desa perlu diperiksa';
                        const poi = {nama:p.nama, kode:p.kode, lat,lng,wilayah};
                        this.daftarPoi.push(poi);
                        marker.on('click', () => { if (!this.modeSimulasiKlik) this.pilihPoi(poi); });
                    });
                    this.statusPoi = layer ? '' : 'Belum ada POI wisata yang dipublikasikan.';
                    if (!layer) this.lapisan.poi = false;
                    groups.poi = layer;
                    this.aturLapisan('poi');
                }).catch(() => {
                    this.lapisan.poi = false;
                    this.statusPoi = 'Titik wisata gagal dimuat. Coba muat ulang.';
                });

                layerWisata(map).then(layer => {
                    this.statusWisata = layer ? '' : 'Zona wisata belum tersedia';
                    groups.wisata = layer;
                    this.aturLapisan('wisata');
                }).catch(() => { this.statusWisata = 'Zona wisata gagal dimuat. Muat ulang halaman untuk mencoba lagi.'; });
                this.muatDataset();
                this.siapkanPoligon();
                if (this.tema === 'riwayat') this.muatRiwayat();
            });
        },

        ulangi() {
            this.kesalahan = '';
            this.gantiPeta(this.petaDasar);
            this.muatDataset();
            this.siapkanPoligon();
        },
        bukaDaftar() {
            this.pencarian = '';
            this.bersihkanLokasi();
            this.modeSimulasiKlik = false;
            this.$refs.rail.scrollTop = 0;
            this.daftarBuka = true;
            this.fokusPencarian();
        },
        tutupPanel() {
            this.bersihkanLokasi();
            this.modeSimulasiKlik = this.daftarBuka = false;
            this.fokusPencarian();
        },
        fokusPencarian() {
            // Tunggu x-show menyelesaikan pergantian panel sebelum mengembalikan fokus.
            this.$nextTick(() => requestAnimationFrame(() => {
                if (this.desaTerpilih || this.lokasiPengguna || this.$refs.lapis.open) return;
                const sasaran = this.$refs.buka.offsetWidth ? this.$refs.buka : this.$refs.cari;
                sasaran.focus({preventScroll:true});
            }));
        },

        async siapkanPoligon() {
            try {
                if (this.desa.some(d => !d.geometri)) {
                    const response = await fetch('/api/v1/zones', { headers: { Accept: 'application/json' } });
                    if (!response.ok) { throw new Error('API desa gagal'); }
                    const payload = await response.json();
                    const peta = Object.fromEntries(daftar(payload?.data).map(z => [z.kode, z.poligon_geojson]));
                    this.desa.forEach(d => { d.geometri = d.geometri || peta[d.kode] || null; });
                }
                this.gambarDesa();
                if (awal && this.desa.some(d => d.kode === awal)) this.pilihDesa(awal);
                awal = null;
            } catch (error) {
                this.kesalahan = 'Poligon desa gagal dimuat. Daftar desa tetap bisa dipakai.';
            }
        },

        gambarDesa() {
            groups.desa.clearLayers();
            this.desa.forEach(d => {
                if (!d.geometri) { return; }
                const layer = L.geoJSON({ type: 'Feature', geometry: d.geometri, properties: {} }, { style: this.gaya(d) });
                layer.eachLayer(l => {
                    l.on('click', () => { if (!this.modeSimulasiKlik) this.pilihDesa(d.kode); });
                    l.on('mouseover', () => { if (this.desaTerpilih?.kode !== d.kode) { l.setStyle({ weight: 2.5, color: '#172023' }); } });
                    l.on('mouseout', () => l.setStyle(this.gaya(d)));
                    if (!L.Browser.mobile) l.bindTooltip(textNode(d.nama), { sticky: true });
                });
                layer.addTo(groups.desa);
                layerDesa[d.kode] = layer;
            });
            this.perbaruiGaya();
            this.fokusBromo();
            this.aturLapisan('desa');
        },

        labelDesa() {
            groups.nama.clearLayers();
            if (!this.lapisan.desa) return;
            const area = [];
            if (this.lapisan.resmi) {
                for (const d of this.desa) {
                    if (!d.resmi || d.lat === null || d.lng === null) continue;
                    const {x,y} = map.latLngToContainerPoint([d.lat,d.lng]);
                    area.push({x, y, w:18});
                }
            }
            const max = map.getSize();
            for (const d of this.desa) {
                if (d.lat === null || d.lng === null || !layerDesa[d.kode] || (this.kelasAktif && d.kelas !== this.kelasAktif)) continue;
                const titik = L.latLng(d.lat, d.lng);
                const offset = d.resmi && this.lapisan.resmi ? 32 : 0;
                const {x, y:cy} = map.latLngToContainerPoint(titik);
                const y = cy - offset;
                if (max.x < 900 && (this.desaTerpilih || this.lokasiPengguna) && y < 68) continue;
                const w = Math.ceil(d.nama.length * 3.7) + 11;
                if (x < w || x > max.x - w || y < 16 || y > max.y - 16) continue;
                if (area.some(p => Math.abs(x-p.x) < w+p.w && Math.abs(y-p.y) < 29)) continue;
                area.push({x, y, w});
                const teks = textNode(d.nama);
                const simbol = document.createElement('i');
                simbol.className = 'risk-glyph';
                simbol.dataset.kelas = d.kelas || '';
                if (this.tema === 'kelas') teks.prepend(simbol);
                L.marker(titik, { interactive: false, keyboard: false, zIndexOffset: -1000,
                    icon: L.divIcon({ html: teks, className: 'nama-peta', iconSize: [2*w,24], iconAnchor: [w,12+offset] }),
                }).addTo(groups.nama);
            }
        },

        gaya(d) {
            if (this.tema === 'ringkas') {
                const pilih = this.desaTerpilih?.kode === d.kode;
                return {color:pilih ? '#073c34' : '#556d69', weight:pilih ? 4 : 1.4,
                    fillColor:pilih ? '#2b7165' : '#dae4df', fillOpacity:pilih ? .24 : .28};
            }
            if (this.tema === 'riwayat') {
                const pilih = this.desaTerpilih?.kode === d.kode;
                return { color: pilih ? '#102c24' : '#486281', weight: pilih ? 3 : 1,
                    fillColor: this.tinta(d), fillOpacity: this.nilai(d) === null ? 0.38 : 0.82 };
            }
            const warna = WARNA_KELAS[d.kelas] || WARNA_NETRAL;
            const terpilih = this.desaTerpilih?.kode === d.kode;
            const redup = this.kelasAktif && d.kelas !== this.kelasAktif;
            if (terpilih) { return { color: '#172023', weight: 3, fillColor: warna, fillOpacity: 0.72 }; }
            if (redup) { return { color: '#9aa7a2', weight: 0.6, fillColor: '#9aa7a2', fillOpacity: 0.07 }; }
            return { color: warna, weight: 1.4, fillColor: warna, fillOpacity: 0.42 };
        },

        perbaruiGaya() {
            if (!groups.nama) return;
            this.labelDesa();
            this.desa.forEach(d => {
                const layer = layerDesa[d.kode]; if (!layer) { return; }
                layer.setStyle(this.gaya(d));
                const label = this.tema === 'riwayat'
                    ? [this.periode(), this.judulMetrik(), this.nilaiTeks(d)].join(' · ')
                    : 'Kerawanan 2023 · ' + (d.kelas || 'Belum dinilai');
                layer.eachLayer(l => l.getTooltip() && l.setTooltipContent(textNode(d.nama + ' · ' + (this.tema === 'ringkas' ? d.kecamatan : label))));
                if (this.desaTerpilih?.kode === d.kode) { layer.bringToFront(); }
            });
        },

        saring(kelas) {
            this.kelasAktif = this.kelasAktif === kelas ? null : kelas;
            if (this.desaTerpilih && this.kelasAktif && this.desaTerpilih.kelas !== this.kelasAktif) { this.desaTerpilih = null; }
            this.perbaruiGaya();
            const sasaran = this.desa.filter(d => !this.kelasAktif || d.kelas === this.kelasAktif).map(d => layerDesa[d.kode]).filter(Boolean);
            if (sasaran.length) { this.sesuaikan(L.featureGroup(sasaran).getBounds(), 13); }
        },

        pilihDesa(kode, geser = true) {
            awal = null;
            if (geser) this.bersihkanLokasi();
            this.luas = false;
            this.daftarBuka = this.modeSimulasiKlik = false;
            this.desaTerpilih = this.desa.find(d => d.kode === kode) || null;
            this.perbaruiGaya();
            if (!this.desaTerpilih) return;
            this.muatCuaca(kode);
            this.periksaPeringatan();
            if (geser && layerDesa[kode]) this.sesuaikan(layerDesa[kode].getBounds(), 14);
            this.$nextTick(() => {
                if (this.desaTerpilih?.kode !== kode) return;
                this.$refs.rail.scrollTop = 0;
                this.$refs.rail.querySelectorAll('details').forEach(el => el.open = false);
                this.$refs.kembali.focus({ preventScroll: true });
            });
        },
        tutupDetail() { this.desaTerpilih = null; this.muatCuaca(null); this.perbaruiGaya(); },

        sesuaikan(bounds, maksimum) {
            if (!map || !bounds.isValid()) return;
            const lebar = map.getSize().x;
            const kecil = lebar < 900;
            const tinggi = map.getSize().y;
            const ruangBawah = this.tema === 'riwayat' ? Math.min(tinggi * 0.42, 225) : 145;
            const opsi = {
                paddingTopLeft: kecil ? [16, this.desaTerpilih || this.lokasiPengguna ? Math.min(60, tinggi * 0.1) : 118] : [this.$refs.rail.parentElement.offsetWidth + 54, 42],
                paddingBottomRight: kecil ? [56, this.desaTerpilih || this.lokasiPengguna ? Math.min(tinggi * 0.76,470) + Math.min(32, tinggi * .08) : ruangBawah] : [94, 112],
                maxZoom: maksimum, animate: !gerakDikurangi(), duration: 0.45,
            };
            map.fitBounds(bounds, opsi);
        },

        persen(v) { return v === null || v === undefined ? 0 : Math.round(Math.max(0, Math.min(1, v)) * 100); },
        skor2(v) { return v === null || v === undefined ? '—' : Number(v).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
        warna(kelas) { return WARNA_KELAS[kelas] || WARNA_NETRAL; },
        fakta(d) {
            const a = d?.a || {};
            return [
                ['Suhu permukaan', a.Suhu_Permukaan_C, '°C'], ['Kemiringan lereng', a.Lereng_derajat, '°'],
                ['Hujan 7 hari', a.Hujan_7_Hari_mm, 'mm'], ['NDMI sebelum', a.NDMI_sebelum, ''],
                ['Perubahan NBR (dNBR)', a.dNBR, ''], ['Deteksi piksel VIIRS', a.Hotspot_Piksel, ''],
            ];
        },

        async muatDataset() {
            const request = ++requests;
            this.memuat = true; this.kesalahan = this.kesalahan || '';
            try {
                const response = await fetch(datasetUrl, { headers: { Accept: 'application/json' }, signal: AbortSignal.timeout(20000) });
                if (!response.ok) { throw new Error('metadata'); }
                const payload = await response.json();
                if (!payload.data || typeof payload.data !== 'object' || Array.isArray(payload.data) || !payload.tautan?.geojson) { throw new Error('Format API tidak valid'); }
                const [boundaryResponse, areaResponse] = await Promise.all([fetch(payload.tautan.geojson, { signal: AbortSignal.timeout(30000) }), payload.tautan.wilayah ? fetch(payload.tautan.wilayah, { signal: AbortSignal.timeout(30000) }) : null]);
                if (!boundaryResponse.ok || (areaResponse && !areaResponse.ok)) { throw new Error('boundary'); }
                const boundary = await boundaryResponse.json();
                const area = areaResponse ? await areaResponse.json() : null;
                if (request !== requests) { return; }
                const buat = (geojson, color, label) => L.geoJSON(geojson, { style: { color, weight: 1.5, fillColor: color, fillOpacity: 0.035 }, interactive: false });
                if (groups.administrasi) { groups.administrasi.remove(); }
                groups.administrasi = buat(boundary, '#697d77', 'Batas administrasi lampiran');
                this.aturLapisan('administrasi');
                if (groups.wilayah) { groups.wilayah.remove(); }
                this.wilayahTersedia = Boolean(area);
                if (area) { groups.wilayah = buat(area, '#1b6c63', 'Wilayah analisis GEE'); this.aturLapisan('wilayah'); }
                this.analisis = daftar(payload?.analisis?.baris);
                if (groups.kejadian) { groups.kejadian.remove(); }
                groups.kejadian = L.featureGroup();
                this.aturLapisan('kejadian');
                this.analisis.filter(r => angka(r.Latitude) !== null && angka(r.Longitude) !== null).forEach(r => L.circleMarker([r.Latitude, r.Longitude], { radius: 8, color: '#172023', weight: 2, fillColor: '#c43d22', fillOpacity: 0.9 }).bindTooltip(textNode(`${r.Lokasi} · referensi historis ${r.Tanggal_Kebakaran}`)).addTo(groups.kejadian));
            } catch (error) {
                if (request === requests) { this.kesalahan = 'Batas peta gagal dimuat.'; }
            } finally { if (request === requests) { this.memuat = false; } }
        },

        
        lokasiSaya() {
            this.modeSimulasiKlik = false;
            this.bersihkanLokasi();
            if (!window.isSecureContext || !navigator.geolocation) {
                this.kesalahanLokasi = 'GPS tidak tersedia. Pilih titik pada peta secara manual.';
                return;
            }
            const sesi = ++sesiLokasi;
            this.memuatLokasi = true;
            navigator.geolocation.getCurrentPosition(pos => {
                if (sesi === sesiLokasi) this.prosesLokasi(pos.coords.latitude, pos.coords.longitude, Number.isFinite(pos.coords.accuracy) ? pos.coords.accuracy : null, 'gps');
            }, err => {
                if (sesi !== sesiLokasi) return;
                this.memuatLokasi = false;
                this.kesalahanLokasi = (err.code === 1 ? 'Izin lokasi ditolak.' : err.code === 3 ? 'Waktu pencarian habis.' : 'Lokasi tidak tersedia.') + ' Cari tujuan atau pilih di peta.';
            }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
        },

        batalPosisi() {
            awal = null;
            ++sesiLokasi;
            this.modeSimulasiKlik = this.memuatLokasi = false;
        },

        bersihkanLokasi() {
            this.batalPosisi();
            this.alasanPosisi = '';
            this.kandidat = [];
            this.tujuan = null;
            this.luas = false;
            this.daftarBuka = this.memuatLokasi = false;
            this.kesalahanLokasi = '';
            this.lokasiPengguna = this.desaPengguna = this.hasilLokasi = null;
            this.luarWilayah = false;
            this.tutupDetail();
            markerLokasiPengguna?.remove();
            markerLokasiPengguna = null;
        },

        aktifkanPilihLokasi() {
            const aktif = this.modeSimulasiKlik;
            this.bersihkanLokasi();
            this.modeSimulasiKlik = !aktif;
        },

        async prosesLokasi(lat, lng, akurasi, jenis, tujuan = null) {
            this.bersihkanLokasi();
            const sesi = ++sesiLokasi;
            this.memuatLokasi = true;
            try {
                const hasil = await identifikasi(lat, lng, akurasi);
                if (sesi !== sesiLokasi) return;
                this.jenisLokasi = jenis;
                this.tujuan = tujuan;
                this.hasilLokasi = hasil;
                this.lokasiPengguna = { lat, lng, akurasi };
                this.infoWisata = teksWisata(hasil);
                this.$refs.rail.scrollTop = 0;
                this.desaPengguna = this.posisi(hasil,jenis,akurasi);
                this.luarWilayah = hasil.status === 'di_luar_cakupan';
                const judul = tujuan?.nama || this.desaPengguna?.nama || this.alasanPosisi;
                markerLokasiPengguna = L.circleMarker([lat, lng], {
                    radius: 9, color: '#fff', weight: 3, fillColor: jenis === 'gps' ? '#2563eb' : '#633e92', fillOpacity: 1,
                    pane: 'markerPane',
                }).addTo(map);
                if (jenis !== 'gps') this.sesuaikan(L.latLngBounds([[lat, lng], [lat, lng]]), 14);
                else if (layerDesa[this.desaPengguna?.kode]) this.sesuaikan(layerDesa[this.desaPengguna.kode].getBounds(), 14);
                markerLokasiPengguna.bindPopup(textNode(judul + ' · ' + this.infoWisata));
                if (this.desaPengguna) this.pilihDesa(this.desaPengguna.kode, false);
                else this.$nextTick(() => {
                    if (sesi === sesiLokasi && this.lokasiPengguna) this.$refs.kembali.focus({preventScroll:true});
                });
            } catch {
                if (sesi === sesiLokasi) this.kesalahanLokasi = 'Pemeriksaan lokasi gagal. Periksa koneksi atau pilih desa dari daftar.';
            } finally {
                if (sesi === sesiLokasi) this.memuatLokasi = false;
            }
        },

        formatWaktu(iso) {
            if (typeof iso !== 'string' || !iso.trim()) { return 'belum tersedia'; }
            const waktu = new Date(iso);
            if (Number.isNaN(waktu.getTime())) { return 'belum tersedia'; }
            return waktu.toLocaleString('id-ID', { timeZone: 'Asia/Jakarta' }) + ' WIB';
        },

        // Panduan umum tidak ditentukan oleh skor historis.
        panduan() { return PANDUAN_UMUM; },

        // Faktor penyebab rawan: dibandingkan dengan desa lain, hanya yang menonjol (>= persentil 66).
        penyebab(d) {
            if (!d) { return []; }
            const hasil = [];
            FAKTOR.forEach(f => {
                const nilai = angka(d.a?.[f.kunci]);
                if (nilai === null) { return; }
                const semua = this.desa.map(x => angka(x.a?.[f.kunci])).filter(v => v !== null);
                if (semua.length < 5) { return; }
                const lebihRawan = semua.filter(v => f.arah === 'tinggi' ? v < nilai : v > nilai).length;
                const persen = Math.round((lebihRawan / (semua.length - 1)) * 100);
                if (persen >= 66) { hasil.push({ judul: f.judul, jelas: f.jelas, persen: Math.min(persen, 100) }); }
            });
            return hasil.sort((a, b) => b.persen - a.persen).slice(0, 3);
        },

        // Waktu kejadian historis & musimnya.
        waktuKejadianHistoris(d) {
            const tgl = d?.a?.Tanggal_Kebakaran;
            if (!tgl) { return null; }
            const waktu = new Date(`${tgl}T00:00:00Z`);
            if (Number.isNaN(waktu.getTime()) || waktu.toISOString().slice(0, 10) !== tgl) { return null; }
            const bulan = waktu.getUTCMonth() + 1;
            const luas = angka(d.a.Luas_dNBR_ge_0_27_ha);
            const fraksi = angka(d.a.Fraksi_dNBR_ge_0_27);
            return {
                tanggal: waktu.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' }),
                musim: bulan >= 6 && bulan <= 10 ? 'musim kemarau' : 'musim hujan',
                luas: luas === null ? null : Math.round(luas).toLocaleString('id-ID'),
                persenLuas: fraksi === null ? null : Math.round(fraksi * 100),
            };
        },

        aturLapisan(nama) { if (nama === 'desa' || nama === 'resmi') this.labelDesa(); const layer = groups[nama]; if (layer && map) { if (this.lapisan[nama]) { layer.addTo(map); } else { layer.remove(); } } },
        gantiPeta(nama) { if (!map || !bases[nama]) { return; } Object.values(bases).forEach(l => l.remove()); this.petaDasar = nama; bases[nama].addTo(map); },
        fokusBromo() { const b = groups.desa?.getBounds(); if (b && b.isValid()) { this.sesuaikan(b, 12); } else { map?.setView([-7.95, 112.95], 11); } },
        formatAngka(value) { return value === null || value === undefined ? '—' : Number(value).toLocaleString('id-ID', { maximumFractionDigits: 3 }); },
        destroy() { this.batalRiwayat(); requests++; ++sesiLokasi; this.muatCuaca(null); map?.remove(); },
    };
}
