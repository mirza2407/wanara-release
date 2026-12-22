import L from 'leaflet';
import { dataAcuan, pasangAcuan } from './acuan';
import { layerWisata } from './wilayah';

// The same local administrative layer serves the officer's point and the admin overview.
// No tile request to a third party is needed to display a private location.
export default function petaKerja(titik = null, acuan = true) {
    let peta, batas, nama, pengamat, permintaan, wisata, jalan;
    return {
        memuat: true, gagal: false, info: '',
        jalanAktif: false, wisataAktif: false, statusWisata: '', gagalJalan: false,
        petaJalan() {
            if (!jalan) {
                jalan = L.layerGroup();
            }
            this.gagalJalan = false;
            this.jalanAktif = !this.jalanAktif;
            if (this.jalanAktif) jalan.addTo(peta);
            else jalan.remove();
        },
        async zonaWisata() {
            if (this.statusWisata === 'Memuat…') return;
            this.statusWisata = 'Memuat…';
            try {
                wisata ??= await layerWisata(peta);
                if (!wisata) {
                    this.statusWisata = 'Zona wisata belum tersedia.';
                    return;
                }
                this.wisataAktif = !this.wisataAktif;
                if (this.wisataAktif) wisata.addTo(peta);
                else wisata.remove();
                this.statusWisata = '';
            } catch {
                this.statusWisata = 'Zona wisata gagal dimuat.';
            }
        },
        init() {
            this.$nextTick(() => {
                peta = L.map(this.$refs.kanvas, {
                    attributionControl: false, scrollWheelZoom: false, zoomControl: false,
                    zoomSnap: 0.25, zoomAnimation: false, fadeAnimation: false,
                }).setView(titik || [-7.965,112.968], titik ? (acuan ? 11.5 : 13) : 10);
                L.control.zoom({ position: 'topright', zoomInTitle: 'Perbesar', zoomOutTitle: 'Perkecil' }).addTo(peta);
                if (titik) {
                    L.marker(titik, { title: 'Titik laporan', keyboard: false,
                        icon: L.divIcon({ className:'penanda-tugas', iconSize:[32,32], iconAnchor:[16,32],
                            html:'<svg width="32" height="34" viewBox="0 0 32 34" aria-hidden="true"><g transform="translate(16 15) scale(0.8)"><path d="M0 21 -11 10 C-19 2 -16 -15 0 -15 S19 2 11 10 Z" fill="#102c24" stroke="white" stroke-width="2" stroke-linejoin="round"/><circle r="6" fill="white"/></g></svg>' }),
                    }).addTo(peta);
                }
                batas = L.featureGroup().addTo(peta);
                nama = L.layerGroup().addTo(peta);
                pengamat = new ResizeObserver(() => peta.invalidateSize());
                pengamat.observe(this.$refs.kanvas);
                this.muat();
            });
        },
        async muat() {
            this.memuat = true;
            this.gagal = false;
            permintaan = new AbortController();
            const waktu = setTimeout(() => permintaan.abort(), 15000);
            try {
                if (acuan) {
                    const sumber = await dataAcuan();
                    if (permintaan.signal.aborted) return;
                    pasangAcuan(peta, sumber, ()=>{ this.info='Relief tidak tersedia'; }, titik);
                    this.info = 'BPS / HDX · April 2020 · Copernicus';
                    return;
                }
                const hasil = await fetch('/api/v1/zones', {
                    cache:'no-store', headers:{ Accept:'application/json' }, signal:permintaan.signal,
                });
                if (!hasil.ok) throw new Error();
                const { data } = await hasil.json();
                if (!Array.isArray(data)) throw new Error();
                batas.clearLayers();
                nama.clearLayers();
                peta.off('moveend', this.label);
                const daftar = data.filter(z => z.jenis_wilayah === 'desa' && z.poligon_geojson);
                for (const z of daftar) {
                    const teks = document.createElement('span');
                    teks.textContent = z.nama;
                    L.geoJSON(z.poligon_geojson, {style: {
                        color:'#37765d', weight:1.4, fillColor:'#91c9a8', fillOpacity:0.34,
                    }}).bindTooltip(teks, {sticky:true}).addTo(batas);
                }
                if (!titik && batas.getBounds().isValid()) peta.fitBounds(batas.getBounds(), {padding:[14,14]});
                this.info = daftar.length ? 'Batas sintetis · Simulasi' : 'Batas desa belum tersedia';
                this.label = () => {
                    nama.clearLayers();
                    const tempat = [];
                    const { x: w, y: h } = peta.getSize();
                    for (const z of daftar) {
                        if (z.titik_tengah?.lat == null || z.titik_tengah?.lng == null) continue;
                        const lokasi = L.latLng(z.titik_tengah);
                        const { x, y } = peta.latLngToContainerPoint(lokasi);
                        if (x < 49 || x > w-49 || y < 16 || y > h-40 || (x > w-100 && y < 108)) continue;
                        if (titik && peta.latLngToContainerPoint(titik).distanceTo([x,y]) < 62) continue;
                        if (tempat.some(t => Math.abs(t.x-x)<108 && Math.abs(t.y-y)<32)) continue;
                        tempat.push({x,y});
                        const teks = document.createElement('span');
                        teks.textContent = z.nama;
                        L.marker(lokasi, {interactive:false, keyboard:false, icon:L.divIcon({
                            className:'label-tugas',html:teks,iconSize:[100,24],
                        })}).addTo(nama);
                    }
                };
                this.label();
                peta.on('moveend', this.label);
            } catch {
                this.gagal = true;
            } finally {
                clearTimeout(waktu);
                this.memuat = false;
            }
        },
        destroy() {
            permintaan?.abort();
            pengamat?.disconnect();
            peta?.remove();
        },
    };
}
