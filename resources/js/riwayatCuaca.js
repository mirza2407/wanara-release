const bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
const warna = ['#edf8ff','#c3e6f1','#86c7e0','#4699cb','#3168af','#344398','#251657'];
const angka = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
const valid = (n, max) => Number.isFinite(n) && n >= 0 && n <= max;

export default function riwayatCuaca() {
    let permintaan;
    return {
        tema: 'ringkas', tahun: '', bulan: '', metrik: 'fdi', namaBulan: bulan,
        riwayat: {}, statusRiwayat: 'Memuat riwayat…',
        kunciPeriode() {
            if (!this.bulan) return this.tahun ? 'y:'+this.tahun : 'all';
            return this.tahun ? 'ym:'+this.tahun+'-'+this.bulan : 'm:'+this.bulan;
        },
        periode() {
            if (this.bulan) {
                const rentang = this.bulan === '12' ? '2020–2025' : '2020–2026';
                return bulan[Number(this.bulan)-1] + ' ' + (this.tahun || rentang);
            }
            if (this.tahun === '2026') return 'Jan–Nov 2026';
            return this.tahun || 'Jan 2020–Nov 2026';
        },
        judulMetrik() { return this.metrik === 'fdi' ? 'Rata-rata FDI' : 'Persentase hari kering'; },
        satuan() { return this.metrik === 'fdi' ? ' poin' : '%'; },
        desimal(n) { return Number.isFinite(n) ? angka.format(n) : '—'; },
        cakupan(jumlah, n) { return jumlah == null || !n ? '—' : this.formatAngka(jumlah)+' / '+this.formatAngka(n)+' hari'; },
        nilai(d) {
            const r = this.riwayat[d.kode];
            if (!r) return null;
            if (this.metrik === 'fdi') return r.fdi_n > 0 && valid(r.fdi_mean, 100) ? r.fdi_mean : null;
            return r.rain_n > 0 && valid(r.dry_share, 1) ? 100*r.dry_share : null;
        },
        pesanRiwayat() {
            return this.statusRiwayat || (this.desa.some(d => this.nilai(d) !== null) ? '' : 'Belum ada data valid untuk indikator ini.');
        },
        nilaiTeks(d) {
            const v = this.nilai(d);
            return v === null ? '—' : this.desimal(v)+this.satuan();
        },
        skala() { return this.metrik === 'fdi' ? [0,8,12,16,24,40,100] : [0,10,20,30,45,70,100]; },
        gradasi() { return 'linear-gradient(to right,' + warna.join(',') + ')'; },
        tinta(d) {
            const v = this.nilai(d);
            if (v === null) return '#abb6b6';
            // Interpolasi kontinu memakai titik skala tetap, terlepas dari desa dan periode.
            const batas = this.skala();
            const i = batas.findIndex(n => n >= v);
            if (!i) return warna[0];
            const t = (v-batas[i-1])/(batas[i]-batas[i-1]);
            const rgb = hex => hex.slice(1).match(/../g).map(c => parseInt(c,16));
            const a = rgb(warna[i-1]), b = rgb(warna[i]);
            return 'rgb('+a.map((n,j) => Math.round(n+(b[j]-n)*t)).join(',')+')';
        },
        gantiTema(tema) {
            this.batalPosisi();
            this.batalRiwayat();
            this.tema = tema;
            this.kelasAktif = null;
            this.lapisan.desa = true;
            this.aturLapisan('desa');
            if (tema === 'riwayat') return this.muatRiwayat();
            this.perbaruiGaya();
            if (this.$refs.rail.querySelector('.statistik-cuaca[open]') && !Object.keys(this.riwayat).length) {
                this.muatRiwayat();
            }
        },
        resetRiwayat() {
            this.tahun = this.bulan = '';
            this.metrik = 'fdi';
            this.muatRiwayat();
        },
        batalRiwayat() { permintaan?.abort(); },
        async muatRiwayat() {
            this.batalRiwayat();
            if (this.tahun === '2026' && this.bulan === '12') this.bulan = '';
            const key = this.kunciPeriode(), tema = this.tema;
            const ctrl = permintaan = new AbortController();
            this.riwayat = {};
            this.statusRiwayat = 'Memuat riwayat…';
            this.perbaruiGaya();
            try {
                const response = await fetch('/api/v1/weather-history?period='+encodeURIComponent(key), {
                    cache:'no-store', headers:{Accept:'application/json'},
                    signal:AbortSignal.any([ctrl.signal, AbortSignal.timeout(12000)]),
                });
                if (!response.ok) throw new Error();
                const doc = await response.json();
                if (ctrl.signal.aborted || tema !== this.tema || key !== this.kunciPeriode()) return;
                if (doc.version !== '6.2.1' || doc.period !== key || !doc.data || doc.simulation) throw new Error();
                const hasil = {};
                for (const d of this.desa) {
                    const r = doc.data[d.kode];
                    if (r && Number.isInteger(r.expected) && r.expected > 0 &&
                        ['fdi_n','rain_n','cdd_n','joint_n'].every(k => Number.isInteger(r[k]) && valid(r[k],r.expected))) {
                        hasil[d.kode] = r;
                    }
                }
                this.riwayat = hasil;
                this.statusRiwayat = Object.keys(hasil).length ? '' : 'Riwayat belum tersedia.';
            } catch {
                if (ctrl.signal.aborted) return;
                this.statusRiwayat = 'Riwayat tidak disertakan dalam simulasi.';
            }
            this.perbaruiGaya();
        },
    };
}
