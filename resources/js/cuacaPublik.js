// Gate server berlaku juga saat respons tersimpan atau tidak sesuai kontrak terbaru.
const alasan = {
    provider_evidence_missing: 'Sumber dan waktu pengamatan belum terverifikasi.',
    operational_readiness_blocked: 'Penilaian cuaca belum diaktifkan.',
    rain_unavailable: 'Catatan hujan belum lengkap.',
    exact_cdd_required: 'Jumlah hari kering belum pasti.',
    cdd_left_censored: 'Awal periode kering belum diketahui.',
    valid_rh_required: 'Kelembapan belum dapat diperiksa.',
    valid_wind_required: 'Data angin belum dapat diperiksa.',
};
const kosong = '—';
const angka = v => Number.isFinite(v) && v >= 0 ? v : kosong;

export default function cuacaPublik(izinServer) {
    let permintaan;
    return {
        cuaca: null, gagalCuaca: false, statusCuaca: '', alasanCuaca: '',
        async muatCuaca(kode) {
            permintaan?.abort();
            const controller = permintaan = new AbortController();
            this.cuaca = null;
            this.gagalCuaca = false;
            this.statusCuaca = 'Memuat…';
            this.alasanCuaca = '';
            if (!kode) return;
            try {
                const response = await fetch('/api/v1/forecast/risk-zone?zone=' + encodeURIComponent(kode), {
                    headers: { Accept: 'application/json' }, cache: 'no-store',
                    signal: AbortSignal.any([controller.signal, AbortSignal.timeout(12000)]),
                });
                if (!response.ok) throw new Error();
                const hasil = await response.json();
                if (controller.signal.aborted || this.desaTerpilih?.kode !== kode) return;
                if ((hasil.kode_desa ?? hasil.zone_id) !== kode) throw new Error();
                const siap = izinServer === true && hasil.operational_ready === true && hasil.simulation === false
                    && hasil.calculation_id && hasil.edition && hasil.anchor && hasil.cutoff
                    && hasil.products?.forecast && hasil.products?.observation && hasil.horizons;
                const lama = hasil.freshness_status === 'stale';
                const kurang = hasil.validation_status === 'invalid';
                this.statusCuaca = lama ? 'Data kedaluwarsa' : kurang ? 'Data belum lengkap' : 'Belum tersedia';
                this.alasanCuaca = lama ? 'Menunggu pembaruan cuaca.' : hasil.reason_codes?.map(k => alasan[k]).find(Boolean)
                    || 'Sumber dan waktu pengamatan belum terverifikasi.';
                if (siap && !lama && !kurang) {
                    this.cuaca = hasil;
                    this.statusCuaca = this.hariCuaca().every(h => h.fdi !== kosong) ? 'Tersedia' : 'Data belum lengkap';
                    this.alasanCuaca = '';
                }
            } catch {
                if (controller.signal.aborted) return;
                this.statusCuaca = 'Belum tersedia';
                this.gagalCuaca = true;
                this.alasanCuaca = 'Data cuaca gagal dimuat.';
            }
        },
        pesanKunjungan() {
            if (this.statusCuaca === 'Memuat…') return 'Memuat cuaca…';
            if (this.gagalCuaca) return this.alasanCuaca;
            const t = this.tanggalAktif();
            if (t !== this.hariIni && !this.hariCuaca().some(h=>h.tanggal === t && Number.isFinite(h.fdi)))
                return 'Prakiraan belum tersedia untuk tanggal ini';
            if (this.statusCuaca === 'Data kedaluwarsa') return 'Data cuaca kedaluwarsa.';
            if (this.statusCuaca === 'Data belum lengkap') return 'Data cuaca belum lengkap.';
            return this.cuaca ? 'Belum ada penilaian resmi untuk tanggal ini.' : 'Data cuaca hari ini belum terverifikasi.';
        },
        hariCuaca() {
            const c = this.cuaca;
            return [['Observasi', c?.observed], ...[1, 2, 3].map(i => ['H+' + i, c?.horizons?.['D+' + i]])]
                .map(([label, h]) => {
                    const produk = c?.products?.[h?.product_type];
                    const sah = h?.validation_status === 'valid' && h.freshness_status === 'fresh'
                        && h.valid_date && h.valid_from && h.valid_until && produk?.expected_identity?.source
                        && h.expected_version_id && h.expected_version_id === produk.expected_identity.version_id;
                    const batas = sah && h.cdd_left_censored === true && angka(h.cdd_lower_bound) !== kosong;
                    const cdd = batas ? '≥ ' + h.cdd_lower_bound : sah && h.cdd_left_censored === false ? angka(h.cdd) : kosong;
                    const fdi = typeof cdd === 'number' && h.eligible_for_calculation === true && h.components && h.fdi <= 100 ? angka(h.fdi) : kosong;
                    const rincian = sah ? [
                        label, produk.expected_identity.source, h.expected_version_id, 'Data mutakhir',
                        this.formatWaktu(h.valid_from) + ' hingga ' + this.formatWaktu(h.valid_until),
                        fdi === kosong ? h.reason_codes?.map(k => alasan[k]).find(Boolean) || 'Skor belum tersedia'
                            : 'Poin hari kering ' + angka(h.cdd_points) + ', kelembapan ' + angka(h.rh_points) + ', angin ' + angka(h.wind_points),
                    ].join(' · ') : label + (h?.freshness_status === 'stale' ? ' · Data kedaluwarsa' : ' · Data belum lengkap');
                    return { label, cdd, fdi, rincian, tanggal: h?.valid_date || '' };
                });
        },
    };
}
