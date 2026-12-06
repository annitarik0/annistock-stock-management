import './bootstrap';
import '@fontsource-variable/inter';

// The CSP build of Alpine never calls eval / new Function, so the Content-Security-
// Policy can drop 'unsafe-eval'. Templates use plain expressions; anything with
// arrow functions, template literals or globals lives in the components below.
import Alpine from '@alpinejs/csp';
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
window.Chart = Chart;
window.palette = { accent: '#E4572E', fg: '#141416', muted: '#8A8880', soft: '#E4E2DD', info: '#1D4ED8', success: '#13733A', danger: '#BE1C1C', warning: '#A34B08' };

// Top navigation: a dark pill slides to the hovered tab and back to the current one.
Alpine.data('pillNav', () => ({
    hot: null,
    instant: true,
    pill: { left: 0, width: 0, opacity: 0 },
    init() {
        this.$nextTick(() => this.reset(true));
        window.addEventListener('resize', () => this.reset(true));
    },
    current() { return this.$root.querySelector('[aria-current="page"]'); },
    moveTo(el, instant = false) {
        if (!el) { this.hot = null; this.pill.opacity = 0; return; }
        this.hot = el;
        this.instant = instant;
        this.pill = { left: el.offsetLeft, width: el.offsetWidth, opacity: 1 };
    },
    reset(instant = false) { this.moveTo(this.current(), instant); },
    pillStyle() { return `left:${this.pill.left}px;width:${this.pill.width}px;opacity:${this.pill.opacity}`; },
}));

// Side rail: the pill glides to the hovered action and hides when the pointer leaves.
Alpine.data('railNav', () => ({
    hot: null,
    on: false,
    y: 0,
    tone: '',
    instant: true,
    moveTo(el) {
        this.instant = !this.on;   // first hover: appear in place, then glide
        this.hot = el;
        this.y = el.getBoundingClientRect().top - this.$root.getBoundingClientRect().top - 6 - this.$root.clientTop;
        this.tone = el.dataset.tone || '';
        this.on = true;
    },
    reset() { this.hot = null; this.on = false; },
    pillStyle() { return `transform: translate3d(0, ${this.y}px, 0); opacity: ${this.on ? 1 : 0}`; },
    onFocusOut() { this.$nextTick(() => this.$root.contains(document.activeElement) || this.reset()); },
}));

// Top-bar quick search.
Alpine.data('quickSearch', () => ({
    q: '',
    results: [],
    open: false,
    active: -1,
    timer: null,
    loading: false,
    fetch() {
        clearTimeout(this.timer);
        if (this.q.trim().length < 2) { this.results = []; this.open = false; this.loading = false; return; }
        this.timer = setTimeout(async () => {
            const q = this.q;
            this.loading = true;
            this.open = true;
            try {
                const { data } = await window.axios.get('/api/search', { params: { q } });
                if (q !== this.q) return;
                this.results = data.results;
                this.active = -1;
            } catch {
                this.results = [];
            } finally {
                if (q === this.q) this.loading = false;
            }
        }, 180);
    },
    move(step) {
        if (!this.results.length) return;
        this.active = (this.active + step + this.results.length) % this.results.length;
    },
    go() {
        if (this.active >= 0 && this.results[this.active]) {
            window.location = this.results[this.active].url;
        } else {
            this.$root.querySelector('form').submit();
        }
    },
}));

// Order form: lines of product + quantity with a live total.
// The catalog and old input come from data attributes (JSON), not inline scripts.
Alpine.data('orderForm', () => ({
    products: [],
    lines: [{ product: '', qty: 1 }],
    init() {
        this.products = JSON.parse(this.$el.dataset.products || '[]');
        const old = JSON.parse(this.$el.dataset.lines || '[]');
        if (old.length) this.lines = old;
    },
    add() { this.lines.push({ product: '', qty: 1 }); },
    remove(i) { this.lines.splice(i, 1); if (!this.lines.length) this.add(); },
    find(id) { return this.products.find((p) => String(p.id) === String(id)); },
    lineTotal(line) { const p = this.find(line.product); return p ? p.price * (Number(line.qty) || 0) : 0; },
    get total() { return this.lines.reduce((sum, l) => sum + this.lineTotal(l), 0); },
    over(line) { const p = this.find(line.product); return !!p && Number(line.qty) > p.stock; },
    get canSubmit() { return this.lines.every((l) => l.product && !this.over(l)); },
    isSelected(p, line) { return String(p.id) === String(line.product); },
    optionLabel(p) { return `${p.name} — ${this.money(p.price)} (${p.stock} left)`; },
    stockMessage(line) { return `Only ${this.find(line.product)?.stock ?? 0} in stock.`; },
    money(v) { return '$' + v.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
}));

// Restock / stock-count form with a live "after" preview.
Alpine.data('stockForm', () => ({
    mode: 'in',
    qty: 0,
    current: 0,
    init() {
        this.mode = this.$el.dataset.mode === 'adjust' ? 'adjust' : 'in';
        this.qty = Number(this.$el.dataset.qty) || 0;
        this.current = Number(this.$el.dataset.current) || 0;
    },
    get after() {
        const n = Number(this.qty) || 0;
        return this.mode === 'adjust' ? n : this.current + n;
    },
}));

// Dashboard clock, ticks every second.
Alpine.data('liveClock', () => ({
    time: '',
    date: '',
    init() {
        const tick = () => {
            const now = new Date();
            this.time = now.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            this.date = now.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' });
        };
        tick();
        setInterval(tick, 1000);
    },
}));

window.Alpine = Alpine;
// Sign-in stage: a wide 3D loop on desktop, a tall one on phones, and a
// still frame for people who prefer less motion.
document.querySelectorAll('[data-stage-video]').forEach((v) => {
    const wide = window.matchMedia('(min-width: 1024px)');
    const still = window.matchMedia('(prefers-reduced-motion: reduce)');
    let current = '';
    const load = () => {
        const kind = wide.matches ? 'wide' : 'tall';
        if (kind === current) return;
        current = kind;
        const base = v.dataset[kind];
        v.poster = v.dataset[kind + 'Poster'];
        v.replaceChildren(
            Object.assign(document.createElement('source'), { src: base + '.webm', type: 'video/webm' }),
            Object.assign(document.createElement('source'), { src: base + '.mp4', type: 'video/mp4' }),
        );
        v.load();
        if (!still.matches) v.play().catch(() => {});
    };
    load();
    wide.addEventListener('change', load);
});

// Splash after sign-in: CSS ends it; this only removes the node afterwards.
document.querySelectorAll('[data-splash]').forEach((el) => {
    const done = () => el.remove();
    el.addEventListener('animationend', (e) => { if (e.animationName === 'splash-out') done(); });
    setTimeout(done, 1500);
});

// Page progress for link clicks and form submits that leave the page.
const progress = document.querySelector('[data-nav-progress]');
const progressStatus = document.querySelector('[data-nav-status]');
let progressTimer;
const startProgress = () => {
    if (!progress) return;
    progress.classList.remove('is-active');
    void progress.offsetWidth; // restart the animation
    progress.classList.add('is-active');
    if (progressStatus) progressStatus.textContent = 'Loading…';
    clearTimeout(progressTimer);
    progressTimer = setTimeout(stopProgress, 12000);
};
const stopProgress = () => {
    progress?.classList.remove('is-active');
    if (progressStatus) progressStatus.textContent = '';
};
document.addEventListener('click', (e) => {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const a = e.target.closest('a[href]');
    if (!a || (a.target && a.target !== '_self') || a.hasAttribute('download') || a.hasAttribute('data-no-progress')) return;
    const url = new URL(a.href, location.href);
    if (url.origin !== location.origin || !/^https?:$/.test(url.protocol)) return;
    if (url.pathname === location.pathname && url.search === location.search && url.hash) return;
    startProgress();
});
document.addEventListener('submit', (e) => {
    if (e.defaultPrevented || e.target.hasAttribute('data-no-progress') || e.target.target === '_blank') return;
    startProgress();
});
window.addEventListener('pageshow', stopProgress);

Alpine.start();

// Forms and selects describe their behaviour with data attributes, so the
// Content-Security-Policy can forbid inline event handlers.
document.addEventListener('submit', (e) => {
    const form = e.target.closest('form[data-confirm]');
    if (form && !window.confirm(form.dataset.confirm)) {
        e.preventDefault();
        e.stopImmediatePropagation();
    }
}, true);
document.addEventListener('change', (e) => {
    if (e.target.matches('select[data-autosubmit]') && e.target.form) {
        e.target.form.requestSubmit ? e.target.form.requestSubmit() : e.target.form.submit();
    }
});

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

document.querySelectorAll('canvas[data-chart]').forEach((el) => {
    const build = builders[el.dataset.chart];
    if (build) new Chart(el, build(el, JSON.parse(el.dataset.values)));
    el.closest('.chart-slot')?.classList.add('is-ready');
});

// Figures count up from zero. The final value is in the HTML, so nothing is lost without JS.
if (!reducedMotion) {
    document.querySelectorAll('[data-count]').forEach((el) => {
        const target = Number(el.dataset.count);
        if (!Number.isFinite(target) || target === 0) return;
        const format = el.dataset.format || 'int';
        const fmt = (v) => {
            if (format === 'money') return '$' + v.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            if (format === 'compact') return '$' + v.toLocaleString('en-US', { notation: 'compact', maximumFractionDigits: 1 });
            return Math.round(v).toLocaleString('en-US');
        };
        const final = el.textContent;
        const start = performance.now();
        const dur = 1200;
        const step = (now) => {
            const t = Math.min(1, Math.max(0, (now - start) / dur));
            const eased = 1 - Math.pow(1 - t, 4);
            el.textContent = t < 1 ? fmt(target * eased) : final;
            if (t < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    });
}
