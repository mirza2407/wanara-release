import test from 'node:test';
import assert from 'node:assert/strict';
import { generateVAPIDKeys } from 'web-push';
import { randomBytes } from 'node:crypto';
import { mkdtempSync, renameSync, existsSync, rmdirSync, writeFileSync, unlinkSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { pesan, siapkan, uji } from './kirim.mjs';

const tg={persetujuan:'SATU_UJI_PRIVAT',kanal:'telegram',token:'123456:'+randomBytes(24).toString('hex'),tujuan:'123456'};
const push={persetujuan:tg.persetujuan,kanal:'push',vapid:{...generateVAPIDKeys(),subject:'mailto:test@example.org'},
    langganan:{endpoint:'https://fcm.googleapis.com/fcm/send/'+randomBytes(24).toString('hex'),
        keys:{p256dh:generateVAPIDKeys().publicKey,auth:randomBytes(16).toString('base64url')}}};
const dir=()=>mkdtempSync(join(tmpdir(),'uji-rc04-'));
const ack={status:200,data:JSON.stringify({ok:true,result:{chat:{type:'private',id:123456}}})};
async function kirim(c, mock) {
    const d=dir();
    const job=uji(c,d,mock,2000);
    renameSync(join(d,'siap'),join(d,'laporan'));
    try { await job; } finally { rmdirSync(d); }
}
test('Telegram privat, hanya teks tetap, satu percobaan',async()=>{
    let n=0;
    await kirim({...tg,catatan:'RAHASIA'},async p=>{
        n++;
        assert.equal(p.host,'api.telegram.org');
        assert.deepEqual(JSON.parse(p.body),{chat_id:tg.tujuan,text:pesan,disable_notification:true,protect_content:true});
        assert.ok(pesan.startsWith('[SIMULASI]'));
        return ack;
    });
    assert.equal(n,1);
});
test('Push terenkripsi dengan VAPID dan TTL singkat',async()=>{
    await kirim(push,async p=>{
        assert.equal(p.host,'fcm.googleapis.com');
        assert.equal(p.headers.TTL,60);
        assert.ok(p.headers.Authorization.startsWith('vapid '));
        assert.equal(p.headers['Content-Encoding'],'aes128gcm');
        assert.ok(!p.body.includes(pesan));
        return {status:201};
    });
});
test('Tolak grup, kanal, konfigurasi kosong, URL lain dan pengalihan',async()=>{
    for(const tujuan of ['-100234','@publik','0','123/4']) assert.throws(()=>siapkan({...tg,tujuan}));
    assert.throws(()=>siapkan({}));
    assert.throws(()=>siapkan({...push,langganan:{...push.langganan,endpoint:'https://example.org'}}));
    await assert.rejects(kirim(tg,async()=>({status:302})));
    await assert.rejects(kirim(tg,async()=>({status:200,data:'{"ok":false}'})));
    await assert.rejects(kirim(push,async()=>({status:410})));
});
test('Tanda kedaluwarsa, tidak ada sinyal dan timeout tidak mengirim ulang',async()=>{
    let n=0;
    const d=dir(), lama=join(d,'laporan');
    const gagal=async()=>{n++; throw Error('timeout');};
    writeFileSync(lama,'');
    await assert.rejects(uji(tg,d,gagal,10));
    unlinkSync(lama);
    await assert.rejects(uji(tg,d,gagal,10));
    assert.equal(existsSync(join(d,'siap')),false);
    rmdirSync(d);
    assert.equal(n,0);
    await assert.rejects(kirim(tg,gagal));
    assert.equal(n,1);
});
