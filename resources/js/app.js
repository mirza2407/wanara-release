import './bootstrap';
import jelajah from './jelajah';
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
Alpine.data('jelajah', jelajah);
Alpine.data('ruangKerja', ruangKerja);
Alpine.data('petaKerja', petaKerja);

// Current public controls use Alpine and native HTML.
document.addEventListener('DOMContentLoaded', () => {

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

Alpine.start();
