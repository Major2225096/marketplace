import Alpine from 'alpinejs';
import {
    Chart, LineController, BarController, DoughnutController, LineElement, BarElement, ArcElement,
    PointElement, LinearScale, CategoryScale, Filler, Tooltip, Legend,
} from 'chart.js';

Chart.register(LineController, BarController, DoughnutController, LineElement, BarElement, ArcElement,
    PointElement, LinearScale, CategoryScale, Filler, Tooltip, Legend);

window.Alpine = Alpine;
Alpine.start();

const gbp = new Intl.NumberFormat('en-GB', { style: 'currency', currency: document.documentElement.dataset.currency || 'GBP', maximumFractionDigits: 0 });
const palette = ['#c24f23', '#1c1917', '#e2834f', '#78716c', '#f4cdb1', '#a8a29e', '#823320', '#d6d3d1'];

Chart.defaults.font.family = "'Instrument Sans', ui-sans-serif, system-ui, sans-serif";
Chart.defaults.color = '#78716c';
Chart.defaults.plugins.tooltip.backgroundColor = '#1c1917';
Chart.defaults.plugins.tooltip.padding = 10;
Chart.defaults.plugins.tooltip.cornerRadius = 8;

/**
 * <canvas data-chart='{"type":"line","labels":[...],"series":[{"label":"GMV","data":[...]}],"money":true}'>
 * Money values arrive in pence.
 */
document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
    const cfg = JSON.parse(canvas.dataset.chart);
    const money = cfg.money !== false;
    const fmt = (v) => (money ? gbp.format(v / 100) : v);

    const datasets = cfg.series.map((s, i) => {
        const color = s.color || palette[i % palette.length];
        if (cfg.type === 'doughnut') {
            return { label: s.label, data: s.data, backgroundColor: palette, borderWidth: 0 };
        }
        const ctx = canvas.getContext('2d');
        const grad = ctx.createLinearGradient(0, 0, 0, canvas.clientHeight || 260);
        grad.addColorStop(0, color + '33');
        grad.addColorStop(1, color + '00');
        return {
            label: s.label, data: s.data, borderColor: color,
            backgroundColor: cfg.type === 'bar' ? color : grad,
            fill: cfg.type === 'line' && i === 0, tension: 0.35, borderWidth: 2,
            pointRadius: 0, pointHoverRadius: 4, borderRadius: 6, maxBarThickness: 28,
        };
    });

    new Chart(canvas, {
        type: cfg.type,
        data: { labels: cfg.labels, datasets },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            cutout: cfg.type === 'doughnut' ? '70%' : undefined,
            plugins: {
                legend: { display: cfg.type === 'doughnut' || datasets.length > 1, position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 16 } },
                tooltip: { callbacks: { label: (c) => ` ${c.dataset.label || c.label}: ${fmt(c.parsed.y ?? c.parsed)}` } },
            },
            scales: cfg.type === 'doughnut' ? {} : {
                x: { grid: { display: false }, ticks: { maxTicksLimit: 8, maxRotation: 0 } },
                y: { beginAtZero: true, grid: { color: '#f5f5f4' }, border: { display: false }, ticks: { callback: fmt, maxTicksLimit: 5 } },
            },
        },
    });
});
