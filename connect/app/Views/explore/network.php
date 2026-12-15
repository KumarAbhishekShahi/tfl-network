<?php need('vis-network.min.js'); ?>
<div class="page-head"><div><h1>Network map</h1><p class="sub">You at the centre, the hubs around you, and the people who power them — clustered around the hub they help most. <span id="g-count" class="muted"></span></p></div>
  <div class="actions">
    <select id="g-pillar" style="width:auto"><option value="">All hubs</option><?php foreach (pillars() as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['label']) ?></option><?php endforeach; ?></select>
    <input id="g-find" type="search" placeholder="Find a person…" style="width:200px">
    <label class="chip chip-tag" style="cursor:pointer"><input type="checkbox" id="g-all" style="width:auto;margin-right:6px">Show everyone</label>
    <button class="btn" id="g-fit"><?= icon('maximize') ?>Fit</button>
    <button class="btn" id="g-rebuild" title="Rebuild the cached graph"><?= icon('refresh-cw') ?>Refresh</button>
  </div></div>
<div class="graph-wrap reveal">
  <div id="graph"></div>
  <div class="graph-legend">
    <div><i style="background:#8EAAF0"></i>Your direct relationship</div>
    <div><i style="background:#EC8F10"></i>Introduced by</div>
    <div><i style="background:repeating-linear-gradient(90deg,#94A3B8 0 4px,transparent 4px 7px)"></i>Helps a hub</div>
    <div class="tiny muted">Size = closeness · ring = warmth · click for details · double-click to open</div>
  </div>
  <div class="graph-panel" id="g-panel"></div>
</div>
<?php start_script(); ?><script>
(function () {
  const stats = document.getElementById('g-count');
  const g = TFLGraph.mount(document.getElementById('graph'), { panel: document.getElementById('g-panel'),
    onStats: (d) => { stats.textContent = ' Showing ' + d.shown + ' of ' + d.total + ' people' + (d.shown < d.total ? ' (closest first — tick “Show everyone” or search for anyone)' : '') + '.'; } });
  document.getElementById('g-pillar').addEventListener('change', (e) => g.reload({ pillar: e.target.value }));
  document.getElementById('g-all').addEventListener('change', (e) => g.reload({ all: e.target.checked }));
  document.getElementById('g-fit').addEventListener('click', () => g.fit());
  document.getElementById('g-rebuild').addEventListener('click', async () => { await TFL.post('/api/network/rebuild', {}); g.reload(); TFL.toast('Network graph refreshed'); });
  let t; document.getElementById('g-find').addEventListener('input', (e) => { clearTimeout(t); const q = e.target.value.trim(); t = setTimeout(() => q.length > 1 && g.find(q), 250); });
})();
</script><?php end_script(); ?>
