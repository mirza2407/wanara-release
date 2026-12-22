import L from 'leaflet';
import { dataAcuan, pasangAcuan, area } from './acuan';
import { identifikasi } from './wilayah';

const status = {
    baru: 'Menunggu pemeriksaan petugas.',
    ditugaskan: 'Petugas telah ditugaskan.',
    menuju_lokasi: 'Petugas menuju lokasi.',
    terverifikasi: 'Laporan telah diperiksa.',
    ditangani: 'Laporan sedang ditangani.',
    selesai: 'Laporan telah ditutup.',
};

export default function laporAsap(config) {
    let cakupan, map, pin, jam, sesi = 0;
    let kunci, transfer;
    const waktuMulai = Date.now();
    const batas = waktuMulai + config.kuota.detik_tunggu * 1000;
    const sisa = akhir => Math.max(0, Math.ceil((akhir - Date.now()) / 1000));
    const fokus = el => {
        el?.focus({ preventScroll: true });
        el?.scrollIntoView({ block: 'center', behavior: 'instant' });
    };

    return {
        tiket: config.tiket, statusUrl: config.statusUrl,
        kuota: config.kuota.sisa_kuota, tunggu: config.kuota.detik_tunggu, jeda: 60,
        lat: null, lng: null, akurasi: null, pasti: false, mencari: false,
        namaTitik: 'Belum ada titik dipilih', catatanTitik: '', wisata: '', riwayat: '',
        galatGps: '', galatTitik: '', ubinGagal: false,
        temuan: '', galatJenis: false, catatan: '', foto: [null, null],
        get galatFoto() {
            return this.foto.find(f => f?.galat)?.galat || '';
        },
        luring: !navigator.onLine, proses: '', pesan: '', belumPasti: false, perluEdit: false, salinan: '',

        get dipilih() { return this.lat !== null && this.lng !== null; },
        get koordinat() { return this.dipilih ? this.lat.toFixed(6) + ', ' + this.lng.toFixed(6) : ''; },
        get sumberTitik() { return this.akurasi === null ? 'Dipilih di peta' : 'Posisi GPS · akurasi ±' + this.akurasi + ' m'; },
        get namaJenis() { return config.jenis[this.tiket?.jenis_temuan || this.temuan] || ''; },
        get statusTiket() { return status[this.tiket?.status_tiket] || 'Periksa status terbaru melalui tautan tiket.'; },
        get sisaWaktu() { return Math.floor(this.tunggu / 60) + ' menit ' + this.tunggu % 60 + ' detik'; },
        get sibuk() { return !!this.proses; },
        get terkunci() { return config.demo || this.sibuk || this.belumPasti || !!this.tiket; },

        init() {
            if (this.tiket) return this.jedaLagi();
            if (config.kuota.terkunci) {
                jam = setInterval(() => {
                    this.tunggu = sisa(batas);
                    if (!this.tunggu) {
                        clearInterval(jam);
                        this.kuota = 3;
                    }
                }, 1000);
            }
            this.$nextTick(() => this.peta());
        },

        daftar: [], pusat: '', siap: false,
        arahkan() {
            if (this.terkunci) return;
            const d = this.daftar.find(item=>item.id===this.pusat);
            sesi++;
            pin?.remove();
            pin = null;
            this.lat = this.lng = null;
            this.pasti = this.mencari = false;
            this.galatTitik = this.catatanTitik = '';
            this.namaTitik = 'Belum ada titik dipilih';
            if (d) map.setView([d.label[1], d.label[0]],11.5,{animate:false});
            else map.fitBounds(cakupan,{padding:[14,14],animate:false});
            this.$refs.peta.focus({preventScroll:true});
        },
        async peta() {
            map = L.map(this.$refs.peta, {
                center: [-7.965,112.968], zoom: 10, zoomSnap: .25, maxBounds:area, maxBoundsViscosity:1,
                zoomControl: false, scrollWheelZoom: false, zoomAnimation: false,
            });
            L.control.zoom({ position: 'topright', zoomInTitle: 'Perbesar', zoomOutTitle: 'Perkecil' }).addTo(map);
            map.attributionControl.setPrefix(false);
            try {
                const sumber = await dataAcuan();
                this.daftar = [...sumber.daftar].sort((a,b)=>a.nama.localeCompare(b.nama,'id'));
                pasangAcuan(map, sumber, ()=>{this.ubinGagal=true;});
                cakupan = L.geoJSON(sumber.data).getBounds();
                this.siap = true;
                const awal = this.daftar.find(d=>'#'+d.id===window.location.hash);
                if (awal) {
                    this.pusat = awal.id;
                    this.$nextTick(()=>this.arahkan());
                }
            } catch {
                this.ubinGagal = true;
                return;
            }
            map.on('click', e => this.pilih(e.latlng));
            this.$refs.peta.addEventListener('keydown', e => {
                if (e.key === 'Enter' && e.target === map.getContainer()) {
                    e.preventDefault();
                    this.pilih(map.getCenter());
                }
            });
        },

        pilih(titik, akurasi = null) {
            if (this.terkunci || this.$refs.dialog.open) return;
            if (!L.latLngBounds(area).contains(titik)) {
                this.galatTitik = 'Pilih titik di dalam peta acuan.';
                if (pin) pin.setLatLng([this.lat,this.lng]);
                return;
            }
            this.mencari = true;
            this.pasti = false;
            this.galatGps = this.galatTitik = '';
            this.lat = +titik.lat.toFixed(7);
            this.lng = +titik.wrap().lng.toFixed(7);
            this.akurasi = akurasi;
            if (!pin) {
                pin = L.marker(titik, {
                    draggable: true, title: 'Geser titik temuan', keyboard: false, zIndexOffset: 500,
                    icon: L.divIcon({ className: 'pin-lapor', iconSize: [44, 44], iconAnchor: [22, 42],
                        html: '<svg width="36" height="42" viewBox="0 0 36 42" aria-hidden="true"><g transform="translate(18 19) scale(1)"><path d="M0 21 -11 10 C-19 2 -16 -15 0 -15 S19 2 11 10 Z" fill="#102c24" stroke="white" stroke-width="2" stroke-linejoin="round"/><circle r="6" fill="white"/></g></svg>' }),
                }).addTo(map).on('dragend', () => this.pilih(pin.getLatLng()));
            } else pin.setLatLng(titik);
            this.periksaTitik();
            this.$nextTick(() => this.$refs.pasti.scrollIntoView({ block: 'nearest', behavior: 'instant' }));
        },

        async periksaTitik() {
            const id = ++sesi;
            this.namaTitik = 'Memeriksa titik…';
            this.catatanTitik = this.wisata = this.riwayat = '';
            try {
                const hasil = await identifikasi(this.lat, this.lng, null, 'acuan');
                if (id !== sesi) return;
                this.namaTitik = hasil.label;
                this.catatanTitik = hasil.pasti ? '' : 'Periksa kembali titik latihan sebelum melanjutkan.';
            } catch {
                if (id !== sesi) return;
                this.namaTitik = 'Desa belum diketahui';
                this.catatanTitik = 'Nama desa akan diperiksa lagi saat dikirim.';
            } finally {
                if (id === sesi) this.mencari = false;
            }
        },

        konfirmasi() {
            if (!this.dipilih || this.mencari || this.terkunci) return;
            this.pasti = !this.pasti;
            this.galatTitik = '';
            if (!this.pasti) return fokus(this.$refs.peta);
            if (!this.temuan) fokus(this.$refs.form.querySelector('[name=jenis_temuan]'));
        },

        pilihFoto(event, i) {
            const input = event.target;
            const f = input.files[0];
            if (!f) return;
            this.tanpaPratinjau(i);
            if (!/\.(jpg|jpeg|png|webp)$/i.test(f.name) || f.size === 0 || f.size > 5 * 1024 * 1024) {
                this.foto[i] = { galat: 'Pilih foto JPG, PNG atau WebP hingga 5 MB. Hapus foto ' + (i + 1) + ' untuk menggantinya atau lanjutkan tanpa foto tersebut.' };
                return;
            }
            this.foto[i] = { url: URL.createObjectURL(f) };
        },

        tanpaPratinjau(i) {
            if (this.foto[i]?.url) {
                URL.revokeObjectURL(this.foto[i].url);
                this.foto[i].url = '';
            }
        },

        hapusFoto(i) {
            this.tanpaPratinjau(i);
            this.foto[i] = null;
            const input = this.$refs.form.elements['foto_' + (i + 1)];
            input.value = '';
            this.$nextTick(() => fokus(this.$refs.form.elements[this.foto.some(Boolean) ? input.name : 'foto_1']));
        },

        tinjau() {
            if (this.terkunci || this.tunggu || this.$refs.dialog.open) return;
            if (this.galatFoto) return fokus(this.$refs.galatFoto);
            this.galatJenis = !this.temuan;
            if (!this.pasti || this.mencari) {
                this.galatTitik = this.dipilih ? 'Konfirmasi titik temuan terlebih dahulu.' : 'Pilih titik di peta latihan.';
                return fokus(this.dipilih ? this.$refs.pasti : this.$refs.peta);
            }
            if (this.galatJenis) return fokus(this.$refs.form.querySelector('[name=jenis_temuan]'));
            this.pesan = '';
            this.perluEdit = false;
            this.bukaDialog();
        },

        bukaDialog() {
            this.$refs.dialog.showModal();
            this.$refs.dialog.scrollTop = 0;
        },

        gagal(teks, ragu = false, edit = false) {
            this.pesan = teks;
            this.belumPasti = ragu;
            this.perluEdit = edit;
            this.$nextTick(() => requestAnimationFrame(() => fokus(this.$refs.pesan)));
        },

        async kirim() {
            if (this.terkunci || this.perluEdit || !this.$refs.dialog.open || !this.pasti || !this.temuan || this.tunggu) return;
            if (!navigator.onLine) return this.gagal('Koneksi terputus. Laporan belum dikirim. Coba lagi setelah tersambung.');
            const data = new FormData(this.$refs.form);
            kunci ??= Array.from(crypto.getRandomValues(new Uint8Array(16)), b => b.toString(16).padStart(2, '0')).join('');
            return this.kontak(data);
        },

        cekBukti() {
            if (!this.sibuk && this.belumPasti && !this.tiket) return this.kontak(null);
        },

        async kontak(data) {
            const kirim = data !== null;
            this.pesan = '';
            this.proses = kirim ? 'Mengirim laporan…' : 'Memeriksa tiket…';
            pin?.dragging.disable();
            transfer = new AbortController();
            const batasWaktu = setTimeout(() => transfer.abort(), 25000);
            try {
                const respons = await fetch(kirim ? this.$refs.form.action : config.buktiUrl, {
                    method: kirim ? 'POST' : 'GET', body: data, cache: 'no-store',
                    headers: { Accept: 'application/json', 'X-Wanara-Submission': kunci },
                    signal: transfer.signal, redirect: 'error', mode: 'same-origin',
                });
                if (kirim && [403, 413, 419, 422, 429].includes(respons.status)) {
                    const alasan = {
                        403: 'Pengiriman tidak diizinkan. Periksa mode simulasi.',
                        413: 'Ukuran unggahan terlalu besar. Kurangi ukuran foto.',
                        419: 'Sesi berakhir. Simpan catatan sebelum memuat ulang.',
                        422: 'Periksa kembali jenis temuan, titik, foto, dan keterangan.',
                        429: 'Terlalu banyak permintaan. Tunggu sebentar sebelum mencoba lagi.',
                    };
                    if (respons.status === 422) {
                        const masalah = (await respons.json()).errors || {};
                        if (masalah.laporan) alasan[422] = 'Batas tiga laporan per 15 menit tercapai. Tunggu sebelum mencoba lagi.';
                        for (const [i, k] of ['foto_1', 'foto_2'].entries()) {
                            if (!masalah[k]) continue;
                            const pesan = masalah[k][0] || '';
                            const alasanFoto = pesan.startsWith('Foto belum bisa') ? pesan :
                                'Periksa format dan ukuran foto. Gunakan JPG, PNG atau WebP hingga 5 MB.';
                            alasan[422] = 'Foto ' + (i + 1) + ' · ' + alasanFoto;
                            if (this.foto[i] && !pesan.startsWith('Foto belum bisa disimpan')) {
                                this.foto[i].galat = 'Hapus foto ' + (i + 1) + ' untuk menggantinya atau lanjutkan tanpa foto tersebut.';
                            }
                        }
                        if (masalah.catatan) alasan[422] = 'Keterangan maksimal 500 karakter.';
                    }
                    this.gagal('Laporan belum dikirim. ' + alasan[respons.status], false, respons.status !== 429);
                    return;
                }
                if (respons.status !== (kirim ? 201 : 200)) throw new Error();
                const { success, data: tiket } = await respons.json();
                const url = new URL(respons.headers.get('Location') || '', location.origin);
                if (success !== true || !/^#LP-\d{4,}$/.test(tiket?.nomor_tiket) || !Object.hasOwn(status, tiket.status_tiket)
                    || tiket.jenis_temuan !== this.temuan || url.origin !== location.origin
                    || !/^\/lapor\/status\/[a-z0-9]{12}$/.test(url.pathname)) throw new Error();
                this.statusUrl = url.href;
                this.tiket = tiket;
                ++sesi;
                this.foto.forEach((_, i) => this.tanpaPratinjau(i));
                this.foto = [null, null];
                this.catatan = '';
                this.lat = this.lng = this.akurasi = null;
                this.pasti = false;
                this.$refs.form.reset();
                this.$refs.dialog.close();
                this.jedaLagi();
                this.$nextTick(() => fokus(this.$refs.selesai));
            } catch {
                // A failed connection (including 5xx) may occur after commit. Only read back.
                const awal = transfer.signal.aborted ? 'Waktu tunggu habis.' : kirim ? 'Konfirmasi server belum diterima.' : 'Tiket belum dapat dipastikan.';
                this.gagal(awal + ' Laporan mungkin sudah tersimpan. Jangan kirim ulang.', true);
            } finally {
                clearTimeout(batasWaktu);
                if (!this.belumPasti && !this.tiket) pin?.dragging.enable();
                this.proses = '';
            }
        },

        jedaLagi() {
            clearInterval(jam);
            const akhir = Date.now() + 60000;
            jam = setInterval(() => {
                this.jeda = sisa(akhir);
                if (!this.jeda) clearInterval(jam);
            }, 1000);
        },

        async salin(teks) {
            try {
                await navigator.clipboard.writeText(teks);
                this.salinan = 'Berhasil disalin.';
            } catch {
                this.salinan = 'Penyalinan diblokir. Tekan lama nomor atau tautan untuk menyalin.';
            }
        },

        destroy() {
            ++sesi;
            clearInterval(jam);
            transfer?.abort();
            this.foto.forEach((_, i) => this.tanpaPratinjau(i));
            map?.remove();
        },
    };
}
