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
                const [{default:data}, {default:relief}] = await Promise.all([
                    import('../geo/desa.json'), import('../geo/relief.png'),
                ]);
                if (!hidup) return;
                const daftar = data.features.map(f=>f.properties);
                if (daftar.length !== 30 || new Set(daftar.map(d=>d.id)).size !== 30 ||
                    daftar.some(d => !/^ID35\d{8}$/.test(d.id))) throw Error('Katalog tidak valid');
                this.desa = daftar.map(d=>({...d, indeks:[d.nama,d.alias,d.kecamatan,d.kabupaten,d.id].filter(Boolean).map(normal)})).sort(urut);
                const area = [[-8.5,112.30],[-7.5,113.60]];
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
        zoom(delta) { map?.zoomIn(delta); },
        destroy() { hidup=false; observer?.disconnect(); map?.remove(); },
    };
}
