import L from 'leaflet';

async function baca(url, opsi = {}) {
    const respons = await fetch(url, {
        ...opsi,
        cache: 'no-store',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        signal: typeof AbortSignal !== 'undefined' && AbortSignal.timeout ? AbortSignal.timeout(15000) : undefined,
    });
    if (!respons.ok) throw new Error('Data wilayah tidak dapat dimuat.');
    return respons.json();
}

// Tolak juga respons lama yang belum mengikuti aturan publikasi server.
const poiTerbit = p => p?.aktif === true && p.status_verifikasi === 'terverifikasi';

function fiturPoiTerbit(fitur) {
    const titik = fitur?.geometry;
    if (typeof fitur?.properties?.nama !== 'string' || !fitur.properties.nama.trim() || !poiTerbit(fitur?.properties) || titik?.type !== 'Point' ||
        !Array.isArray(titik.coordinates) || titik.coordinates.length !== 2) return false;
    const [lng, lat] = titik.coordinates;
    return Number.isFinite(lng) && Math.abs(lng) <= 180 && Number.isFinite(lat) && Math.abs(lat) <= 90;
}

export async function identifikasi(latitude, longitude, akurasi_gps, peta) {
    const hasil = await baca('/api/v1/locations/resolve', {
        method: 'POST',
        body: JSON.stringify({ latitude, longitude, akurasi_gps, peta }),
    });
    const data = hasil.data;
    const poi = data.poi_terdekat;
    if (poi && (!poiTerbit(poi) || !Number.isFinite(poi.jarak_meter) || poi.jarak_meter < 0)) {
        data.poi_terdekat = null;
        data.kedekatan_poi = { status: 'tidak_tersedia', pesan: 'Informasi POI belum tersedia.' };
    }
    return data;
}

export function teksWisata(hasil) {
    return [
        ...hasil.zona_wisata.map(w => w.nama + (w.tidak_pasti ? ' (dekat batas)' : '')),
        ...hasil.wisata_belum_diverifikasi.map(w => w.nama + ' (belum diverifikasi)'),
    ].join(', ') || 'Tidak ada zona wisata teridentifikasi';
}

export async function layerPoi() {
    const geo = await baca('/api/v1/tourism-pois');
    if (geo.type !== 'FeatureCollection' || !Array.isArray(geo.features)) throw new Error('Data POI tidak valid.');
    const fitur = geo.features.filter(fiturPoiTerbit);
    if (!fitur.length) return null;
    return L.geoJSON(fitur, {
        pointToLayer(feature, lokasi) {
            const p = feature.properties;
            const judul = p.nama + ' · ' + p.label;
            const info = document.createElement('div');
            const heading = document.createElement('strong');
            heading.textContent = judul;
            info.append(heading);
            for (const baris of [p.deskripsi, p.sumber + ' · ' + p.id_sumber, 'Titik referensi wisata saja. Batas kawasan dan rute perjalanan tidak ditentukan oleh titik ini.']) {
                const teks = document.createElement('p');
                teks.textContent = baris;
                info.append(teks);
            }
            const icon = L.divIcon({
                className: 'wanara-poi',
                html: '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="14" rx="3"/><rect x="9" y="3" width="6" height="3" rx="1"/><circle cx="12" cy="13" r="4"/><circle cx="19" cy="9" r="1" fill="currentColor" stroke="none"/></svg>',
                iconSize: [28, 28], popupAnchor: [0, -15],
            });
            return L.marker(lokasi, { icon, title: judul, riseOnHover: true, bubblingMouseEvents: true })
                .bindPopup(info, { maxWidth: 235 });
        },
    });
}

export async function layerWisata(map) {
    const geo = await baca('/api/v1/tourism-zones');
    if (!geo.features.length) return null;
    if (!map.getPane('wisata')) map.createPane('wisata').style.zIndex = 440;
    return L.geoJSON(geo, {
        pane: 'wisata',
        style: f => ({
            color: '#5938a4', weight: 2.5, fillOpacity: 0.08,
            dashArray: f.properties.status_verifikasi === 'terverifikasi' ? null : '5 6',
        }),
        onEachFeature(f, layer) {
            const teks = document.createElement('span');
            teks.textContent = [f.properties.nama, f.properties.label, f.properties.sumber_geografi].join(' · ');
            layer.bindTooltip(teks, { sticky: true });
        },
    });
}

// Lapisan konteks peta mini. Hanya backend yang menetapkan lokasi laporan.
export async function lapisanMini(map, daftar = null) {
    const kontrol = L.control.layers({}, {}, { position: 'topleft' }).addTo(map);
    const status = L.control({position: 'bottomleft'});
    const label = L.DomUtil.create('div', 'bg-paper text-xs p-1');
    label.style.maxWidth = '160px';
    label.textContent = 'Memuat wilayah…';
    status.onAdd = () => label;
    status.addTo(map);
    const [desa, wisata] = await Promise.allSettled([
        daftar ?? baca('/api/v1/zones').then(r => r.data),
        layerWisata(map),
    ]);
    const pesan = [];
    if (desa.value?.length) {
        const layer = L.featureGroup();
        for (const d of desa.value) {
            const node = document.createElement('span');
            node.textContent = d.nama;
            L.geoJSON(d.poligon_geojson, { style: { color: '#256951', weight: 1.8, fillOpacity: 0.05 } })
                .bindTooltip(node).addTo(layer);
        }
        kontrol.addOverlay(layer.addTo(map), 'Desa');
    } else pesan.push(desa.reason ? 'Desa gagal dimuat' : 'Desa belum tersedia');
    if (wisata.value) kontrol.addOverlay(wisata.value.addTo(map), 'Zona wisata');
    else pesan.push(wisata.reason ? 'Wisata gagal dimuat' : 'Zona wisata belum tersedia');
    if (pesan.length) label.textContent = pesan.join(' · ');
    else status.remove();
}
