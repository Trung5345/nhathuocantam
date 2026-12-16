document.querySelectorAll('[data-revenue-chart]').forEach((canvas) => {
    const rows = JSON.parse(canvas.dataset.revenueChart);
    if (!window.Chart) return;
    const currency = new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' });
    const area = canvas.dataset.chartStyle === 'area';
    const appearance = area
        ? { borderColor: '#d84d68', borderWidth: 2.5, backgroundColor: '#f9d4dc', fill: 'origin', tension: .32, pointRadius: 0, pointHoverRadius: 5 }
        : { backgroundColor: '#0056B3', borderRadius: 6, maxBarThickness: 36 };
    canvas.hidden = false;
    new Chart(canvas, {
        type: area ? 'line' : 'bar',
        data: {
            labels: rows.map((row) => row.label),
            datasets: [{ label: 'Doanh thu', data: rows.map((row) => row.total), ...appearance }],
        },
        options: {
            animation: false, maintainAspectRatio: false, responsive: true, interaction: { mode: 'index', intersect: false },
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: (context) => currency.format(context.parsed.y) } } },
            scales: { y: { beginAtZero: true, ticks: { callback: (value) => currency.format(value), maxTicksLimit: 5 } }, x: { grid: { display: false } } },
        },
    });
    const fallback = canvas.closest('[data-chart-panel]').querySelector('[data-chart-fallback]');
    if (fallback && rows.some((row) => row.total > 0)) fallback.hidden = true;
});

document.querySelectorAll('[data-stock-chart]').forEach((canvas) => {
    const rows = JSON.parse(canvas.dataset.stockChart);
    if (!window.Chart || !rows.some((row) => row.count)) return;
    canvas.hidden = false;
    canvas.closest('.stock-ring').classList.add('has-stock-canvas');
    new Chart(canvas, {
        type: 'doughnut',
        data: { labels: rows.map((row) => row.label), datasets: [{
            data: rows.map((row) => row.count), backgroundColor: rows.map((row) => row.color), borderWidth: 0,
        }] },
        options: { animation: false, cutout: '74%', plugins: { legend: { display: false } } },
    });
});
