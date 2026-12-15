<?php use App\Services\Warmth; need('vis-network.min.js'); ?>
<section class="hero pillar-hero reveal mb" style="--pc:<?= e($p['color']) ?>">
  <img class="hero-art pillar-art" src="/assets/img/illustrations/pillar-<?= e(pillar_art($p['slug'])) ?>.svg" alt="">
  <span class="chip" style="background:rgba(255,255,255,.16);color:#fff"><?= icon($p['icon']) ?><?= $parent ? '<a href="/pillars/' . e($parent['slug']) . '" style="color:#fff">' . e($parent['name']) . '</a> › Sub-hub' : 'Hub' ?></span>
  <h1 style="margin-top:10px"><?= e($p['name']) ?></h1>
  <p><?= e($p['tagline']) ?><?= $p['goal'] ? '<br><b style="color:#fff">Looking for:</b> ' . e($p['goal']) : '' ?></p>
  <div class="btn-group"><?php if (pillar_url($p)): ?><a class="btn btn-glass" href="<?= e(pillar_url($p)) ?>" target="_blank" rel="noopener"><?= icon('external-link') ?><?= e($p['subdomain']) ?></a><?php endif; ?>
    <button class="btn btn-amber" data-modal="m-ask" data-set-pillar-id="<?= (int)$p['id'] ?>"><?= icon('megaphone') ?>New ask</button>
    <button class="btn btn-glass" data-modal="m-opp" data-set-pillar-id="<?= (int)$p['id'] ?>"><?= icon('target') ?>Opportunity</button>
    <button class="btn btn-glass" data-modal="m-pillar"><?= icon('settings-2') ?>Edit</button></div>
  <div class="hero-stats"><div><b><?= $stats['helpers'] ?></b><span>Helpers</span></div><div><b><?= $stats['open'] ?></b><span>Open deals</span></div><div><b><?= money($stats['value']) ?></b><span>Pipeline</span></div><div><b><?= $stats['won'] ?></b><span>Won</span></div><div><b><?= $stats['health'] ?>/100</b><span>Health</span></div></div>
</section>

<?php if ($kids): ?><div class="card reveal mb"><div class="card-head"><span class="ico-bubble"><?= icon('layers') ?></span><h2>Sub-hubs</h2></div><div class="chips"><?php foreach ($kids as $k): ?><a class="chip chip-pillar" style="--pc:<?= e($k['color']) ?>" href="/pillars/<?= e($k['slug']) ?>"><?= icon($k['icon']) ?><?= e($k['name']) ?></a><?php endforeach; ?></div></div><?php endif; ?>
<?php if ($helpers): ?><div class="card reveal mb"><div class="card-head"><span class="ico-bubble amber"><?= icon('share-2') ?></span><h2>Who powers <?= e($p['name']) ?></h2><span class="spacer"></span><a class="link-more" href="/network">Full map</a></div><div class="mini-graph" id="hub-graph"></div></div>
<?php start_script(); ?><script>TFLGraph.mount(document.getElementById('hub-graph'), { pillar: <?= (int)$p['id'] ?>, limit: 60, mini: true });</script><?php end_script(); ?><?php endif; ?>

<div class="grid g-main">
  <div class="stack">
    <div class="card reveal"><div class="card-head"><span class="ico-bubble amber"><?= icon('megaphone') ?></span><h2>Asks &amp; best matches</h2><span class="spacer"></span><a class="link-more" href="/asks">All asks</a></div>
      <?php if (!$asks): ?><p class="muted">What does <?= e($p['name']) ?> need right now? Faculty, pilots, sponsors, intros… <button class="btn btn-xs" data-modal="m-ask" data-set-pillar-id="<?= (int)$p['id'] ?>">Add an ask</button></p><?php endif; ?>
      <?php foreach ($asks as $a): [$dl, $dc] = due_label($a['needed_by']); ?>
        <div class="tl-card mb" style="background:var(--surface-2);border:1px solid var(--border);border-radius:14px;padding:14px">
          <div class="row"><a href="/asks/<?= (int)$a['id'] ?>" style="color:var(--text)"><b><?= e($a['title']) ?></b></a><span class="spacer"></span><?php if ($a['status'] !== 'open'): ?><span class="badge badge-ok"><?= e($a['status']) ?></span><?php elseif ($a['needed_by']): ?><span class="badge badge-<?= $dc ?>"><?= e($dl) ?></span><?php endif; ?></div>
          <?php if ($a['matches']): ?><div class="row wrap mt-s" style="gap:10px"><?php foreach ($a['matches'] as $m): ?><a class="chip chip-tag" style="padding:3px 10px 3px 3px" href="/people/<?= (int)$m['id'] ?>"><?= avatar($m, 'xs') ?><?= e(full_name($m)) ?></a><?php endforeach; ?><a class="link-more small" href="/asks/<?= (int)$a['id'] ?>">See why →</a></div><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="card reveal"><div class="card-head"><span class="ico-bubble red"><?= icon('target') ?></span><h2>Opportunities</h2><span class="spacer"></span><a class="link-more" href="/opportunities?pillar=<?= (int)$p['id'] ?>">Board</a></div>
      <?php if (!$opps): ?><p class="muted">No opportunities for this pillar yet.</p><?php endif; ?>
      <?php foreach ($opps as $o): [$sl, $sc] = opp_stages()[$o['stage']]; ?>
        <a class="list-item" href="/opportunities/<?= (int)$o['id'] ?>" style="color:inherit;text-decoration:none"><?= $o['first_name'] ? avatar($o, 'sm') : '<span class="ico-bubble red" style="width:32px;height:32px">' . icon('target') . '</span>' ?><div class="grow"><div class="title small"><?= e($o['title']) ?></div><div class="sub"><?= money($o['value']) ?> · <?= (int)$o['probability'] ?>%</div></div><span class="stage-pill" style="--sc:<?= $sc ?>"><?= e($sl) ?></span></a>
      <?php endforeach; ?>
    </div>
    <?php if ($recent): ?><div class="card reveal"><div class="card-head"><span class="ico-bubble green"><?= icon('history') ?></span><h2>Recent conversations</h2></div>
      <?php foreach ($recent as $i): ?><a class="list-item" href="/people/<?= (int)$i['contact_id'] ?>#timeline" style="color:inherit;text-decoration:none"><?= avatar($i, 'sm') ?><div class="grow"><div class="title small"><?= e(full_name($i)) ?></div><div class="sub"><?= e(excerpt($i['summary'], 80)) ?></div></div><span class="tiny muted"><?= time_ago($i['occurred_at']) ?></span></a><?php endforeach; ?></div><?php endif; ?>
  </div>
  <div class="stack">
    <div class="card reveal"><div class="card-head"><span class="ico-bubble" style="background:color-mix(in srgb,<?= e($p['color']) ?> 12%,var(--surface));color:<?= e($p['color']) ?>"><?= icon('users') ?></span><h2>Who can help</h2><span class="spacer"></span><a class="link-more" href="/match?pillar=<?= (int)$p['id'] ?>">Match</a></div>
      <?php if (!$helpers): ?><p class="muted small">Tag people with this pillar on their profile to build your bench.</p><?php endif; ?>
      <?php foreach ($helpers as $h): ?><div class="list-item"><a class="person-line grow" href="/people/<?= (int)$h['id'] ?>"><?= avatar($h, 'sm') ?><div class="meta"><b><?= e(full_name($h)) ?></b><span><?= e(excerpt($h['how_they_help'] ?: $h['role'], 50)) ?></span></div></a><?= Warmth::badge($h) ?></div><?php endforeach; ?>
    </div>
    <?php if ($projects): ?><div class="card reveal"><h3><?= icon('folder-kanban') ?> Projects</h3><?php foreach ($projects as $pr): ?><a class="list-item" href="/projects/<?= (int)$pr['id'] ?>"><b class="grow"><?= e($pr['title']) ?></b><span class="badge badge-info"><?= e(str_replace('_', ' ', $pr['status'])) ?></span></a><?php endforeach; ?></div><?php endif; ?>
    <div class="card reveal"><h3><?= icon('heart-pulse') ?> Health breakdown</h3>
      <?php foreach ([['Helpers (goal 5)', min(100, $stats['helpers'] * 20)], ['Open deals (goal 3)', min(100, (int)round($stats['open'] * 33.4))], ['Conversations 30d (goal 4)', min(100, $stats['touch'] * 25)], ['Wins', $stats['won'] ? 100 : 0]] as [$l, $v]): ?>
        <div class="health mt-s" style="--pc:<?= e($p['color']) ?>"><span style="width:170px;font-weight:600"><?= $l ?></span><div class="bar"><i style="width:<?= $v ?>%"></i></div></div>
      <?php endforeach; ?></div>
  </div>
</div>
<dialog class="modal" id="m-pillar" style="width:min(560px,calc(100vw - 24px))"><form method="post" action="/pillars/<?= e($p['slug']) ?>"><?= csrf_field() ?>
  <div class="modal-head"><h2>Edit hub</h2><button type="button" class="x" data-close><?= icon('x') ?></button></div>
  <div class="modal-body"><?php $hub = $p; require __DIR__ . '/_form.php'; ?></div>
  <div class="modal-foot"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary">Save</button></div></form>
  <div class="modal-body" style="border-top:1px solid var(--border);display:flex;gap:8px;flex-wrap:wrap">
    <form method="post" action="/pillars/<?= e($p['slug']) ?>/archive"><?= csrf_field() ?><button class="btn btn-sm"><?= $p['archived'] ? 'Restore hub' : 'Archive hub' ?></button></form>
    <form method="post" action="/pillars/<?= e($p['slug']) ?>/delete" onsubmit="return confirm('Delete this hub? If it has people, deals or history it will be archived instead.')"><?= csrf_field() ?><button class="btn btn-sm btn-danger">Delete</button></form>
  </div></dialog>
