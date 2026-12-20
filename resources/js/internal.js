export { default as petaKerja } from './petugasTiket';

export function ruangKerja() {
    let tombol;
    return {
        ringkas: false, luring: !navigator.onLine, sibuk: false,
        aksi: '', sasaran: '', dasar: '', akibat: '', catatan: '',
        init() {
            window.addEventListener('offline', () => { this.luring = true; });
            window.addEventListener('online', () => { this.luring = false; });
            window.addEventListener('pageshow', e => {
                if (e.persisted && this.sibuk) location.reload();
            });
        },
        tinjau(event) {
            const form = event.target;
            if (!form.hasAttribute('data-sasaran')) return;
            const pilihan = event.submitter;
            if (pilihan && pilihan === tombol && this.$refs.keputusan.open && !this.sibuk && !this.luring) {
                this.sibuk = true;
                return;
            }
            event.preventDefault();
            if (this.sibuk || this.$refs.keputusan.open || !pilihan?.dataset.akibat) return;
            tombol = pilihan;
            this.aksi = pilihan.textContent.trim();
            this.sasaran = form.dataset.sasaran;
            this.dasar = form.dataset.dasar;
            this.akibat = pilihan.dataset.akibat;
            this.catatan = [...form.querySelectorAll('textarea, input:not([type=hidden]), select')]
                .filter(el => !el.disabled && el.value)
                .map(el => el.files ? el.files[0]?.name : el.selectedOptions?.[0]?.textContent || el.value)
                .join(' · ');
            this.$refs.keputusan.showModal();
        },
        lanjut() {
            if (this.sibuk || this.luring || !tombol || !this.$refs.keputusan.open) return;
            tombol.form.requestSubmit(tombol);
        },
    };
}
