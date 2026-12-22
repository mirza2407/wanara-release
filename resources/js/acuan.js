import L from 'leaflet';

export const area = [[-8.5,112.30],[-7.5,113.60]];

export async function dataAcuan() {
    const [{default:data}, {default:relief}] = await Promise.all([
        import('../geo/desa.json'), import('../geo/relief.png'),
    ]);
    const daftar = data.features.map(f=>f.properties);
    if (daftar.length !== 30 || new Set(daftar.map(d=>d.id)).size !== 30 ||
        daftar.some(d => !/^ID35[0-9]{8}$/.test(d.id))) throw Error('Katalog tidak valid');
    return {data, relief, daftar};
}

export function pasangAcuan(map, {data, relief}, gagal, titik) {
    map.setMaxBounds(area).setMaxZoom(15).setMinZoom(9);
    L.imageOverlay(relief, area, {interactive:false, pane:'tilePane'}).on('error',gagal).addTo(map);
    const batas = L.geoJSON(data, {interactive:false, style:{
        color:'#205c51', weight:1.45, fillColor:'#65b390', fillOpacity:.27, smoothFactor:.4,
    }}).addTo(map);
    const nama = L.layerGroup().addTo(map);
    const label = () => {
        nama.clearLayers();
        const tempat = [];
        const {x:w,y:h} = map.getSize();
        for (const {properties:d} of data.features) {
            const lokasi = L.latLng(d.label[1],d.label[0]);
            const {x,y} = map.latLngToContainerPoint(lokasi);
            if (x < 45 || x > w-45 || y < 18 || y > h-42 || (x>w-90 && y<106)) continue;
            if (titik && map.latLngToContainerPoint(titik).distanceTo([x,y])<64) continue;
            if (tempat.some(t=>Math.abs(t.x-x)<114 && Math.abs(t.y-y)<30)) continue;
            const tengah = Math.abs(x-w/2)<58 && Math.abs(y-h/2)<25;
            tempat.push({x,y});
            const teks = document.createElement('span');
            teks.textContent = d.nama;
            L.marker(lokasi, {interactive:false, keyboard:false, zIndexOffset:-1000,
                icon:L.divIcon({className:'label-desa',html:teks,iconSize:[114,24], iconAnchor:[57,tengah ? -12 : 12]})}).addTo(nama);
        }
    };
    if (!titik) map.fitBounds(batas.getBounds(),{padding:[14,14],animate:false});
    map.on('moveend resize',label);
    label();
}
