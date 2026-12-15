<?php need('mermaid.min.js'); ?>
<div class="page-head"><div><h1>The Final Leap pillars</h1><p class="sub">Each pillar has goals, asks and the people who can move it forward.</p></div></div>
<div class="grid g-3">
  <?php foreach ($cards as $p): ?>
    <div class="card hover pillar-card reveal" style="--pc:<?= e($p['color']) ?>">
      <div class="pl-art"><img src="/assets/img/illustrations/pillar-<?= e($p['slug']) ?>.svg" alt="" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover"><span class="pl-icon"><?= icon($p['icon']) ?></span></div>
      <div class="pl-body">
        <div><h3 style="margin:0"><a href="/pillars/<?= e($p['slug']) ?>"><?= e($p['name']) ?></a></h3><a class="sd" href="https://<?= e($p['subdomain']) ?>" target="_blank" rel="noopener"><?= icon('globe') ?><?= e($p['subdomain']) ?></a></div>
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
<?php if (count($cards) >= 6): ?>
  P0 & P1 --> R1([Learners & clients])
  P2 & P3 --> R2([Engineering orgs])
  P4 & P5 --> R3([CXOs & boards])
<?php endif; ?>
  classDef me fill:#EC8F10,stroke:#C9760A,color:#fff,font-weight:bold
  <?php foreach ($cards as $i => $p): ?>classDef p<?= $i ?> fill:<?= e($p['color']) ?>,stroke:<?= e($p['color']) ?>,color:#fff
  <?php endforeach; ?>
</pre>
<p class="small muted center">Helpers flow into each pillar; pillars reach different audiences. Grow the thin arrows first.</p></div>
