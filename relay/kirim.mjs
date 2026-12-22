// Proses terpisah. Hanya satu tanda kosong, satu penerima dan satu percobaan.
import { request } from 'node:https';
import { closeSync, lstatSync, openSync, readFileSync, unlinkSync } from 'node:fs';
import { join, resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import { setTimeout as jeda } from 'node:timers/promises';
import { generateRequestDetails } from 'web-push';

export const pesan = '[SIMULASI] Laporan latihan masuk di WANARA. Periksa antrean uji. Tidak ada permintaan bantuan.';
function wajib(ok) {
    if (!ok) throw Error('Konfigurasi atau penerimaan belum terverifikasi.');
}

export function siapkan(c) {
    wajib(c?.persetujuan === 'SATU_UJI_PRIVAT');
    if (c.kanal === 'telegram') {
        wajib(typeof c.tujuan === 'string' && /^[1-9][0-9]{0,14}$/.test(c.tujuan));
        wajib(typeof c.token === 'string' && /^[0-9]{5,15}:[A-Za-z0-9_-]{30,60}$/.test(c.token));
        const body = Buffer.from(JSON.stringify({
            chat_id:c.tujuan, text:pesan, disable_notification:true, protect_content:true,
        }));
        return {host:'api.telegram.org', path:'/bot'+c.token+'/sendMessage', body,
            headers:{'Content-Type':'application/json','Content-Length':body.length}};
    }
    wajib(c.kanal === 'push');
    const endpoint = c.langganan?.endpoint;
    wajib(typeof endpoint === 'string' && /^https:\/\/fcm\.googleapis\.com\/(?:fcm\/send|wp\/[a-z0-9]+)\/[A-Za-z0-9_:-]{20,1024}$/.test(endpoint));
    const {publicKey,privateKey,subject} = c.vapid;
    const {headers, body} = generateRequestDetails({endpoint,keys:c.langganan.keys},pesan,{
        vapidDetails:{publicKey, privateKey, subject}, TTL:60, urgency:'low', contentEncoding:'aes128gcm',
    });
    return {host:'fcm.googleapis.com', path:new URL(endpoint).pathname, headers, body};
}

function https({host,path,headers,body}) {
    return new Promise((ok,gagal)=>{
        const req = request({host, path, headers, port:443, method:'POST', agent:false,
            rejectUnauthorized:true, signal:AbortSignal.timeout(10000)}, res=>{
            let data='';
            res.setEncoding('utf8');
            res.on('error',gagal);
            res.on('data',s=>{
                data+=s;
                if (data.length>16384) res.destroy(Error('Respons terlalu besar.'));
            });
            res.on('end',()=>ok({status:res.statusCode,data}));
        });
        req.on('error',gagal);
        req.end(body);
    });
}

export async function uji(c, dir, transport=https, batas=120000) {
    const siap=join(dir,'siap'), masuk=join(dir,'laporan');
    wajib(lstatSync(dir).isDirectory());
    const paket=siapkan(c);
    const ada = file=>lstatSync(file,{throwIfNoEntry:false});
    wajib(!ada(masuk));
    closeSync(openSync(siap,'wx',0o600));
    try {
        const akhir=Date.now()+batas;
        while (!ada(masuk) && Date.now()<akhir) await jeda(200);
        const sinyal=ada(masuk);
        wajib(Date.now()<akhir && !ada(siap) && sinyal?.isFile() && sinyal.size===0);
        unlinkSync(masuk);
        const {status,data}=await transport(paket);
        if (c.kanal==='telegram') {
            wajib(status===200);
            const hasil=JSON.parse(data);
            wajib(hasil.ok===true && hasil.result?.chat?.type==='private' && String(hasil.result.chat.id)===c.tujuan);
        } else wajib(status===201);
    } finally {
        if (ada(siap)) unlinkSync(siap);
    }
}

if (process.argv[1] && import.meta.url===pathToFileURL(resolve(process.argv[1])).href) {
    try {
        wajib(process.argv.length===4 && process.argv[2]==='--uji-privat');
        const c=JSON.parse(readFileSync(3,'utf8'));
        await uji(c,process.argv[3]);
        console.log('SIMULASI diterima penyedia. Konfirmasi tampilan pada perangkat uji.');
    } catch {
        console.error('Uji gagal atau belum pasti. Periksa penerima sebelum mencoba lagi.');
        process.exitCode=1;
    }
}
