import Chart from 'chart.js/auto';

const palette = [
    '#2f4496', '#ffc20e', '#3fb4c0', '#6a80d4', '#93a6e2',
    '#e6ab00', '#10b981', '#f43f5e', '#8b5cf6', '#64748b',
];

const money = (value) => new Intl.NumberFormat(undefined, {
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
}).format(Math.round(Number(value) || 0));

function readData() {
    const node = document.getElementById('client-charts-data');
    if (!node) return null;

    try {
        return JSON.parse(node.textContent);
    } catch (error) {
        return null;
    }
}

function init() {
    const data = readData();
    if (!data) return;

    Chart.defaults.font.family = "'Source Sans 3', ui-sans-serif, system-ui, sans-serif";
    Chart.defaults.color = '#55627f';
    Chart.defaults.borderColor = 'rgba(224, 230, 240, 0.8)';

    const trendCanvas = document.getElementById('chart-recovery-trend');
    if (trendCanvas) {
        new Chart(trendCanvas, {
            type: 'line',
            data: {
                labels: data.monthly.labels,
                datasets: [
                    {
                        label: 'Recovered',
                        data: data.monthly.recovered,
                        borderColor: '#2f4496',
                        backgroundColor: 'rgba(47, 68, 150, 0.12)',
                        pointBackgroundColor: '#2f4496',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.35,
                    },
                    {
                        label: 'Placed value',
                        data: data.monthly.placedValue,
                        borderColor: '#ffc20e',
                        backgroundColor: 'transparent',
                        pointBackgroundColor: '#ffc20e',
                        borderWidth: 2,
                        borderDash: [6, 4],
                        tension: 0.35,
                        fill: false,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true } },
                    tooltip: {
                        callbacks: {
                            label: (context) => `${context.dataset.label}: ${money(context.parsed.y)}`,
                        },
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { callback: (value) => money(value) },
                    },
                    x: { grid: { display: false } },
                },
            },
        });
    }

    const statusCanvas = document.getElementById('chart-status');
    if (statusCanvas) {
        new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: data.status.labels,
                datasets: [{
                    data: data.status.values,
                    backgroundColor: palette,
                    borderColor: '#ffffff',
                    borderWidth: 2,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true } },
                },
            },
        });
    }

    const trackingCanvas = document.getElementById('chart-tracking');
    if (trackingCanvas) {
        new Chart(trackingCanvas, {
            type: 'bar',
            data: {
                labels: data.tracking.labels,
                datasets: [{
                    label: 'Beneficiaries',
                    data: data.tracking.values,
                    backgroundColor: ['#93a6e2', '#3fb4c0', '#2f4496', '#ffc20e', '#10b981'],
                    borderRadius: 4,
                    maxBarThickness: 34,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                    },
                    y: { grid: { display: false } },
                },
            },
        });
    }

    const stageCanvas = document.getElementById('chart-stage');
    if (stageCanvas) {
        new Chart(stageCanvas, {
            type: 'bar',
            data: {
                labels: data.stage.labels,
                datasets: [{
                    label: 'Beneficiaries',
                    data: data.stage.values,
                    backgroundColor: ['#3fb4c0', '#f43f5e', '#ffc20e', '#64748b'],
                    borderRadius: 4,
                    maxBarThickness: 48,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                    },
                    x: { grid: { display: false } },
                },
            },
        });
    }

    const agingCanvas = document.getElementById('chart-aging');
    if (agingCanvas) {
        new Chart(agingCanvas, {
            type: 'bar',
            data: {
                labels: data.aging.labels,
                datasets: [{
                    label: 'Outstanding',
                    data: data.aging.values,
                    backgroundColor: ['#93a6e2', '#facc15', '#fb923c', '#f43f5e', '#be123c', '#94a3b8'],
                    borderRadius: 4,
                    maxBarThickness: 56,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (context) => `Outstanding: ${money(context.parsed.y)}`,
                        },
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { callback: (value) => money(value) },
                    },
                    x: { grid: { display: false } },
                },
            },
        });
    }

    const collectorsCanvas = document.getElementById('chart-collectors');
    if (collectorsCanvas) {
        new Chart(collectorsCanvas, {
            type: 'bar',
            data: {
                labels: data.collectors.labels,
                datasets: [{
                    label: 'Recovered',
                    data: data.collectors.values,
                    backgroundColor: '#2f4496',
                    borderRadius: 4,
                    maxBarThickness: 30,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (context) => `Recovered: ${money(context.parsed.x)}`,
                        },
                    },
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { callback: (value) => money(value) },
                    },
                    y: { grid: { display: false } },
                },
            },
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
