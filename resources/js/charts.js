// Chart.js setup and the dashboard charts. Loaded on demand from app.js.
import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

// Chart defaults in the Daylight Glass palette.
Chart.defaults.color = '#5D5E66';
Chart.defaults.borderColor = 'rgba(20, 20, 22, 0.07)';
Chart.defaults.font.family = '"Inter Variable", Inter, system-ui, sans-serif';
Chart.defaults.font.size = 12;
Chart.defaults.plugins.legend.labels.boxWidth = 8;
Chart.defaults.plugins.legend.labels.boxHeight = 8;
Chart.defaults.plugins.legend.labels.usePointStyle = true;
Chart.defaults.plugins.tooltip.backgroundColor = '#141416';
Chart.defaults.plugins.tooltip.cornerRadius = 10;
Chart.defaults.plugins.tooltip.padding = 10;
Chart.defaults.plugins.tooltip.titleColor = '#FFFFFF';
Chart.defaults.plugins.tooltip.bodyColor = '#FFFFFF';
Chart.defaults.animation = { duration: 1200, easing: 'easeOutQuint' };
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
if (reducedMotion) {
    Chart.defaults.animation = false;
}
const palette = { accent: '#E4572E', fg: '#141416', muted: '#8A8880', soft: '#E4E2DD', info: '#1D4ED8', success: '#13733A', danger: '#BE1C1C', warning: '#A34B08' };

// Charts are described with data attributes so pages need no inline scripts.
const builders = {
    trend(el, d) {
        const ctx = el.getContext('2d');
        const hot = ctx.createLinearGradient(0, 0, 0, el.clientHeight || 260);
        hot.addColorStop(0, '#F06A35');
        hot.addColorStop(1, '#CF4813');
        const last = d.revenue.indexOf(Math.max(...d.revenue));
        return {
            data: {
                labels: d.labels,
                datasets: [
                    { type: 'bar', label: 'Revenue', data: d.revenue, backgroundColor: d.revenue.map((_, i) => (i === last ? hot : '#141416')), borderRadius: 10, borderSkipped: false, yAxisID: 'y', maxBarThickness: 34, order: 2 },
                    { type: 'line', label: 'Orders', data: d.orders, borderColor: '#8A8880', backgroundColor: '#FFFFFF', borderDash: [4, 4], cubicInterpolationMode: 'monotone', pointRadius: 3.5, pointBorderWidth: 2, pointHoverRadius: 5, borderWidth: 1.5, yAxisID: 'y1', order: 1 },
                ],
            },
            options: {
                maintainAspectRatio: false,
                // Bars rise one after another from the axis.
                animations: { y: { from: (c) => (c.type === 'data' ? c.chart.scales.y?.getPixelForValue(0) : undefined), delay: (c) => (c.type === 'data' && c.mode === 'default' ? c.dataIndex * 90 : 0) } },
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { position: 'bottom', align: 'start' }, tooltip: { callbacks: { label: (c) => c.dataset.label === 'Revenue' ? ` Revenue: $${c.parsed.y.toLocaleString('en-US')}` : ` Orders: ${c.parsed.y}` } } },
                scales: {
                    x: { grid: { display: false }, border: { display: false } },
                    y: { beginAtZero: true, border: { display: false }, ticks: { maxTicksLimit: 5, callback: (v) => '$' + Number(v).toLocaleString('en-US', { notation: 'compact' }) } },
                    y1: { beginAtZero: true, position: 'right', border: { display: false }, grid: { display: false }, ticks: { precision: 0, maxTicksLimit: 5 } },
                },
            },
        };
    },
    doughnut(el, d) {
        const colors = ['#E4572E', '#141416', '#8A8880', '#F6B59A', '#C9CCD6', '#5D5E66'];
        return {
            type: 'doughnut',
            data: { labels: d.labels, datasets: [{ data: d.values, backgroundColor: colors, borderColor: 'rgba(255,255,255,0.9)', borderWidth: 4, borderRadius: 8, hoverOffset: 6 }] },
            options: { maintainAspectRatio: false, cutout: '72%', animation: { animateRotate: true, animateScale: true, duration: 1400 }, plugins: { legend: { position: 'bottom' } } },
        };
    },
};

export function drawCharts() {
    document.querySelectorAll('canvas[data-chart]').forEach((el) => {
    const build = builders[el.dataset.chart];
    if (build) new Chart(el, build(el, JSON.parse(el.dataset.values)));
    el.closest('.chart-slot')?.classList.add('is-ready');
});
}
