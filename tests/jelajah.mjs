import { expect } from '@playwright/test';
import { readFileSync } from 'node:fs';

const katalog = JSON.parse(readFileSync(new URL('../resources/geo/desa.json', import.meta.url))).features;
const fitur = katalog.map(f => f.properties);

export async function ujiKatalog(page, shot, step) {
    step('Batas acuan BPS, relief lokal dan pemisahan simulasi');
    expect(fitur).toHaveLength(30);
    expect(new Set(fitur.map(d => d.id)).size).toBe(30);
    const peta = page.locator('.peta-asli');
    const jalan = page.getByRole('searchbox');
    const hasil = page.locator('.desa-asli');
    const detail = page.locator('.profil-desa');
    const paths = peta.locator('.leaflet-overlay-pane path');
    await expect(paths).toHaveCount(30);
    await expect(peta.locator('img.leaflet-image-layer')).toHaveJSProperty('complete',true);
    expect(await peta.locator('img.leaflet-image-layer').evaluate(i => i.naturalWidth)).toBe(1560);
    await expect(page.locator('body')).not.toContainText('Desa Uji');
    expect(await page.content()).not.toContain('DS-FEED');
    expect(await page.evaluate(() => performance.getEntriesByType('resource')
        .filter(e=>new URL(e.name).pathname.startsWith('/api/')).length)).toBe(0);

    for (const width of [360,390,768,1024,1440]) {
        await page.setViewportSize({width,height:width===1440?900:844});
        await page.waitForTimeout(250);
        expect(await page.evaluate(()=>document.body.scrollWidth<=innerWidth)).toBe(true);
        await expect(peta).toBeVisible();
        await shot(page,'rc04-kawasan-'+width);
        await jalan.click();
        await jalan.fill('Argosari');
        await expect(hasil).toHaveCount(1);
        await jalan.press('Enter');
        await expect(detail.locator('h2')).toHaveText('Argosari');
        await expect(detail.locator('.sekarang strong')).toHaveText('Belum dapat dinilai');
        await expect(detail.locator('.rekam')).toContainText('belum tersedia');
        await expect(detail.locator('.rekam')).toContainText('1 Jan 2020 – 30 Nov 2026 WIB');
        await expect(detail.locator('.rekam')).not.toContainText(/FDI|CDD|%|poin/);
        await expect(detail).toContainText('Laporan latihan tidak memanggil bantuan.');
        await expect(detail.locator('details')).toContainText('BPS, April 2020');
        await expect(detail.locator('a.aksi')).toHaveText('Buat laporan latihan');
        await expect(detail.locator('.sekarang')).not.toContainText(/aman|rendah|sedang|tinggi/i);
        expect(new URL(await detail.locator('a.aksi').getAttribute('href'),page.url()).pathname).toBe('/lapor');
        expect(new URL(await detail.locator('a.aksi').getAttribute('href'),page.url()).search).toBe('');
        await expect(detail.locator('a.aksi')).toHaveAttribute('href','/lapor#ID3508160012');
        await page.waitForTimeout(240);
        await shot(page,'rc04-desa-'+width);
        if (width<900) {
            await detail.getByRole('button',{name:'Perluas'}).click();
            await expect(detail.getByRole('button',{name:'Ringkas'})).toBeVisible();
            await shot(page,'rc04-luas-'+width);
        }
        await detail.locator('.ganti-desa').click();
        await jalan.press('Escape');
    }

    step('30 identitas, kabupaten, kecamatan, alias dan nama ganda');
    await jalan.click();
    for (const [nama,n] of [['Ngadas',2],['Ngadirejo',2],['Gubugklakah',1],['Ranupani',1],['Desa Uji',0],['DS-FEED',0]]) {
        await jalan.fill(nama);
        await expect(hasil).toHaveCount(n);
    }
    for(const nama of new Set(fitur.flatMap(d=>[d.kabupaten,d.kecamatan]))) {
        await jalan.fill(nama);
        for (const d of fitur.filter(d=>[d.kabupaten,d.kecamatan].includes(nama))) {
            await expect(page.locator('[data-kode="'+d.id+'"]')).toHaveCount(1);
        }
    }
    for (const d of fitur) {
        expect(d.id).toMatch(/^ID35[0-9]{8}$/);
        await jalan.fill(d.nama);
        const baris=page.locator('[data-kode="'+d.id+'"]');
        await expect(baris.locator('strong')).toHaveText(d.nama);
        await expect(baris).toContainText(d.kecamatan+' · '+d.kabupaten);
        await baris.click();
        await expect(detail.locator('h2')).toHaveText(d.nama);
        await expect(detail).toContainText(d.kabupaten);
        await expect(detail.locator('.sekarang strong')).toHaveText('Belum dapat dinilai');
        await expect(detail.locator('.rekam')).toContainText('belum tersedia');
        await expect(detail.locator('details')).toContainText(d.id);
        await expect(peta.locator('.fokus-desa')).toHaveText(d.nama);
        await detail.locator('.ganti-desa').click();
    }
    await jalan.fill('Ngadas Sukapura');
    await expect(hasil).toHaveCount(1);
    await jalan.press('Escape');
    await expect(paths).toHaveCount(30);
    step('Klik poligon, identitas tujuan dan larangan GPS');
    await peta.locator('.leaflet-overlay-pane path').nth(0).evaluate(el=>el.dispatchEvent(new MouseEvent('click',{bubbles:true})));
    await expect(detail.locator('h2')).toHaveText(fitur[0].nama);
    expect(await page.evaluate(()=>document.permissionsPolicy?.allowsFeature('geolocation') ?? document.featurePolicy?.allowsFeature('geolocation') ?? false)).toBe(false);
    await detail.locator('.ganti-desa').click();
    await jalan.press('Escape');
    await page.getByRole('link',{name:'Buka peta latihan'}).click();
    await expect(page.locator('.atlas')).toBeVisible();
    expect(new URL(page.url()).search).toBe('?mode=latihan');
    await expect(peta).toHaveCount(0);
    await page.setViewportSize({width:360,height:844});
}
