import { motionPreset } from '../motion/presets';
import { prefersReducedMotion } from '../motion/reduced';

const token = (name, fallback) => {
    const value = getComputedStyle(document.documentElement).getPropertyValue(name).trim();

    return value || fallback;
};

export const registerCheckInChart = () => {
    window.Alpine.data('checkInChart', () => ({
        chart: null,
        Chart: null,
        async start() {
            const module = await import('chart.js/auto');
            this.Chart = module.default;
            this.renderChart();
            document.addEventListener('livewire:morphed', () => this.renderChart());
        },
        series() {
            const node = this.$root.querySelector('[data-ops-series]');

            try {
                const payload = JSON.parse(node?.textContent || '{}');

                return {
                    labels: Array.isArray(payload.labels) ? payload.labels : [],
                    counts: Array.isArray(payload.counts) ? payload.counts : [],
                };
            } catch {
                return { labels: [], counts: [] };
            }
        },
        renderChart() {
            const canvas = this.$refs.canvas;

            if (!canvas || !this.Chart) {
                return;
            }

            const { labels, counts } = this.series();
            const dark = document.documentElement.classList.contains('dark');
            const grid = dark ? 'rgba(204, 251, 241, 0.12)' : 'rgba(11, 61, 74, 0.12)';
            const label = dark ? '#ccfbf1' : token('--es-teal', '#0b3d4a');

            if (!this.chart) {
                this.chart = new this.Chart(canvas, {
                    type: 'bar',
                    data: {
                        labels,
                        datasets: [{
                            data: counts,
                            backgroundColor: token('--es-coral', '#e85d4c'),
                            borderRadius: 6,
                            maxBarThickness: 28,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: prefersReducedMotion()
                            ? false
                            : {
                                duration: motionPreset.standard.duration * 1000,
                                easing: 'easeOutQuart',
                                delay: (context) => context.dataIndex * 35,
                            },
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { ticks: { color: label, maxRotation: 0 }, grid: { display: false } },
                            y: { beginAtZero: true, ticks: { color: label, precision: 0 }, grid: { color: grid } },
                        },
                    },
                });

                return;
            }

            this.chart.data.labels = labels;
            this.chart.data.datasets[0].data = counts;
            this.chart.update();
        },
    }));
};
