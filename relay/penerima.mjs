// Pendaftaran sukarela pada profil Chrome uji lokal, terpisah dari origin WANARA.
import { createServer } from 'node:http';
import { randomBytes } from 'node:crypto';
import { readFileSync, writeFileSync } from 'node:fs';
import { isAbsolute } from 'node:path';
import { pesan } from './kirim.mjs';

const origin='http://127.0.0.1:18743';
const nonce=randomBytes(24).toString('base64url');
const file=process.argv[2];
const key=readFileSync(3,'utf8').trim();
if (!isAbsolute(file) || !/^[a-zA-Z0-9_-]{87}$/.test(key)) throw Error('Periksa jalur privat dan kunci publik.');
const sw=`self.onpush=e=>{
    if (e.data?.text()===${JSON.stringify(pesan)}) {
        e.waitUntil(self.registration.showNotification('WANARA · SIMULASI',{body:e.data.text(),silent:true}));
    }
};`;
const page=`<!doctype html><html lang="id"><meta charset="utf-8"><title>Uji privat WANARA</title>
<h1>Uji notifikasi WANARA</h1>
<p>Hanya di perangkat uji. Browser akan mendaftarkan alamat langganan privat untuk menerima simulasi.</p>
<button id="mulai">Izinkan uji</button> <button id="akhir">Cabut langganan</button><p id="info" role="status"></p>
<script nonce="${nonce}">
const info=document.querySelector('#info');
document.querySelector('#mulai').onclick=async()=>{
    try {
        if(await Notification.requestPermission()!=='granted') throw Error();
        await navigator.serviceWorker.register('/uji.js');
        const r=await navigator.serviceWorker.ready;
        const sub=await r.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:'${key}'});
        const res=await fetch('/simpan',{method:'POST',headers:{'X-Uji':'${nonce}'},body:JSON.stringify(sub)});
        info.textContent=res.ok?'Langganan tersimpan secara privat.':'Belum tersimpan. Periksa izin atau berkas lama.';
    } catch { info.textContent='Uji tidak dapat dimulai. Periksa izin browser.'; }
};
document.querySelector('#akhir').onclick=async()=>{
    const r=await navigator.serviceWorker.getRegistration();
    const sub=await r?.pushManager.getSubscription();
    if(sub) await sub.unsubscribe();
    await r?.unregister();
    info.textContent='Sesi uji ditutup. Hapus salinan langganan sesuai kebijakan tim.';
};
</script></html>`;
const server=createServer(async(req,res)=>{
    res.setHeader('Cache-Control','no-store');
    res.setHeader('Content-Security-Policy',"default-src 'none'; frame-ancestors 'none'; connect-src 'self'; worker-src 'self'; script-src 'nonce-"+nonce+"'");
    const tolak=()=>{res.writeHead(403);res.end();};
    if(req.headers.host!=='127.0.0.1:18743') return tolak();
    if(req.method==='GET' && req.url==='/uji.js'){
        res.setHeader('Content-Type','text/javascript');return res.end(sw);
    }
    if(req.method==='GET' && req.url==='/'){
        res.setHeader('Content-Type','text/html; charset=utf-8');return res.end(page);
    }
    if(req.method!=='POST'||req.url!=='/simpan'||req.headers.origin!==origin||req.headers['x-uji']!==nonce) return tolak();
    try {
        let data='';
        for await (const chunk of req) {
            data+=chunk;
            if(data.length>4096) return tolak();
        }
        const {endpoint,keys}=JSON.parse(data);
        if(!/^https:\/\/fcm\.googleapis\.com\//.test(endpoint)||!keys?.p256dh||!keys.auth) return tolak();
        writeFileSync(file,JSON.stringify({endpoint,keys:{p256dh:keys.p256dh,auth:keys.auth}}),{flag:'wx',mode:0o600});
        res.end('OK');
    } catch { tolak(); }
});
server.listen(18743,'127.0.0.1',()=>console.log(origin));
