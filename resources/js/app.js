import './bootstrap';
import Chart from 'chart.js/auto';

window.Chart = Chart;

// Log out after SESSION_LIFETIME minutes without keyboard/mouse/touch input.
// Fires one minute early so the CSRF token is still valid when the form posts.
const idleMinutes = Number(document.querySelector('meta[name="idle-timeout-minutes"]')?.content);
if (idleMinutes) {
    let timer;
    const reset = () => {
        clearTimeout(timer);
        timer = setTimeout(() => document.getElementById('logout-form')?.submit(), Math.max(1, idleMinutes - 1) * 60_000);
    };
    ['pointerdown', 'keydown', 'touchstart', 'scroll', 'mousemove'].forEach((e) => window.addEventListener(e, reset, { passive: true }));
    reset();
}

// Countdown to an ISO timestamp: <span x-data="countdown('2026-01-01T00:00:00+08:00')" x-text="label"></span>
document.addEventListener('alpine:init', () => {
    window.Alpine.data('countdown', (target) => ({
        label: '',
        timer: null,
        init() {
            this.tick();
            this.timer = setInterval(() => this.tick(), 1000);
        },
        destroy() {
            clearInterval(this.timer);
        },
        tick() {
            let s = Math.max(0, Math.floor((new Date(target) - new Date()) / 1000));
            if (s === 0) {
                this.label = 'Closed';
                return;
            }
            const d = Math.floor(s / 86400); s %= 86400;
            const h = Math.floor(s / 3600); s %= 3600;
            const m = Math.floor(s / 60); s %= 60;
            this.label = (d ? d + 'd ' : '') + [h, m, s].map((n) => String(n).padStart(2, '0')).join(':');
        },
    }));

    // Ballot selections. positions: [{id, max, abstain}], initial: {positionId: [candidateIds]} ([] = abstain)
    window.Alpine.data('ballot', (positions, initial) => ({
        picks: {},
        abstained: {},
        init() {
            positions.forEach((p) => {
                const prior = initial[p.id];
                this.picks[p.id] = Array.isArray(prior) ? prior.map(Number) : [];
                this.abstained[p.id] = Array.isArray(prior) && prior.length === 0;
            });
        },
        has(pos, id) {
            return this.picks[pos].includes(id);
        },
        full(pos, max) {
            return this.picks[pos].length >= max;
        },
        pick(pos, id, max) {
            this.abstained[pos] = false;
            if (max === 1) {
                this.picks[pos] = [id];
            } else if (this.has(pos, id)) {
                this.picks[pos] = this.picks[pos].filter((c) => c !== id);
            } else if (!this.full(pos, max)) {
                this.picks[pos] = [...this.picks[pos], id];
            }
        },
        abstain(pos) {
            this.picks[pos] = [];
            this.abstained[pos] = true;
        },
        done(pos) {
            return this.picks[pos].length > 0 || this.abstained[pos];
        },
        get doneCount() {
            return positions.filter((p) => this.done(p.id)).length;
        },
        get total() {
            return positions.length;
        },
        payload() {
            const out = {};
            positions.forEach((p) => {
                if (this.done(p.id)) out[p.id] = this.abstained[p.id] ? [] : this.picks[p.id];
            });
            return out;
        },
    }));

    // Native drag-to-reorder of direct children marked [data-sort-id]:
    // <ul x-data="sortable(ids => $wire.reorder(ids))"><li draggable="true" data-sort-id="1">…
    window.Alpine.data('sortable', (onSorted) => ({
        init() {
            let dragged = null;
            const item = (e) => {
                const el = e.target.closest('[data-sort-id]');
                return el && el.parentElement === this.$el ? el : null;
            };

            this.$el.addEventListener('dragstart', (e) => {
                dragged = item(e);
                if (!dragged) return;
                e.stopPropagation();
                e.dataTransfer.effectAllowed = 'move';
                dragged.classList.add('opacity-40');
            });
            this.$el.addEventListener('dragover', (e) => {
                const over = dragged && item(e);
                if (!over) return;
                e.preventDefault();
                if (over === dragged) return;
                const r = over.getBoundingClientRect();
                this.$el.insertBefore(dragged, e.clientY - r.top > r.height / 2 ? over.nextSibling : over);
            });
            this.$el.addEventListener('dragend', () => {
                if (!dragged) return;
                dragged.classList.remove('opacity-40');
                dragged = null;
                onSorted([...this.$el.children].map((el) => el.dataset.sortId).filter(Boolean));
            });
        },
    }));

    // Bar/doughnut chart from server data: x-data="chart('bar', labels, values, 'Votes')"
    window.Alpine.data('chart', (type, labels, values, label = '') => ({
        instance: null,
        init() {
            this.instance = new Chart(this.$refs.canvas, {
                type,
                data: {
                    labels,
                    datasets: [{
                        label,
                        data: values,
                        backgroundColor: type === 'doughnut'
                            ? ['#0055A5', '#FFD400', '#0B2545', '#60a5fa', '#f59e0b', '#94a3b8']
                            : '#0055A5',
                        borderRadius: type === 'bar' ? 6 : 0,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: type === 'bar' && labels.length > 4 ? 'y' : 'x',
                    plugins: { legend: { display: type === 'doughnut' } },
                    scales: type === 'bar' ? { x: { beginAtZero: true, ticks: { precision: 0 } }, y: { beginAtZero: true, ticks: { precision: 0 } } } : {},
                },
            });
        },
        destroy() {
            this.instance?.destroy();
        },
    }));
});
