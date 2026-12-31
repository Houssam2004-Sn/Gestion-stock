/* Gestock | Graphiques SVG locaux, sans dependance externe. */
(() => {
  'use strict';

  const format = value => Number(value).toLocaleString('fr-FR');
  const finite = value => Number.isFinite(Number(value)) ? Number(value) : 0;
  const positive = value => Math.max(0, finite(value));
  const colors = { blue: '#7f9bc7', mint: '#75a881', peach: '#d7a06c', purple: '#ad8fc2' };
  let nextId = 0;

  function readArray(element, key) {
    try {
      const data = JSON.parse(element.dataset[key] || '[]');
      return Array.isArray(data) ? data : [];
    } catch {
      return [];
    }
  }

  function monthLabel(month, long = false) {
    const date = new Date(`${month}-15T12:00:00`);
    return date.toLocaleDateString('fr-FR', long ? { month: 'long', year: 'numeric' } : { month: 'short' });
  }

  function curve(points) {
    return points.reduce((path, point, index) => {
      const [x, y] = point;
      if (index === 0) return `M${x},${y}`;
      const [px, py] = points[index - 1];
      const handle = (x - px) * 0.45;
      return `${path} C${px + handle},${py} ${x - handle},${y} ${x},${y}`;
    }, '');
  }

  function spark(series, color = '#75a881') {
    const values = (Array.isArray(series) ? series : []).map(finite);
    if (values.length === 0) return '';
    const min = Math.min(...values), range = Math.max(...values) - min || 1;
    const ink = /^#[0-9a-f]{6}$/i.test(color) ? color : '#75a881';
    const points = values.map((value, i) => [i * 76 / Math.max(1, values.length - 1), 25 - (value - min) * 20 / range]);
    const path = curve(points), id = `gestock-spark-${++nextId}`;
    return `<svg class="spark" viewBox="-1 0 79 32" aria-hidden="true">
      <defs><linearGradient id="${id}" x1="0" y1="0" x2="0" y2="1">
        <stop stop-color="${ink}" stop-opacity=".18"/><stop offset="1" stop-color="${ink}" stop-opacity="0"/>
      </linearGradient></defs>
      <path d="${path} L${points[points.length - 1][0]},31 L0,31 Z" fill="url(#${id})"/>
      <path d="${path}" stroke="${ink}" stroke-width="1.9" fill="none" stroke-linecap="round"/>
    </svg>`;
  }

  function line(element, period = 6) {
    const count = [3, 6, 12].includes(Number(period)) ? Number(period) : 6;
    const rows = readArray(element, 'movements')
      .filter(row => row && /^\d{4}-(0[1-9]|1[0-2])$/.test(row.month))
      .map(row => ({ month: row.month, in: positive(row.in), out: positive(row.out) }))
      .slice(-count);
    if (!rows.length) {
      element.textContent = 'Aucun mouvement sur cette période.';
      return;
    }
    const peak = Math.max(4, ...rows.flatMap(row => [row.in, row.out]));
    const step = peak <= 8 ? Math.ceil(peak / 4) : Math.ceil(peak / 20) * 5;
    const x = i => rows.length === 1 ? 300 : i * 600 / (rows.length - 1);
    const points = key => rows.map((row, i) => [x(i), 150 - row[key] * 150 / (4 * step)]);
    const entries = points('in'), exits = points('out');
    const uid = `gestock-area-${++nextId}`;
    const dots = (series, ink) => series.map(([cx, cy]) =>
      `<circle cx="${cx}" cy="${cy}" r="3" fill="white" stroke="${ink}" stroke-width="1.7" vector-effect="non-scaling-stroke"/>`
    ).join('');
    const grid = [0, 1, 2, 3, 4].map(i =>
      `<path d="M0 ${i * 37.5}H600" stroke="#dce5dc" stroke-width=".8" stroke-dasharray="3 4" vector-effect="non-scaling-stroke"/>`
    ).join('');
    const hits = rows.map((row, i) => {
      const center = x(i) / 6;
      const half = rows.length > 1 ? 50 / (rows.length - 1) : 50;
      const left = Math.max(0, center - half), right = Math.min(100, center + half);
      const label = `${monthLabel(row.month, true)} : ${format(row.in)} entrées, ${format(row.out)} sorties`;
      return `<button type="button" class="graph-hit" style="left:${left}%;width:${right - left}%" data-tip="${label}" data-x="${center}" aria-label="${label}"></button>`;
    }).join('');
    element.innerHTML = `<div class="legend"><span><i class="legend-line"></i>Entrées</span><span><i class="legend-line out"></i>Sorties</span></div>
      <div class="graph"><div class="y-labels">${[4, 3, 2, 1, 0].map(n => `<span>${format(n * step)}</span>`).join('')}</div>
      <div class="graph-inner"><svg class="graph-svg" viewBox="0 0 600 150" preserveAspectRatio="none" role="img" aria-label="Évolution des entrées et des sorties">
        <defs><linearGradient id="${uid}" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#74b496" stop-opacity=".27"/><stop offset="1" stop-color="#74b496" stop-opacity=".02"/></linearGradient></defs>
        ${grid}<path d="${curve(entries)} L${x(rows.length - 1)},150 L${x(0)},150 Z" fill="url(#${uid})"/>
        <path class="chart-path" pathLength="1" d="${curve(entries)}" stroke="#288b70" fill="none" stroke-width="2.5" vector-effect="non-scaling-stroke"/>
        <path class="chart-path" pathLength="1" d="${curve(exits)}" stroke="#df9a65" fill="none" stroke-width="2.2" vector-effect="non-scaling-stroke"/>
        ${dots(entries, '#288b70')}${dots(exits, '#df9a65')}
      </svg>${hits}</div></div>
      <div class="x-labels">${rows.map((row, i) => `<span>${rows.length > 8 && i % 2 ? '' : monthLabel(row.month)}</span>`).join('')}</div>`;
  }

  function donut(element) {
    const values = readArray(element, 'acquisition');
    const groups = ['Bon', 'Marché', 'Autre'].map((name, i) => ({ name, count: positive(values[i]), color: ['#27846b','#b8d8bf','#c9b697'][i] }));
    const total = groups.reduce((n, g) => n + g.count, 0);
    const gap = groups.filter(g => g.count > 0).length > 1 ? 0.8 : 0;
    const arc = (start, length, color) => length > 0
      ? `<circle class="donut-segment" cx="60" cy="60" r="46" pathLength="100" fill="none" stroke="${color}" stroke-width="17" stroke-dasharray="${Math.max(.1, length - gap)} 100" stroke-dashoffset="${-start}"/>` : '';
    const legend = g => `<a class="mode-row" href="articles.php?groupe=${encodeURIComponent(g.name)}"><i class="mode-dot" style="background:${g.color}"></i>${g.name}<strong>${format(g.count)} · ${total ? Math.round(g.count * 100 / total) : 0} %</strong></a>`;
    let offset = 0;
    const segments = groups.map(g => { const share = total ? g.count * 100 / total : 0; const part = arc(offset, share, g.color); offset += share; return part; }).join('');
    element.innerHTML = `<div class="donut-wrap"><svg class="donut-svg" viewBox="0 0 120 120" role="img" aria-label="${groups.map(g => g.name + ' : ' + format(g.count)).join(', ')}">
      <circle cx="60" cy="60" r="46" fill="none" stroke="#edf2ec" stroke-width="17"/>
      ${segments}
      </svg><div class="donut-center"><strong>${format(total)}</strong><small>articles au total</small></div></div>
      <div class="mode-legend">${groups.map(legend).join('')}</div>`;
  }

  function mount(root = document) {
    root.querySelectorAll('[data-movements]').forEach(element => {
      const select = element.closest('section')?.querySelector('[data-period]');
      line(element, select?.value || 6);
    });
    root.querySelectorAll('[data-acquisition]').forEach(donut);
    root.querySelectorAll('[data-series]').forEach(element => {
      element.innerHTML = spark(readArray(element, 'series'), colors[element.dataset.tone]);
    });
  }

  function hideTips() {
    document.querySelectorAll('.graph-tooltip').forEach(tip => tip.remove());
  }
  function showTip(event) {
    const hit = event.target.closest?.('.graph-hit');
    if (!hit) return;
    hideTips();
    const tip = document.createElement('span');
    tip.className = 'graph-tooltip';
    tip.textContent = hit.dataset.tip;
    tip.style.left = `${Math.max(25, Math.min(75, finite(hit.dataset.x)))}%`;
    tip.style.top = '12%';
    hit.parentElement.append(tip);
  }
  document.addEventListener('change', event => {
    if (!event.target.matches('[data-period]')) return;
    const chart = event.target.closest('section')?.querySelector('[data-movements]');
    if (chart) line(chart, event.target.value);
  });
  document.addEventListener('pointerover', showTip);
  document.addEventListener('focusin', showTip);
  document.addEventListener('pointerout', event => { if (event.target.closest?.('.graph-hit')) hideTips(); });
  document.addEventListener('focusout', hideTips);
  document.addEventListener('keydown', event => { if (event.key === 'Escape') hideTips(); });
  window.GestockCharts = Object.freeze({ mount, spark });
})();