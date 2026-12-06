/* Graphiques du dashboard Formations (Chart.js local). Les données viennent de la base via data-json. */
(function () {
  'use strict';
  if (typeof Chart === 'undefined') { return; }
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var C = { forest: '#14532d', green: '#2e7d32', leaf: '#7cb342', leaf3: '#a5d07a', lime: '#c8f25a', gold: '#e6a91f', water: '#3a9bd1', red: '#d9534f', violet: '#7c6fd6', mint: '#e7f2df', sand: '#c98a4b', grid: '#e7ebe1', ink: '#3a4a3f' };
  var palette = [C.forest, C.leaf, C.gold, C.water, C.violet, C.sand, C.leaf3, C.red, '#8fcbea', '#0b2c1a'];
  Chart.defaults.font.family = '"DM Sans", system-ui, sans-serif';
  Chart.defaults.font.size = 12.5;
  Chart.defaults.color = C.ink;
  Chart.defaults.animation = reduce ? false : { duration: 900, easing: 'easeOutQuart' };
  Chart.defaults.plugins.legend.labels.usePointStyle = true;
  Chart.defaults.plugins.legend.labels.boxWidth = 8;
  Chart.defaults.plugins.tooltip.backgroundColor = '#0b2c1a';
  Chart.defaults.plugins.tooltip.padding = 11;
  Chart.defaults.plugins.tooltip.cornerRadius = 10;

  var short = function (s, n) { s = String(s); return s.length > n ? s.slice(0, n - 1) + '…' : s; };
  var fullTitle = { callbacks: { title: function (items) { return items.length ? items[0].label : ''; } } };
  var intAxis = { beginAtZero: true, ticks: { precision: 0 }, grid: { color: C.grid }, border: { display: false } };
  var noGrid = { grid: { display: false }, border: { display: false } };
  var lbl = function (arr, n) { return arr.map(function (l) { return short(l, n); }); };
  // les libellés courts pour l'axe, les titres complets dans l'info-bulle
  var tipWith = function (full) { return { callbacks: { title: function (items) { return items.length ? full[items[0].dataIndex] : ''; } } }; };

  var build = {
    line: function (ctx, d) {
      var g = ctx.createLinearGradient(0, 0, 0, 260);
      g.addColorStop(0, 'rgba(124,179,66,.35)'); g.addColorStop(1, 'rgba(124,179,66,0)');
      return { type: 'line', data: { labels: d.labels, datasets: [
        { label: 'Demandes', data: d.total, borderColor: C.leaf, backgroundColor: g, fill: true, tension: .35, borderWidth: 3, pointRadius: d.labels.length > 40 ? 0 : 4, pointBackgroundColor: '#fff', pointBorderColor: C.leaf, pointBorderWidth: 2, pointHoverRadius: 6 },
        { label: 'Confirmées', data: d.confirmees, borderColor: C.forest, backgroundColor: C.forest, tension: .35, borderWidth: 2.5, borderDash: [6, 5], pointRadius: 0, pointHoverRadius: 5 }
      ] }, options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, scales: { y: intAxis, x: Object.assign({ ticks: { maxTicksLimit: 12, maxRotation: 0 } }, noGrid) }, plugins: { legend: { position: 'bottom' } } } };
    },
    doughnut: function (ctx, d) {
      var total = d.values.reduce(function (a, b) { return a + b; }, 0);
      return { type: 'doughnut', data: { labels: d.labels, datasets: [{ data: d.values, backgroundColor: [C.gold, C.green, C.red, '#b9c2bb'], borderColor: '#fff', borderWidth: 3, hoverOffset: 8 }] },
        options: { responsive: true, maintainAspectRatio: false, cutout: '66%', plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: function (c) { var p = total ? Math.round(c.parsed / total * 100) : 0; return ' ' + c.label + ' : ' + c.parsed + ' (' + p + ' %)'; } } } } },
        plugins: [{ id: 'center', afterDraw: function (ch) { var a = ch.chartArea, x = ctx.canvas.getContext('2d'); x.save(); x.textAlign = 'center'; x.fillStyle = '#082416'; x.font = '700 30px "DM Sans"'; x.fillText(total, (a.left + a.right) / 2, (a.top + a.bottom) / 2 + 6); x.font = '500 12px "DM Sans"'; x.fillStyle = '#6c7b70'; x.fillText('demandes', (a.left + a.right) / 2, (a.top + a.bottom) / 2 + 24); x.restore(); } }] };
    },
    bar: function (ctx, d) {
      return { type: 'bar', data: { labels: lbl(d.labels, 18), datasets: [{ label: 'Demandes', data: d.values, backgroundColor: d.values.map(function (v, i) { return i === 0 ? C.forest : C.leaf; }), borderRadius: 9, maxBarThickness: 46 }] },
        options: { responsive: true, maintainAspectRatio: false, scales: { y: intAxis, x: Object.assign({ ticks: { maxRotation: 0, autoSkip: false } }, noGrid) }, plugins: { legend: { display: false }, tooltip: tipWith(d.labels) } } };
    },
    hbar: function (ctx, d) {
      return { type: 'bar', data: { labels: d.labels, datasets: [{ label: 'Inscriptions', data: d.values, backgroundColor: C.water, borderRadius: 8, maxBarThickness: 22 }] },
        options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, scales: { x: intAxis, y: noGrid }, plugins: { legend: { display: false } } } };
    },
    stack: function (ctx, d) {
      return { type: 'bar', data: { labels: lbl(d.labels, 30), datasets: [
        { label: 'Confirmées', data: d.confirmees, backgroundColor: C.green, borderRadius: 4 },
        { label: 'En attente', data: d.attente, backgroundColor: C.gold, borderRadius: 4 },
        { label: 'Places libres', data: d.libres, backgroundColor: C.mint, borderRadius: 4 } ] },
        options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, scales: { x: Object.assign({ stacked: true }, intAxis), y: Object.assign({ stacked: true, ticks: { autoSkip: false } }, noGrid) },
          plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { title: function (items) { return items.length ? d.labels[items[0].dataIndex] : ''; }, footer: function (items) { return 'Capacité : ' + d.capacites[items[0].dataIndex]; } } } } } };
    },
    polar: function (ctx, d) {
      return { type: 'polarArea', data: { labels: d.labels, datasets: [{ data: d.values, backgroundColor: palette.map(function (c) { return c + 'cc'; }), borderColor: '#fff', borderWidth: 2 }] },
        options: { responsive: true, maintainAspectRatio: false, scales: { r: { beginAtZero: true, ticks: { precision: 0, backdropColor: 'transparent' }, grid: { color: C.grid } } }, plugins: { legend: { position: 'bottom', labels: { boxWidth: 8, font: { size: 11.5 } } } } } };
    }
  };

  document.querySelectorAll('canvas[data-chart]').forEach(function (cv) {
    var fn = build[cv.getAttribute('data-chart')], data;
    try { data = JSON.parse(cv.getAttribute('data-json')); } catch (e) { return; }
    if (!fn || !data || cv.closest('.fm-cc').classList.contains('is-empty')) { return; }
    var ctx = cv.getContext('2d'), cfg = fn(ctx, data);
    new Chart(ctx, cfg);
  });
})();
