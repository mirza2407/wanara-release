// Baca kontrol asli, termasuk nilai yang dipulihkan browser. Editor juga
// berfungsi saat modul Alpine untuk navigasi tidak berhasil dimuat.
(() => {
    const el = id => document.getElementById(id);
    const form = el('editor-siaran');
    const {jenis_siaran: jenis, zona_id: zona, kanal, judul_pesan: judul, isi_pesan: isi} = form.elements;
    const dialog = el('konfirmasi-siaran');
    const simulasikan = el('terapkan-simulasi');
    const reset = el('terapkan-reset');
    const galat = el('galat-siaran');
    const status = el('status-draf');
    const awal = status.textContent.trim();
    const terkunci = form.dataset.terkunci === '1';
    const tombol = [el('simpan-siaran'), el('uji-siaran')];
    let sibuk = false;
    let diubah = form.dataset.galat === '1';
    const pilihan = select => select.selectedOptions[0]?.textContent.trim() || '';

    function tampil() {
        el('kanal-siaran').textContent = pilihan(kanal);
        el('wilayah-siaran').textContent = pilihan(zona);
        el('judul-siaran').textContent = judul.value.trim() || 'Judul belum diisi';
        el('isi-siaran').textContent = isi.value.trim() || 'Isi pesan belum ditulis.';
        status.textContent = diubah ? 'Perubahan belum disimpan.' : awal;
        zona.setCustomValidity(zona.selectedOptions[0]?.disabled ? 'Pilih ulang wilayah.' : '');
        judul.setCustomValidity(judul.value.trim() ? '' : 'Isi judul pesan.');
        isi.setCustomValidity('');
        const masalah = terkunci ? 'Keluar dari mode demo untuk menyimpan atau mencatat simulasi.'
            : !navigator.onLine ? 'Koneksi terputus. Isian tetap ada selama halaman terbuka.' : '';
        galat.hidden = !masalah;
        galat.textContent = masalah;
        for (const b of tombol) b.disabled = !!masalah || sibuk;
        el('reset-siaran').disabled = sibuk;
        simulasikan.disabled = !!masalah || sibuk;
    }

    function ubah(event) {
        if (event.target === jenis) {
            judul.value = pilihan(jenis);
            isi.value = jenis.selectedOptions[0].dataset.isi;
        }
        diubah = true;
        tampil();
    }
    form.addEventListener('input', ubah);
    form.addEventListener('change', ubah);
    function tinjau(uji) {
        tampil();
        if (uji) {
            if (!isi.value.trim()) isi.setCustomValidity('Lengkapi isi pesan sebelum simulasi.');
            if (!form.reportValidity() || simulasikan.disabled) return;
        }
        el('aksi-siaran').textContent = uji ? 'Simulasikan siaran?' : 'Reset pesan?';
        el('sasaran-siaran').textContent = uji
            ? [judul.value.trim(), pilihan(zona), pilihan(kanal)].join(' · ') : 'Kembali ke templat Waspada';
        el('akibat-siaran').textContent = uji
            ? 'Pesan dicatat di riwayat tanpa dikirim. Draf dan peringatan resmi tidak berubah.'
            : 'Perubahan di layar akan hilang. Draf yang tersimpan tetap ada.';
        simulasikan.hidden = !uji;
        reset.hidden = uji;
        dialog.showModal();
    }
    el('uji-siaran').onclick = () => tinjau(true);
    el('reset-siaran').onclick = () => tinjau(false);
    el('batal-siaran').onclick = () => dialog.close();
    reset.onclick = () => {
        dialog.close();
        kanal.selectedIndex = jenis.selectedIndex = 0;
        zona.value = '';
        ubah({target:jenis});
        jenis.focus();
    };
    form.addEventListener('submit', event => {
        const uji = event.submitter === simulasikan;
        if (sibuk || terkunci || !navigator.onLine || (uji && (!dialog.open || simulasikan.hidden))) {
            event.preventDefault();
            return;
        }
        sibuk = true;
        // Pertahankan name/value tombol sampai browser menyusun permintaan.
        if (event.submitter) event.submitter.textContent = uji ? 'Mencatat…' : 'Menyimpan…';
        form.setAttribute('aria-busy', 'true');
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted && sibuk) return location.reload();
        tampil();
    });
    for (const event of ['online', 'offline']) window.addEventListener(event, tampil);
    tampil();
})();
