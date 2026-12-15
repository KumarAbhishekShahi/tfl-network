<?php need('mermaid.min.js'); ?>
<div class="page-head"><div><h1>The Final Leap pillars</h1><p class="sub">Each hub has goals, asks and the people who can move it forward. Hubs can contain sub-hubs (for example Consulting → Strategy Consulting, AI Adoption).</p></div>
  <div class="actions"><button class="btn btn-primary" data-modal="m-hub"><?= icon('plus') ?>Add hub</button></div></div>
<div class="grid g-3">
  <?php foreach ($cards as $p): ?>
    <div class="card hover pillar-card reveal" style="--pc:<?= e($p['color']) ?>">
      <div class="pl-art"><img src="/assets/img/illustrations/pillar-<?= e(pillar_art($p['slug'])) ?>.svg" alt="" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover"><span class="pl-icon"><?= icon($p['icon']) ?></span></div>
      <div class="pl-body">
        <div><h3 style="margin:0"><a href="/pillars/<?= e($p['slug']) ?>"><?= e($p['name']) ?></a></h3><?php if (pillar_url($p)): ?><a class="sd" href="<?= e(pillar_url($p)) ?>" target="_blank" rel="noopener"><?= icon('globe') ?><?= e($p['subdomain']) ?></a><?php endif; ?></div>
        <?php if ($p['kids']): ?><div class="chips"><?php foreach ($p['kids'] as $k): ?><a class="chip chip-pillar" style="--pc:<?= e($k['color']) ?>" href="/pillars/<?= e($k['slug']) ?>"><?= icon($k['icon']) ?><?= e($k['name']) ?></a><?php endforeach; ?></div><?php endif; ?>
        <p class="small muted" style="margin:0"><?= e($p['tagline']) ?></p>
        <div class="mini-stats"><div><b><?= $p['helpers'] ?></b><span>Helpers</span></div><div><b><?= $p['open'] ?></b><span>Open deals</span></div><div><b><?= $p['asks'] ?></b><span>Asks</span></div></div>
        <div class="health"><span>Health</span><div class="bar"><i style="width:<?= $p['health'] ?>%"></i></div><span><?= $p['health'] ?></span></div>
        <div class="btn-group"><a class="btn btn-sm btn-primary" href="/pillars/<?= e($p['slug']) ?>">Open hub</a><a class="btn btn-sm" href="/match?pillar=<?= (int)$p['id'] ?>"><?= icon('sparkles') ?>Who can help</a></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<div class="card diagram-card mt reveal"><div class="card-head"><span class="ico-bubble amber"><?= icon('network') ?></span><h2>How your network powers The Final Leap</h2></div>
<pre class="mermaid">flowchart LR
  N((Your network)):::me
  <?php foreach ($cards as $i => $p): ?>N --> P<?= $i ?>["<?= e(str_replace('"', '', $p['name'])) ?><br/><small><?= $p['helpers'] ?> helpers</small>"]:::p<?= $i ?>

  <?php endforeach; ?>
<?php if (count($cards) >= 5): ?>
  P0 & P1 --> R1([Learners & clients])
  P2 & P3 --> R2([Engineering orgs])
  P4 --> R3([CXOs & boards])
<?php endif; ?>
  classDef me fill:#EC8F10,stroke:#C9760A,color:#fff,font-weight:bold
  <?php foreach ($cards as $i => $p): ?>classDef p<?= $i ?> fill:<?= e($p['color']) ?>,stroke:<?= e($p['color']) ?>,color:#fff
  <?php endforeach; ?>
</pre>
<p class="small muted center">Helpers flow into each pillar; pillars reach different audiences. Grow the thin arrows first.</p></div>
<?php if ($archived): ?><div class="card mt reveal"><div class="card-head"><h2>Archived hubs</h2></div><div class="chips"><?php foreach ($archived as $a): ?><a class="chip chip-tag" href="/pillars/<?= e($a['slug']) ?>"><?= e($a['name']) ?></a><?php endforeach; ?></div></div><?php endif; ?>
<dialog class="modal" id="m-hub" style="width:min(560px,calc(100vw - 24px))"><form method="post" action="/pillars"><?= csrf_field() ?>
  <div class="modal-head"><h2>Add hub</h2><button type="button" class="x" data-close><?= icon('x') ?></button></div>
  <div class="modal-body"><?php $hub = null; $parents = array_values(array_filter(pillars(), fn($x) => !$x['depth'])); require __DIR__ . '/_form.php'; ?></div>
  <div class="modal-foot"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary">Add hub</button></div></form></dialog>
