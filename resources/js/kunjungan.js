const hari = 86400000;
const waktu = new Intl.DateTimeFormat('id-ID', {timeZone:'Asia/Jakarta', hour:'2-digit', minute:'2-digit'});
const tanggal = new Intl.DateTimeFormat('id-ID', {timeZone:'Asia/Jakarta', day:'numeric', month:'short', year:'numeric'});
const wib = ms => new Date(ms + 7 * 3600000).toISOString().slice(0,10);
const terbaru = 120000; // Batas kesegaran pemeriksaan layar, bukan masa berlaku keputusan.

export default function kunjungan(awal) {
    let permintaan, timer;
    const sekarang = () => Date.now();
    return {
        hariIni: wib(sekarang()), tanggalPilih: '', peringatan: awal.desa,
        diperiksa: awal.diperiksa, gagalPeriksa: !awal.lengkap, memeriksa: false,
        luas: false, tujuan: null, daftarPoi: [], kandidat: [], alasanPosisi: '',
        tanggalAktif() { return this.tanggalPilih || this.hariIni; },
        besok() { return wib(Date.parse(this.hariIni) + hari); },
        tanggalLokal(iso) { return iso && Number.isFinite(Date.parse(iso)) ? tanggal.format(Date.parse(iso)) : ''; },
        jamWib(iso) { return this.tanggalLokal(iso) + ' · ' + waktu.format(Date.parse(iso)) + ' WIB'; },
        pilihTanggal(iso) {
            if (!this.tanggalLokal(iso)) return;
            this.batalPosisi();
            this.tanggalPilih = iso === this.hariIni ? '' : iso;
            this.muatCuaca(this.desaTerpilih?.kode);
            this.periksaPeringatan();
        },
        perbaruiHari() {
            const hariBaru = wib(sekarang());
            if (this.hariIni !== hariBaru) {
                this.hariIni = hariBaru;
                this.pilihTanggal(this.tanggalPilih < hariBaru ? hariBaru : this.tanggalPilih);
            } else if (sekarang()-Date.parse(this.diperiksa) >= terbaru || this.gagalPeriksa) {
                this.periksaPeringatan();
            }
        },
        mulaiJam() {
            timer = setInterval(() => { if (!document.hidden) this.perbaruiHari(); }, 30000);
            if (!this.segar(this.diperiksa)) this.gagalPeriksa = true;
        },
        destroy() { clearInterval(timer); permintaan?.abort(); this.batalRiwayat(); this.batalPosisi(); },
        segar(iso) {
            const ms = Date.parse(iso);
            return Number.isFinite(ms) && Math.abs(sekarang()-ms) < terbaru && ms >= Date.parse(this.diperiksa);
        },
        async periksaPeringatan() {
            permintaan?.abort();
            const ctrl = permintaan = new AbortController();
            this.memeriksa = true;
            if (!this.segar(this.diperiksa)) this.gagalPeriksa = true;
            try {
                const res = await fetch('/api/v1/zones?layer=peringatan', {
                    cache:'no-store', headers:{Accept:'application/json'},
                    signal:AbortSignal.any([ctrl.signal,AbortSignal.timeout(10000)]),
                });
                if (!res.ok) throw new Error();
                const data = await res.json();
                if (ctrl.signal.aborted) return;
                if (data.lengkap !== true || data.simulation || !this.segar(data.diperiksa) ||
                    this.desa.length !== 30 || Object.keys(data.desa).length !== 30) throw new Error();
                for (const d of this.desa) {
                    const r = data.desa[d.kode], lama = this.peringatan[d.kode];
                    if (!r || !Number.isSafeInteger(r.revisi) || r.revisi < 0 ||
                        !['NIHIL','DICABUT','SIAGA_1'].includes(r.status) ||
                        (r.status === 'NIHIL') !== (r.revisi === 0) ||
                        (r.status === 'DICABUT' && !r.waktu) ||
                        (r.waktu !== null && !(Date.parse(r.waktu) <= Date.parse(data.diperiksa))) ||
                        (lama && (r.revisi < lama.revisi || (r.revisi === lama.revisi && r.status !== lama.status))) ||
                        (d.resmi && r.status === 'NIHIL')) throw new Error();
                }
                this.peringatan = data.desa;
                this.diperiksa = data.diperiksa;
                this.gagalPeriksa = false;
                for (const d of this.desa) d.resmi = data.desa[d.kode].status === 'SIAGA_1';
                this.tandaiSiaga();
            } catch {
                // Jangan hapus keputusan aktif ketika sumbernya gagal atau tidak lengkap.
                if (!ctrl.signal.aborted) this.gagalPeriksa = true;
            } finally {
                if (!ctrl.signal.aborted) this.memeriksa = false;
            }
        },
        petunjukCari() { return this.daftarPoi.length ? 'Cari desa atau tempat wisata' : 'Cari desa tujuan'; },
        hasilPoi() {
            const q = this.pencarian.toLocaleLowerCase('id').trim();
            return this.kelasAktif ? [] : this.daftarPoi.filter(p => p.nama.toLocaleLowerCase('id').includes(q));
        },
        pilihPoi(p) { this.prosesLokasi(p.lat,p.lng,null,'poi',p); },
        pilihHasil() {
            const daftar = this.daftarTampil;
            if (daftar.length === 1 && !this.hasilPoi().length) this.pilihDesa(daftar[0].kode);
            else if (!daftar.length && this.hasilPoi().length === 1) this.pilihPoi(this.hasilPoi()[0]);
            else this.$refs.pilihan.querySelector('button')?.focus();
        },
        acuan(d) {
            return d?.kelas && d.a.Tanggal_Kebakaran === '2023-08-29'
                ? 'Kerawanan pada 29 Agu 2023 · ' + d.kelas : 'Acuan 2023 tidak tersedia';
        },
        posisi(hasil, jenis, akurasi) {
            const dekat = hasil.akurasi?.dekat_batas_desa;
            const kode = hasil.desa?.kode;
            const pilihan = new Set([kode, ...(hasil.kandidat_desa || []).map(d=>d.kode), ...(dekat || [])]);
            this.kandidat = this.desa.filter(d=>pilihan.has(d.kode));
            const gps = jenis === 'gps';
            const desa = this.desa.find(d=>d.kode === kode);
            const pasti = hasil.status === 'teridentifikasi' && desa && Array.isArray(dekat) && !dekat.length &&
                this.kandidat.length === 1 && (!gps || (akurasi > 0 && hasil.akurasi.diketahui === true &&
                hasil.akurasi.meter === akurasi && hasil.akurasi.tidak_pasti === false));
            if (pasti) return desa;
            if (hasil.status === 'di_luar_cakupan') this.alasanPosisi = jenis === 'poi'
                ? 'Desa untuk tujuan ini belum terpetakan.' : 'Di luar jangkauan 30 desa WANARA';
            else if (dekat?.length || ['batas','tumpang_tindih'].includes(hasil.status))
                this.alasanPosisi = (gps ? 'Lokasimu' : 'Titik ini') + ' dekat batas desa. Pilih desa yang sesuai.';
            else this.alasanPosisi = 'Posisi belum pasti. Pilih desa yang sesuai.';
            return null;
        },
    };
}
