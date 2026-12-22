import { area, dataAcuan } from './acuan';
import L from 'leaflet';

// No joins with the exercise database. The lookup key is HDX adm4_srcid.
const urut = (a, b) => a.nama.localeCompare(b.nama, 'id') || a.kabupaten.localeCompare(b.kabupaten, 'id');
const normal = s => s.toLowerCase().replace(/[^a-z0-9]+/g, '');

export default function jelajah() {
    let map, batas, observer, label, hidup = true;
    const bidang = new Map();
    const gaya = dipilih => ({
        weight: dipilih ? 3 : 1.5, color: dipilih ? '#07384b' : '#205c51',
        fillColor: dipilih ? '#2185c0' : '#65b390', fillOpacity: dipilih ? .43 : .27,
        smoothFactor: .4,
    });

    function tulisNama(desa, aktif) {
        label.clearLayers();
        const ruang = [];
        const urutan = [aktif, 'ID3508160012', 'ID3513010001', 'ID3508160013', 'ID3507100017'];
        const prioritas = d => urutan.includes(d.id) ? urutan.indexOf(d.id) : 10;
        for (const d of [...desa].sort((a,b) => prioritas(a)-prioritas(b))) {
            const [lng,lat] = d.label;
            const {x,y} = map.latLngToContainerPoint([lat,lng]);
            const w = d.nama.length * 3.95 + 10;
            if (ruang.some(p => Math.abs(x-p.x)<p.w+w && Math.abs(y-p.y)<27)) continue;
            ruang.push({x,y,w});
            const teks = document.createElement('span');
            teks.textContent = d.nama;
            const className = d.id === aktif ? 'label-desa fokus-desa' : 'label-desa';
            L.marker([lat,lng], {interactive:false,keyboard:false,icon:L.divIcon({
                className, html:teks, iconSize:[w*2,24], iconAnchor:[w,12],
            })}).addTo(label);
        }
    }

    return {
        desa: [], kueri: '', pilihan: null, siap: false, luas: false, buka: false, gagal: false,
        get hasil() {
            const kata = this.kueri.toLowerCase().trim().split(/\s+/).map(normal);
            return this.desa.filter(d => kata.every(s => d.indeks.some(item=>item.includes(s))));
        },
        async init() {
            try {
                const {data, relief, daftar} = await dataAcuan();
                if (!hidup) return;
                this.desa = daftar.map(d=>({...d, indeks:[d.nama,d.alias,d.kecamatan,d.kabupaten,d.id].filter(Boolean).map(normal)})).sort(urut);
                map = L.map(this.$refs.peta, {
                    zoomControl:false, attributionControl:false, zoomSnap:.1, zoomDelta:.5,
                    minZoom:9, maxZoom:15, maxBounds:area, maxBoundsViscosity:1,
                    zoomAnimation:false, fadeAnimation:false,
                });
                L.imageOverlay(relief, area, {interactive:false, pane:'tilePane'}).addTo(map)
                    .on('error',()=>{ this.gagal=true; });
                label = L.layerGroup().addTo(map);
                batas = L.geoJSON(data, {
                    style:()=>gaya(false),
                    onEachFeature:(f,l)=>{
                        const d = f.properties;
                        bidang.set(d.id,l);
                        l.on('click',()=>this.pilih(d));
                    },
                }).addTo(map);
                this.siap = true;
                map.on('moveend',()=>tulisNama(daftar,this.pilihan?.id));
                observer = new ResizeObserver(()=>{map.invalidateSize({pan:false}); this.fokus();});
                observer.observe(this.$refs.peta);
                this.fokus();
                const awal = this.desa.find(d=>'#'+d.id===window.location.hash);
                if (awal) this.pilih(awal);
            } catch {
                this.gagal = true;
            }
        },
        fokus() {
            if (!this.siap) return;
            const obyek = this.pilihan ? bidang.get(this.pilihan.id) : batas;
            map.fitBounds(obyek.getBounds(), {paddingTopLeft:[20,22],paddingBottomRight:[40,40],maxZoom:13,animate:false});
            tulisNama(this.desa,this.pilihan?.id);
        },
        pilih(d) {
            this.luas=false;
            this.buka=false;
            if (this.pilihan) bidang.get(this.pilihan.id).setStyle(gaya(false));
            this.pilihan=d;
            bidang.get(d.id).setStyle(gaya(true)).bringToFront();
            this.$nextTick(()=>{
                this.$refs.profil.scrollTop=0;
                this.$refs.profil.querySelector('h2')?.focus({preventScroll:true});
                this.fokus();
            });
        },
        kembali(cari=false) {
            if (this.pilihan) bidang.get(this.pilihan.id).setStyle(gaya(false));
            this.luas=false;
            this.pilihan=null;
            this.kueri='';
            this.buka=cari;
            this.$nextTick(()=>{
                this.fokus();
                if (cari) this.$refs.cari.focus();
                else this.$refs.cari.blur();
            });
        },
        infoLokasi: '', melacak: false,
        posisiSaya() {
            if (!this.siap || this.melacak || !this.$root.querySelector('.lokasi-acuan')) return;
            if (!window.isSecureContext || !navigator.geolocation) {
                this.infoLokasi = 'Lokasi tidak tersedia. Cari desa secara manual.';
                return;
            }
            if (!window.confirm('Pusatkan peta sekali pada lokasi perangkat? Posisi hanya dipakai di layar ini dan tidak menjadi titik laporan.')) return;
            this.melacak = true;
            this.infoLokasi = 'Mencari lokasi…';
            navigator.geolocation.getCurrentPosition(({coords})=>{
                this.melacak = false;
                if (!hidup) return;
                const posisi = [coords.latitude,coords.longitude];
                if (!L.latLngBounds(area).contains(posisi)) {
                    this.infoLokasi = 'Lokasi di luar peta. Cari desa secara manual.';
                    return;
                }
                this.kembali();
                this.$nextTick(()=>map.setView(posisi,12,{animate:false}));
                this.infoLokasi = 'Peta dipusatkan pada perkiraan posisi perangkat.';
            },()=>{
                this.melacak = false;
                this.infoLokasi = 'Lokasi tidak tersedia. Cari desa secara manual.';
            },{enableHighAccuracy:false,timeout:8000,maximumAge:0});
        },
        zoom(delta) { map?.zoomIn(delta); },
        destroy() { hidup=false; observer?.disconnect(); map?.remove(); },
    };
}
