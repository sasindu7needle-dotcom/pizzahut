/**
 * Admin panel bundle — kept separate from the kiosk game bundle.
 * Alpine (Breeze dropdowns, toggles) + Chart.js for the dashboard.
 */
import './bootstrap';

import Alpine from 'alpinejs';
import {
    Chart, BarController, BarElement, CategoryScale, LinearScale, Tooltip,
} from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

window.Alpine = Alpine;
Alpine.start();

/**
 * Single-series column charts: <canvas data-chart='{"labels":[…],"values":[…],"label":"Plays"}'>
 * Mark spec: ≤24px columns, 4px rounded data-end (square at baseline),
 * hairline solid grid, hover tooltip. Colours come from CSS tokens.
 */
function initCharts() {
    const css = getComputedStyle(document.documentElement);
    const rgb = (name) => `rgb(${css.getPropertyValue(name).trim().split(/\s+/).join(',')})`;
    const series = rgb('--brand-red');
    const ink = 'rgb(228 228 231)';      // primary text token
    const muted = 'rgb(161 161 170)';    // muted text token
    const grid = 'rgb(255 255 255 / .08)';

    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        const { labels, values, label } = JSON.parse(canvas.dataset.chart);

        new Chart(canvas, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label,
                    data: values,
                    backgroundColor: series,
                    hoverBackgroundColor: rgb('--brand-gold'),
                    maxBarThickness: 24,
                    borderRadius: { topLeft: 4, topRight: 4 },
                    borderSkipped: 'bottom',
                }],
            },
            options: {
                maintainAspectRatio: false,
                animation: { duration: 400 },
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: { grid: { display: false }, border: { color: grid }, ticks: { color: muted, maxRotation: 0, autoSkipPadding: 8 } },
                    y: {
                        beginAtZero: true,
                        grid: { color: grid, lineWidth: 1 },
                        border: { display: false },
                        ticks: { color: muted, precision: 0, maxTicksLimit: 5 },
                    },
                },
                plugins: {
                    legend: { display: false },     // single series: the card title names it
                    tooltip: {
                        backgroundColor: 'rgb(24 24 27)',
                        borderColor: 'rgb(63 63 70)',
                        borderWidth: 1,
                        titleColor: ink,
                        bodyColor: ink,
                        displayColors: false,
                        padding: 10,
                        callbacks: { label: (ctx) => `${ctx.parsed.y} ${label.toLowerCase()}` },
                    },
                },
            },
        });
    });
}

initCharts();
