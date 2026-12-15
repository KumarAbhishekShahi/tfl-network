/* TFL network graph renderer (CR-0003). Positions are computed on the server; vis-network only draws (physics off). */
(function () {
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const warmCol = (w) => (w >= 70 ? '#E11D48' : w >= 45 ? '#EC8F10' : w >= 25 ? '#0284C7' : '#94A3B8');
  const get = (u) => fetch(u, { headers: { 'X-Requested-With': 'fetch' } }).then((r) => { if (!r.ok) throw new Error(r.status); return r.json(); });

  function mount(el, opt) {
    opt = Object.assign({ pillar: '', limit: 150, all: false, mini: false, panel: null, onStats: null }, opt || {});
    const dark = document.documentElement.dataset.theme === 'dark';
    const nodes = new vis.DataSet(); const edges = new vis.DataSet(); let net = null; let many = false;

    const nodeOf = (n) => {
      if (n.g === 'me') return { id: n.id, label: 'You', x: n.x, y: n.y, shape: 'circularImage', image: '/assets/img/logo.svg', size: opt.mini ? 18 : 30, font: { size: 15, bold: true, color: dark ? '#fff' : '#0B1640' }, fixed: true, _n: n };
      if (n.g === 'hub') return { id: n.id, label: n.label, x: n.x, y: n.y, shape: 'box', margin: 10, color: { background: n.color, border: n.color }, font: { color: '#fff', size: n.depth ? 13 : 15, face: 'Jakarta', bold: true }, shapeProperties: { borderRadius: 10 }, _n: n };
      const base = { id: n.id, x: n.x, y: n.y, size: opt.mini ? Math.max(6, n.size - 3) : n.size, borderWidth: 3, color: { border: warmCol(n.warmth), background: '#fff', highlight: { border: '#0B1640', background: '#fff' } },
        title: n.label, font: { size: many ? 0 : 11, color: dark ? '#C3CCE0' : '#334155', face: 'Jakarta' }, label: n.label, _n: n };
      return n.img ? Object.assign(base, { shape: 'circularImage', image: n.img }) : Object.assign(base, { shape: 'dot', color: { border: warmCol(n.warmth), background: dark ? '#1E2B55' : '#DCE6FD', highlight: { border: '#0B1640', background: '#DCE6FD' } } });
    };
    const edgeOf = (e) => ({ id: e.f + '>' + e.t + ':' + e.k, from: e.f, to: e.t,
      color: { color: e.k === 'referral' ? '#EC8F10' : e.k === 'helps' ? (dark ? '#334155' : '#CBD5E1') : e.k === 'sub' ? '#0F766E' : '#8EAAF0', opacity: .85 },
      dashes: e.k === 'helps', width: e.k === 'referral' ? 2.5 : e.k === 'sub' ? 2 : Math.min(3, e.w || 1), smooth: false,
      arrows: e.k === 'referral' ? { to: { enabled: true, scaleFactor: .6 } } : undefined });
    const add = (d) => { nodes.update(d.nodes.map(nodeOf)); edges.update(d.edges.map(edgeOf)); };

    async function load() {
      const q = new URLSearchParams(); if (opt.pillar) q.set('pillar', opt.pillar); if (opt.all) q.set('all', '1'); else q.set('limit', opt.limit);
      const d = await get('/api/network?' + q);
      many = d.nodes.length > 400;
      nodes.clear(); edges.clear(); add(d);
      if (opt.onStats) opt.onStats(d);
      if (!net) {
        net = new vis.Network(el, { nodes, edges }, {
          physics: false, layout: { improvedLayout: false },
          interaction: { hover: !opt.mini, tooltipDelay: 150, dragNodes: false, zoomView: !opt.mini, dragView: !opt.mini, hideEdgesOnZoom: false, hideEdgesOnDrag: true },
          nodes: { chosen: true }, edges: { selectionWidth: 1.5 },
        });
        net.on('zoom', () => { if (!many) return; const s = net.getScale() > 0.9 ? 11 : 0; if (s !== net._lbl) { net._lbl = s; nodes.update(nodes.get().filter((n) => n._n.g === 'person').map((n) => ({ id: n.id, font: Object.assign({}, n.font, { size: s }) }))); } });
        net.on('click', (p) => { if (!p.nodes.length) { hidePanel(); return; } if (!opt.mini) select(p.nodes[0]); });
        net.on('doubleClick', (p) => { if (p.nodes.length) { const n = nodes.get(p.nodes[0]); if (n && n._n.url) location.href = n._n.url; } });
      }
      net.fit({ animation: false });
    }

    function hidePanel() { if (opt.panel) opt.panel.classList.remove('show'); }
    async function select(id) {
      if (!opt.panel) return;
      let d; try { d = await get('/api/network/node/' + encodeURIComponent(id)); } catch (e) { return; }
      const n = d.node; const det = d.detail || {};
      const sub = [det.role, det.org, det.city].filter(Boolean).join(' · ');
      opt.panel.innerHTML = `<div class="row"><b style="font-size:1.05rem">${esc(n.label)}</b><span class="spacer"></span><button class="btn btn-xs btn-ghost" data-x>✕</button></div>
        ${sub ? `<p class="small muted" style="margin:6px 0">${esc(sub)}</p>` : ''}${det.help ? `<p class="small" style="margin:6px 0">${esc(det.help)}</p>` : ''}
        ${n.warmth != null ? `<p class="small muted" style="margin:6px 0">Warmth ${n.warmth}/100</p>` : ''}
        <div class="small" style="font-weight:700;margin-top:8px">Connected (${d.nodes.length})</div>
        <div class="chips mt-s">${d.nodes.slice(0, 14).map((c) => `<span class="chip chip-tag">${esc(c.label)}</span>`).join('')}</div>
        <div class="btn-group mt"><button class="btn btn-sm" data-expand>Show connections</button>${n.url ? `<a class="btn btn-sm btn-primary" href="${esc(n.url)}">Open</a>` : ''}</div>`;
      opt.panel.querySelector('[data-x]').onclick = hidePanel;
      opt.panel.querySelector('[data-expand]').onclick = () => { add(d); net.fit({ nodes: [id, ...d.nodes.map((x) => x.id)], animation: { duration: 400 } }); };
      opt.panel.classList.add('show');
    }
    async function find(q) {
      if (!q) return;
      const d = await get('/api/network/find?q=' + encodeURIComponent(q)); const hit = d.results[0]; if (!hit) return false;
      if (!nodes.get(hit.id)) { const nb = await get('/api/network/node/' + hit.id); add({ nodes: [hit, ...nb.nodes], edges: nb.edges }); }
      net.selectNodes([hit.id]); net.focus(hit.id, { scale: 1.2, animation: { duration: 500 } }); select(hit.id); return true;
    }
    load();
    return { reload: (o) => { Object.assign(opt, o || {}); return load(); }, fit: () => net && net.fit({ animation: true }), find };
  }
  window.TFLGraph = { mount };
})();
