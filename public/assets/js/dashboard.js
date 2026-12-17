'use strict';
(function () {
  const el = document.getElementById('monthlyChart');
  if (!el) return;
  const c = window.config.colors;
  const full = v => 'PKR ' + v.toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const short = v => v >= 1e7 ? +(v / 1e7).toFixed(1) + ' cr' : v >= 1e5 ? +(v / 1e5).toFixed(1) + ' lac' : v >= 1e3 ? +(v / 1e3).toFixed(1) + 'k' : String(Math.round(v));
  new ApexCharts(el, {
    chart: { type: 'bar', height: 290, toolbar: { show: false }, fontFamily: 'inherit' },
    series: [{ name: 'Invoiced', data: JSON.parse(el.dataset.values) }],
    colors: [c.primary],
    plotOptions: { bar: { borderRadius: 4, borderRadiusApplication: 'end', columnWidth: '45%' } },
    dataLabels: { enabled: false },
    grid: { borderColor: c.borderColor, strokeDashArray: 4 },
    xaxis: { categories: JSON.parse(el.dataset.labels), axisBorder: { show: false }, axisTicks: { show: false }, labels: { style: { colors: c.textMuted } } },
    yaxis: { min: 0, labels: { formatter: short, style: { colors: c.textMuted } } },
    tooltip: { y: { formatter: full } }
  }).render();
})();
