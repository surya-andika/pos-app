// Grafik penjualan. Hanya dimuat di halaman laporan supaya halaman lain tetap ringan.
import { Chart, LineController, LineElement, PointElement, LinearScale, CategoryScale, Filler, Tooltip } from 'chart.js';

Chart.register(LineController, LineElement, PointElement, LinearScale, CategoryScale, Filler, Tooltip);
Chart.defaults.font.family = 'Quicksand, sans-serif';

const warna = (nama) => getComputedStyle(document.documentElement).getPropertyValue(nama).trim();
const rupiah = (v) => 'Rp' + new Intl.NumberFormat('id-ID').format(v);

window.gambarGrafikPenjualan = (kanvas, label, nilai) => {
    const buat = () => new Chart(kanvas, {
        type: 'line',
        data: {
            labels: label,
            datasets: [{
                data: nilai,
                borderColor: warna('--c-brand'),
                backgroundColor: warna('--c-brand-soft'),
                fill: true,
                tension: 0.25,
                pointRadius: 2,
                pointBackgroundColor: warna('--c-brand'),
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: (c) => rupiah(c.parsed.y) } },
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { color: warna('--c-muted'), callback: (v) => 'Rp' + new Intl.NumberFormat('id-ID', { notation: 'compact' }).format(v) },
                    grid: { color: warna('--c-line') },
                    border: { display: false },
                },
                x: { ticks: { color: warna('--c-muted'), maxRotation: 0, autoSkip: true }, grid: { display: false } },
            },
        },
    });

    let grafik = buat();
    // Gambar ulang saat tampilan terang/gelap diganti.
    new MutationObserver(() => { grafik.destroy(); grafik = buat(); })
        .observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
};
