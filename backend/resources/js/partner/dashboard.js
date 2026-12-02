import Chart from 'chart.js/auto';

document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.getElementById('revenue-chart');
    if (!canvas || !window.DASHBOARD?.revenueChart) return;

    const data = window.DASHBOARD.revenueChart;
    // Presentation only (redesign 2026-12): format labels in the page language.
    const isRtl = document.documentElement.dir === 'rtl';
    const numberLocale = isRtl ? 'ar-SA' : 'en-US';
    const fontFamily = isRtl ? 'Cairo' : 'Inter';
    const labels = Object.keys(data).map(date => {
        const d = new Date(date);
        return d.toLocaleDateString(numberLocale, { month: 'short', day: 'numeric' });
    });
    const values = Object.values(data);

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: 'الإيرادات',
                data: values,
                backgroundColor: 'rgba(6, 128, 127, 0.85)', // brand teal (primary-600)
                hoverBackgroundColor: 'rgba(17, 83, 95, 1)', // brand deep teal (primary-800)
                borderWidth: 0,
                maxBarThickness: 40,
                borderRadius: 6,
                borderSkipped: false,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    rtl: isRtl,
                    callbacks: {
                        label: ctx => ` ${ctx.parsed.y.toLocaleString(numberLocale)}`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        font: { family: fontFamily, size: 11 },
                        color: '#7e859b',
                    },
                },
                y: {
                    grid: { color: '#f3f4f8' },
                    ticks: {
                        font: { family: fontFamily, size: 11 },
                        color: '#7e859b',
                        callback: v => v.toLocaleString(numberLocale),
                    },
                    beginAtZero: true,
                },
            },
        },
    });
});
