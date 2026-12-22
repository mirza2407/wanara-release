import './bootstrap';
import Alpine from 'alpinejs';
import Swal from 'sweetalert2';
import L from 'leaflet';
import pantauanPeta from './pantauan';
import laporAsap from './laporAsap';
import { ruangKerja, petaKerja } from './internal';

window.Alpine = Alpine;
window.Swal = Swal;
// Only the legacy chart panel needs Chart.js.
if (document.getElementById('chartTrenCdd')) {
    window.Chart = (await import('chart.js/auto')).default;
}
window.L = L;
window.pantauanPeta = pantauanPeta;
window.laporAsap = laporAsap;
Alpine.data('ruangKerja', ruangKerja);
Alpine.data('petaKerja', petaKerja);

// Current public controls use Alpine and native HTML.
document.addEventListener('DOMContentLoaded', () => {
    if (document.querySelector('[class*="hs-"], [data-hs-overlay], [data-hs-select]')) {
        import('preline').then(() => window.HSStaticMethods?.autoInit());
    }

    // Inisialisasi Mode Terang Tinggi dari localStorage
    if (localStorage.getItem('pyroguard_mode_terang_tinggi') === 'true') {
        document.documentElement.classList.add('mode-terang-tinggi');
    }
});

window.toggleModeTerangTinggi = function () {
    const isHigh = document.documentElement.classList.toggle('mode-terang-tinggi');
    localStorage.setItem('pyroguard_mode_terang_tinggi', isHigh ? 'true' : 'false');
    return isHigh;
};

// Registrasi Progressive Web App (PWA) Service Worker (Â§12 & Â§18)
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch((err) => {
            // Silently fallback if service worker cannot be registered in dev
            console.log('SW registration note:', err.message);
        });
    });
}

Alpine.start();
