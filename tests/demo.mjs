import { ujiKatalog } from './jelajah.mjs';
import { chromium, expect, request } from '@playwright/test';
import { spawn, spawnSync } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { existsSync } from 'node:fs';
import { createServer } from 'node:net';
import { once } from 'node:events';
import { resolve } from 'node:path';

const penanganan = process.env.WANARA_UJI_PENANGANAN === '1';
const room = 'uji-' + randomBytes(8).toString('hex');
const host = '127.0.0.1';
const probe = createServer().listen(0,host);
await once(probe,'listening');
const port = String(probe.address().port);
await new Promise(done => probe.close(done));
const tls=process.env.WANARA_TEST_TLS==='1';
const origin = (tls?'https://':'http://') + host + ':' + port;
const auth={username:'evaluasi',password:randomBytes(24).toString('hex'),origin,send:'always'};
const runner=process.env.WANARA_TEST_WSL;
function staging(action) {
    const args=['bash','tests/https.sh',port,room,action];
    return runner ? ['wsl.exe','-d','Ubuntu','--','bash',runner,...args] : args;
}
const env = {...process.env, PHP_INI_SCAN_DIR:resolve('demo/ini'), WANARA_RUANG:room, WANARA_PORT:port};
const adminEmail='admin@example.test', officerEmail='petugas@example.test';
const random = () => randomBytes(20).toString('hex');
const adminPass=random(), officerPass=random();
const phone='000' + randomBytes(4).readUInt32BE().toString().padStart(10,'0');
let server, browser, stage = 'inisialisasi', external=0, errors=0, reports=0;
const step = name => { stage=name; console.log('UJI | '+name); };
const btn = (page,name) => page.getByRole('button',{name,exact:true});
function php(args,input='') {
    const p = spawnSync('php',args,{env,input,encoding:'utf8',timeout:60000});
    if (p.status !== 0) throw Error('PHP');
}
const shot = async (page,id) => {
    await page.evaluate(()=>document.fonts.ready);
    await page.screenshot({path:'storage/beta/'+room+'/bukti/'+id+'.png',animations:'disabled'});
};
async function open(width) {
    const ctx=await browser.newContext({baseURL:origin, ...(tls?{ignoreHTTPSErrors:true,httpCredentials:auth}:{}), serviceWorkers:'block',viewport:{width,height:width>=1000?900:844}});
    await ctx.route('**/*',route=>{
        const req=route.request(), url=new URL(req.url());
        if (/^https?:$/.test(url.protocol) && url.origin!==origin) {
            external++;
            return route.abort();
        }
        if(req.method()==='POST' && url.pathname==='/lapor') reports++;
        return route.continue();
    });
    const page=await ctx.newPage();
    page.setDefaultTimeout(8500);
    page.on('pageerror',()=>errors++);
    return page;
}
async function visit(page,path) {
    const response=await page.goto(path);
    console.log('HTTP '+response.status());
    expect(response.status()).toBe(200);
    expect(new URL(page.url()).pathname).toBe(new URL(path, origin).pathname);
    await expect(page.getByRole('note').filter({hasText:'SIMULASI'}).first()).toBeVisible();
}
async function login(p,login,pass) {
    await p.locator('[name=login]').fill(login);
    await p.locator('[name=password]').fill(pass);
    await Promise.all([p.waitForNavigation(),p.locator('[name=password]').press('Enter')]);
}
async function post(page,url,data,code){
    const csrf=await page.locator('meta[name=csrf-token]').getAttribute('content');
    const response=await page.request.post(url,{headers:{Accept:'application/json','X-CSRF-TOKEN':csrf},data,maxRedirects:0});
    console.log('POST '+response.status());
    expect(response.status()).toBe(code);
}
try {
    if(tls){
        step('TLS lokal, Nginx, PHP-FPM dan akses evaluator');
        const [cli,...args]=staging('start');
        server=spawn(cli,args,{stdio:['pipe','inherit','inherit']});
        server.stdin.on('error',()=>{});
        server.stdin.write([auth.password,adminEmail,adminPass,''].join('\n'));
        const visitor=await request.newContext({baseURL:origin,ignoreHTTPSErrors:true});
        let ready=false;
        for(let i=0;i<180 && server.exitCode===null;i++){
            try {if((await visitor.get('/',{timeout:1000})).status()===401){ready=true;break;}} catch {}
            await new Promise(r=>setTimeout(r,250));
        }
        expect(ready).toBe(true);
        await visitor.dispose();
    }else{
    php(['demo/siapkan.php']);
    step('wanara:admin | kredensial acak');
    php(['artisan','wanara:admin'],[adminEmail,'Admin Uji',adminPass,adminPass,''].join('\n'));
    step('server lokal dan tiga sesi');
    server=spawn('php',['-S',host+':'+port,'-t','public','demo/router.php'],{env,stdio:'ignore'});
    let ready=false;
    for(let i=0;i<50 && server.exitCode===null;i++){
        try { if((await fetch(origin+'/up',{redirect:'error'})).ok){ready=true;break;} } catch {}
        await new Promise(r=>setTimeout(r,100));
    }
    expect(ready).toBe(true);
    }
    const chrome=process.env.CHROMIUM_PATH || resolve(process.env.ProgramFiles || '.', 'Google/Chrome/Application/chrome.exe');
    browser=await chromium.launch({executablePath:existsSync(chrome)?chrome:undefined,args:['--disable-background-networking','--disable-sync','--no-first-run']});
    const g=await open(360), p=await open(390), a=await open(1440);
    if(tls){
        for(const f of ['/.env','/storage/data.sqlite','/vendor/autoload.php','/staging/profil.php','/index.php']){
            expect((await g.request.get(f)).status()).toBe(404);
        }
    }
    step('atribusi pihak ketiga');
    const notice=await g.request.get('/NOTICE.txt');
    expect(notice.status()).toBe(200);
    expect(await notice.text()).toContain('Plus Jakarta Sans');
    for (const path of ['/','/metode','/notifikasi','/evakuasi','/pantauan']) {
        step('publik '+path);
        await visit(g,path);
    }
    await ujiKatalog(g, shot, step);
    await expect(g.locator('.map-loading')).toBeHidden();
    await expect(g.locator('.leaflet-overlay-pane path').first()).toBeAttached();
    const boundaries=await g.request.get('/api/v1/geospatial/boundaries');
    expect(boundaries.status()).toBe(200);
    expect((await boundaries.json()).features).toHaveLength(30);
    expect((await g.request.get('/api/v1/zones?layer=peringatan')).status()).toBe(200);
    step('GPS ditolak dan pencarian manual');
    await g.locator('.cek-gps').click();
    await expect(g.getByRole('alert').filter({hasText:/ditolak|tidak tersedia/}).first()).toBeVisible();
    await expect(btn(g,'Pilih titik manual')).toBeVisible();
    await g.reload();
    await expect(g.locator('.map-loading')).toBeHidden();
    if (await g.locator('.buka-cari').isVisible()) await g.locator('.buka-cari').click();
    const search=g.getByRole('searchbox');
    step('pencarian 30 nama sintetis');
    const names=await g.locator('.desa-row strong').allTextContents();
    expect(new Set(names).size).toBe(30);
    for(const name of names){
        await search.fill(name);
        await expect(g.locator('.desa-row strong')).toHaveText([name]);
    }
    await search.fill('Argosari');
    await search.press('Enter');
    await expect(g.locator('.tempat h2')).toHaveText('Argosari');
    await btn(g,'Besok').click();
    await expect(g.locator('.cuaca')).toContainText('Belum bisa dinilai');
    await expect(g.locator('.cuaca')).not.toContainText('Memuat cuaca');
    await shot(g,'01-pantauan');
    step('riwayat tanpa arsip | 503');
    await g.locator('.statistik-cuaca > summary').click();
    await expect(g.locator('.statistik-cuaca')).toContainText('tidak disertakan');
    expect((await g.request.get('/api/v1/weather-history')).status()).toBe(503);
    step('CSRF dan kanal tertutup');
    expect((await g.request.post('/lapor',{headers:{Accept:'application/json'}})).status()).toBe(419);
    for(const path of ['/api/v1/telegram/webhook','/api/v1/notifications/subscribe','/demo/simulasi','/admin/dataset']) {
        expect((await g.request.post(path)).status()).toBe(403);
    }
    if (tls) {
        for (const path of ['/auth/google','/auth/google/callback']) expect((await g.request.get(path,{maxRedirects:0})).status()).toBe(403);
    }
    step('titik temuan dan gambar sintetis');
    await visit(g,'/lapor#ID3508160012');
    await expect(g.locator('.arah-desa')).toHaveValue('ID3508160012');
    await expect(g.locator('.titik-pilihan')).toContainText('Belum ada titik');
    await g.locator('.arah-desa').selectOption('');
    step('radius, desa titipan, GPS dan label dari klien ditolak');
    for(const item of [{zona_id:1},{status_lokasi:'latihan:ID3508160012'},{akurasi_gps:10},{latitude:1}]) {
        await post(g,'/lapor',{latitude:-7.99,longitude:113,jenis_temuan:'asap_tipis',...item},422);
    }
    await expect(g.locator('.arah-desa option')).toHaveCount(31);
    await expect(g.locator('#petaMiniLapor .leaflet-overlay-pane path')).toHaveCount(30);
    await expect(g.locator('#petaMiniLapor img.leaflet-image-layer')).toHaveJSProperty('complete',true);
    const argosari = await g.locator('.arah-desa option').filter({hasText:'Argosari'}).getAttribute('value');
    await g.locator('.arah-desa').selectOption(argosari);
    await expect(g.locator('#petaMiniLapor')).toBeFocused();
    await shot(g,'lapor-360');
    if (penanganan) await g.locator('#petaMiniLapor').click();
    else await g.locator('#petaMiniLapor').press('Enter');
    await expect(g.locator('.titik-pilihan')).toContainText('Argosari');
    await g.setViewportSize({width:1440,height:900});
    await g.evaluate(()=>window.scrollTo(0,0));
    await shot(g,'lapor-1440');
    await g.setViewportSize({width:390,height:844});
    await btn(g,'Konfirmasi titik temuan').click();
    await g.locator('[value=asap_tipis]').check();
    await g.locator('#catatan').fill('Latihan verifikasi lokal');
    const buffer=await g.locator('.merek svg').first().screenshot();
    await g.locator('[name=foto_1]').setInputFiles({name:'simulasi.png',mimeType:'image/png',buffer});
    await btn(g,'Tinjau laporan').click();
    await shot(g,'02-pratinjau');
    step('satu laporan dan status privat');
    await btn(g,'Kirim laporan sekarang').click();
    const ticket=await g.locator('.nomor-tiket strong').innerText();
    expect(ticket.length).toBeGreaterThan(3);
    await g.getByRole('link',{name:'Pantau status laporan'}).click();
    await expect(g.locator('.status-lapor')).toContainText('Menunggu pemeriksaan petugas.');
    await expect(g.locator('.status-lapor')).not.toContainText('Latihan verifikasi lokal');
    await expect(g.locator('.status-lapor')).not.toContainText(/-7\.99|113\.00|laporan-privat/);
    await expect(g.locator('.status-lapor')).toContainText('Argosari');
    const photo='/petugas/foto/1/1';
    expect((await g.request.get(photo,{maxRedirects:0})).status()).not.toBe(200);
    step('pendaftaran dan pending');
    await visit(p,'/daftar-petugas');
    for(const [k,v] of Object.entries({nama:'Petugas Uji',email:officerEmail,nomor_telepon:phone,password:officerPass,password_confirmation:officerPass})){
        await p.locator('#'+k).fill(v);
    }
    await btn(p,'Ajukan akses petugas').click();
    await expect(p.getByText('Pengajuan terkirim. Tunggu persetujuan admin.')).toBeVisible();
    await login(p,officerEmail,officerPass);
    await expect(p.locator('h1')).toHaveText('Menunggu persetujuan');
    expect((await p.request.get(photo)).status()).toBe(403);
    step('masuk admin');
    await visit(a,'/masuk');
    await login(a,adminEmail,adminPass);
    await expect(a).toHaveURL(origin+'/admin/tinjauan');
    await expect(a.locator('.kaki-peta')).toContainText('BPS / HDX');
    await expect(a.locator('.baris-tugas')).toContainText('Argosari');
    await expect(a.locator('.kanvas .leaflet-overlay-pane path')).toHaveCount(30);
    await shot(a,'03-tinjauan');
    for(const path of ['/admin/laporan','/admin/siaga','/admin/poi-wisata','/admin/dataset','/petugas','/admin/pengajuan']){
        step('admin '+path);
        await visit(a,path);
        if(path==='/admin/dataset'){
            await expect(a.locator('.baris-acuan')).toHaveCount(30);
            await a.locator('.cari-acuan input').fill('Ngadas');
            await expect(a.locator('.baris-acuan:visible')).toHaveCount(2);
            await shot(a,'wilayah');
            await a.locator('.baris-acuan:visible').first().click();
            await expect(a.locator('.profil-desa h2')).toHaveText('Ngadas');
        }
    }
    step('persetujuan dan sesi lama');
    await btn(a.locator('form.permohonan').filter({hasText:officerEmail}),'Setujui').click();
    await Promise.all([a.waitForNavigation(),btn(a.locator('dialog.keputusan'),'Konfirmasi').click()]);
    await p.goto('/petugas');
    await expect(p).toHaveURL(origin+'/masuk');
    await expect(p.getByText('Akses berubah. Silakan masuk lagi.')).toBeVisible();
    await login(p,phone,officerPass);
    await expect(p).toHaveURL(origin+'/petugas');
    step('hak petugas dan foto privat');
    await expect(p.locator('a[href*="/admin/"]')).toHaveCount(0);
    for(const path of ['/admin/tinjauan','/admin/siaran']) expect((await p.request.get(path)).status()).toBe(403);
    await post(p,'/api/v1/alerts/1/approve',{tindakan:'setujui'},403);
    await post(p,'/admin/siaran/simulasi',{},403);
    const img=await p.request.get(photo);
    expect(img.status()).toBe(200);
    expect(img.headers()['cache-control']).toContain('private');
    await expect(p.locator('.baris-tugas')).toHaveCount(1);
    await expect(p.locator('.baris-tugas')).toContainText(ticket);
    await shot(p,'04-antrean');
    step('verifikasi tiket yang sama');
    await visit(p,'/petugas?q=Argosari');
    await expect(p.locator('.baris-tugas')).toHaveCount(1);
    await p.locator('.baris-tugas').click();
    await expect(p.locator('.kaki-peta')).toContainText('BPS / HDX');
    await expect(p.locator('.judul-tugas')).toContainText('Argosari');
    await shot(p,'petugas-detail');
    await btn(p,'Menuju lokasi').click();
    await btn(p,'Konfirmasi').click();
    await expect(p.locator('.rincian-kerja .status-kerja')).toHaveText('Menuju lokasi');
    await g.reload();
    await expect(g.locator('.status-lapor')).toContainText('Menuju lokasi');
    const detail=p.locator('details.buka-kerja').filter({hasText:'Verifikasi lapangan'}).first();
    if(!await p.locator('[name=hasil_verifikasi]').isVisible()) await detail.locator('summary').first().click();
    await p.locator('[name=hasil_verifikasi]').selectOption(penanganan ? 'api_nyata' : 'bukan_api');
    await btn(p,'Tinjau hasil').click();
    await btn(p,'Konfirmasi').click();
    if (penanganan) {
        step('skenario latihan, penanganan dan penyelesaian');
        await expect(p.locator('.rincian-kerja .status-kerja')).toHaveText('Terverifikasi');
        await btn(p,'Tandai ditangani').click();
        await btn(p,'Konfirmasi').click();
        await expect(p.locator('.rincian-kerja .status-kerja')).toHaveText('Ditangani');
        await g.reload();
        await expect(g.locator('.status-lapor')).toContainText('Sedang ditangani');
        await btn(p,'Tandai selesai').click();
        await btn(p,'Konfirmasi').click();
    }
    await expect(p.locator('.rincian-kerja .status-kerja')).toHaveText('Selesai');
    await g.reload();
    await expect(g.locator('.status-lapor')).toContainText(penanganan ? 'Selesai' : 'Laporan ditutup');
    await shot(g,'05-status');
    step('keluar dan cabut akses foto');
    await btn(p,'Buka navigasi').click();
    await Promise.all([p.waitForNavigation(),btn(p.locator('dialog.laci:visible'),'Keluar').click()]);
    expect((await p.request.get(photo,{maxRedirects:0})).status()).not.toBe(200);
    step('gate siaga dan siaran');
    await visit(a,'/admin/siaran');
    await post(a,'/admin/siaran',{},409);
    await post(a,'/api/v1/alerts/1/approve',{tindakan:'setujui'},409);
    await post(a,'/admin/siaran/simulasi',{},422);
    await expect(btn(a,'Siarkan sekarang')).toBeDisabled();
    step('pratinjau dan simpan draf');
    const editor=a.locator('#editor-siaran'), preview=a.locator('.panel-pratinjau');
    const title='Latihan lokal', msg='Uji pratinjau tanpa pengiriman.';
    await editor.getByLabel('Templat').selectOption('siaga_1');
    await editor.getByLabel('Wilayah').selectOption({index:1});
    await editor.getByLabel('Kanal').selectOption('grup_petugas');
    await expect(preview).toContainText('Argosari');
    await expect(preview).toContainText('Grup petugas');
    await editor.getByLabel('Judul',{exact:true}).fill(title);
    await editor.getByRole('textbox',{name:'Isi',exact:true}).fill(msg);
    await expect(preview).toContainText(title);
    await expect(preview).toContainText(msg);
    await btn(a,'Simpan draf').click();
    await expect(a.getByText('Draf tersimpan. Hanya Anda yang dapat membukanya.')).toBeVisible();
    await a.reload();
    await expect(preview).toContainText(msg);
    await shot(a,'06-siaran');
    step('konfirmasi ganda dan riwayat');
    await btn(a,'Simulasikan').click();
    await btn(a.locator('#konfirmasi-siaran'),'Konfirmasi simulasi').evaluate(b=>{b.click();b.click();});
    await expect(a).toHaveURL(origin+'/admin/log-siaran');
    const log=a.locator('details.buka-kerja').filter({hasText:title});
    await expect(log).toHaveCount(1);
    await log.locator('summary').click();
    await expect(log).toContainText('Tidak ada pengiriman nyata.');
    await expect(log).toContainText(msg);
    if (penanganan) {
        await expect(a.locator('body')).toContainText('Skenario api diperiksa');
        await expect(a.locator('body')).not.toContainText(/-7\.99|113\.00|Latihan verifikasi lokal/);
    }
    await shot(a,'07-riwayat');
    step('audit akhir SQLite dan browser');
    if(tls){
        const cookies=await a.context().cookies();
        expect(cookies.some(k=>k.name==='__Host-wanara_staging' && k.httpOnly && k.secure && k.sameSite==='Strict')).toBe(true);
        const [cli,...args]=staging('check');
        expect(spawnSync(cli,args,{timeout:30000,stdio:'ignore'}).status).toBe(0);
    }else php(['tests/cek.php']);
    expect(reports).toBe(1);
    expect(errors).toBe(0);
    expect(external).toBe(0);
    console.log('LULUS | 3 sesi | 1 laporan | 1 verifikasi | 1 simulasi editor | 0 siaga | 0 penerima | 0 permintaan browser eksternal');
} catch(e) {
    console.error('GAGAL | '+stage+' | '+e.name+' | '+(e.stack?.match(/demo\.mjs:\d+:\d+/)?.[0]??''));
    process.exitCode=1;
} finally {
    if (browser) await browser.close();
    if(server && tls) server.stdin.end('stop\n');
    else if(server) server.kill();
}
