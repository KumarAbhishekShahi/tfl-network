<?php need('vis-network.min.js'); ?>
<div class="page-head"><div><h1>Network map</h1><p class="sub">You at the centre, your people around you, the pillars they power — and who introduced whom.</p></div>
  <div class="actions">
    <select id="g-pillar" style="width:auto"><option value="">All pillars</option><?php foreach (pillars() as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?></select>
    <input id="g-find" type="search" placeholder="Find a person…" style="width:200px">
    <button class="btn" id="g-fit"><?= icon('maximize') ?>Fit</button>
    <button class="btn" id="g-physics"><?= icon('pause') ?>Freeze</button>
  </div></div>
<div class="graph-wrap reveal">
  <div id="graph"></div>
  <div class="graph-legend">
    <div><i style="background:#8EAAF0"></i>Your direct relationship</div>
    <div><i style="background:#EC8F10"></i>Introduced by</div>
    <div><i style="background:repeating-linear-gradient(90deg,#94A3B8 0 4px,transparent 4px 7px)"></i>Can help pillar</div>
    <div class="tiny muted">Node size = closeness · ring = warmth · click to open</div>
  </div>
  <div class="graph-panel" id="g-panel"></div>
</div>
<?php start_script(); ?><script>
(function () {
  const el = document.getElementById('graph'); const panel = document.getElementById('g-panel');
  const dark = document.documentElement.dataset.theme === 'dark';
  let net, nodes, edges, physics = true;
  const warmCol = (w) => w >= 70 ? '#E11D48' : w >= 45 ? '#EC8F10' : w >= 25 ? '#0284C7' : '#94A3B8';
  async function load() {
    const pid = document.getElementById('g-pillar').value;
    const r = await fetch('/api/network' + (pid ? '?pillar=' + pid : ''), { headers: { 'X-Requested-With': 'fetch' } });
    const d = await r.json();
    nodes = new vis.DataSet(d.nodes.map((n) => {
      if (n.group === 'me') return { ...n, shape: 'image', image: '/assets/img/logo.svg', size: 34, font: { size: 16, bold: true, color: dark ? '#fff' : '#0B1640' } };
      if (n.group === 'pillar') return { ...n, shape: 'box', color: { background: n.color, border: n.color, highlight: { background: n.color, border: '#0B1640' } }, font: { color: '#fff', size: 15, face: 'Jakarta', bold: true }, margin: 12, shapeProperties: { borderRadius: 12 }, mass: 3 };
      return { ...n, shape: 'circularImage', borderWidth: 4, color: { border: warmCol(n.warmth), highlight: { border: '#0B1640' } }, font: { size: 12, color: dark ? '#C3CCE0' : '#334155', face: 'Jakarta' } };
    }));
    edges = new vis.DataSet(d.edges.map((e, i) => ({ id: i, ...e,
      color: { color: e.kind === 'referral' ? '#EC8F10' : e.kind === 'helps' ? (dark ? '#334155' : '#CBD5E1') : '#8EAAF0', opacity: .9 },
      dashes: e.kind === 'helps', width: e.kind === 'referral' ? 2.5 : (e.width || 1), arrows: e.kind === 'referral' ? { to: { enabled: true, scaleFactor: .6 } } : undefined,
      smooth: { type: 'continuous' } })));
    if (net) net.destroy();
    net = new vis.Network(el, { nodes, edges }, {
      physics: { solver: 'forceAtlas2Based', forceAtlas2Based: { gravitationalConstant: -60, springLength: 110, avoidOverlap: .6 }, stabilization: { iterations: 250 } },
      interaction: { hover: true, tooltipDelay: 120, navigationButtons: false, keyboard: true }, nodes: { chosen: true },
    });
    net.once('stabilizationIterationsDone', () => net.fit({ animation: { duration: 600 } }));
    net.on('click', (p) => {
      if (!p.nodes.length) { panel.classList.remove('show'); return; }
      const n = nodes.get(p.nodes[0]);
      const conn = net.getConnectedNodes(n.id).map((id) => nodes.get(id)).filter(Boolean);
      panel.innerHTML = `<div class="row"><b style="font-size:1.05rem">${escapeHtml(n.label)}</b><span class="spacer"></span><button class="btn btn-xs btn-ghost" onclick="this.closest('.graph-panel').classList.remove('show')">✕</button></div>
        ${n.title ? `<p class="small muted" style="white-space:pre-line;margin:6px 0">${escapeHtml(n.title)}</p>` : ''}
        <div class="small" style="font-weight:700;margin-top:8px">Connected (${conn.length})</div><div class="chips mt-s">${conn.slice(0, 14).map((c) => `<span class="chip chip-tag">${escapeHtml(c.label)}</span>`).join('')}</div>
        <a class="btn btn-sm btn-primary btn-block mt" href="${n.url}">Open</a>`;
      panel.classList.add('show');
    });
    net.on('doubleClick', (p) => { if (p.nodes.length) location.href = nodes.get(p.nodes[0]).url; });
  }
  function escapeHtml(s) { return String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])); }
  document.getElementById('g-pillar').addEventListener('change', load);
  document.getElementById('g-fit').addEventListener('click', () => net && net.fit({ animation: true }));
  document.getElementById('g-physics').addEventListener('click', (e) => { physics = !physics; net.setOptions({ physics: { enabled: physics } }); e.currentTarget.innerHTML = physics ? 'Freeze' : 'Animate'; });
  document.getElementById('g-find').addEventListener('input', (e) => {
    const q = e.target.value.toLowerCase(); if (!q || !nodes) return;
    const hit = nodes.get({ filter: (n) => n.label.toLowerCase().includes(q) })[0];
    if (hit) { net.selectNodes([hit.id]); net.focus(hit.id, { scale: 1.3, animation: { duration: 500 } }); }
  });
  load();
})();
</script><?php end_script(); ?>
