import './bootstrap';

// Font di-bundle lokal agar aplikasi tetap rapi di jaringan intranet/offline.
import '@fontsource-variable/plus-jakarta-sans';
import '@fontsource-variable/jetbrains-mono';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

/** Format angka sebagai Rupiah tanpa desimal, contoh: Rp 1.250.000 */
window.rupiah = (value) => {
    const amount = Number(value) || 0;
    const formatted = Math.round(Math.abs(amount)).toLocaleString('id-ID');
    return (amount < 0 ? '-Rp ' : 'Rp ') + formatted;
};

window.formatTanggal = (date) =>
    date ? new Date(date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '-';

Alpine.start();

// Grafik hanya dimuat pada halaman yang memilikinya agar bundle utama tetap kecil.
const chartElements = document.querySelectorAll('[data-chart]');
if (chartElements.length > 0) {
    import('./charts').then(({ renderCharts }) => renderCharts(chartElements));
}
