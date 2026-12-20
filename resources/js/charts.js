import {
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    Legend,
    LinearScale,
    Tooltip,
} from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Legend, Tooltip);

const palette = {
    brand: '#2648d8',
    navy: '#14244b',
    accent: '#4cb0f5',
    grid: '#e2e8f0',
    text: '#64748b',
};

const compactRupiah = (value) => {
    const abs = Math.abs(value);
    if (abs >= 1_000_000_000) return `${(value / 1_000_000_000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} M`;
    if (abs >= 1_000_000) return `${(value / 1_000_000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} jt`;
    if (abs >= 1_000) return `${(value / 1_000).toLocaleString('id-ID', { maximumFractionDigits: 0 })} rb`;
    return value.toLocaleString('id-ID');
};

/**
 * Elemen <canvas data-chart='{"labels":[...],"series":[{"label":"...","data":[...],"color":"brand"}]}'>
 */
export function renderCharts(elements) {
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.font.size = 12;
    Chart.defaults.color = palette.text;

    elements.forEach((canvas) => {
        let config;
        try {
            config = JSON.parse(canvas.dataset.chart);
        } catch {
            return;
        }

        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: config.labels,
                datasets: config.series.map((series) => ({
                    label: series.label,
                    data: series.data,
                    backgroundColor: palette[series.color] ?? series.color ?? palette.brand,
                    borderRadius: 3,
                    maxBarThickness: 22,
                    categoryPercentage: 0.7,
                    barPercentage: 0.9,
                })),
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'bottom',
                        align: 'start',
                        labels: { boxWidth: 10, boxHeight: 10, useBorderRadius: true, borderRadius: 2, padding: 16 },
                    },
                    tooltip: {
                        backgroundColor: '#0e1a38',
                        padding: 10,
                        callbacks: {
                            label: (ctx) => ` ${ctx.dataset.label}: Rp ${Number(ctx.parsed.y).toLocaleString('id-ID')}`,
                        },
                    },
                },
                scales: {
                    x: { grid: { display: false }, border: { color: palette.grid } },
                    y: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: palette.grid },
                        ticks: { callback: (value) => compactRupiah(value), maxTicksLimit: 6 },
                    },
                },
            },
        });
    });
}
