<?php $p = pillar_by_id($a['pillar_id']); $shortIds = array_map('intval', array_column($short, 'id')); $max = max(1, $matches[0]['match_score'] ?? 1);
$stLbl = ['shortlisted' => ['Shortlisted', 'info'], 'asked' => ['Asked', 'warn'], 'yes' => ['Said yes', 'ok'], 'no' => ['Declined', 'muted']]; ?>
<section class="hero reveal mb" <?= $p ? 'style="background:linear-gradient(135deg,' . e($p['color']) . ',#0B1640)"' : '' ?>>
  <span class="chip" style="background:rgba(255,255,255,.14);color:#fff"><?= icon('megaphone') ?>Ask<?= $p ? ' · ' . e($p['name']) : '' ?> · <?= e($a['status']) ?></span>
  <h1 style="margin-top:10px"><?= e($a['title']) ?></h1><p><?= e($a['details']) ?></p>
  <div class="hero-stats"><div><b><?= count($matches) ?></b><span>Potential helpers</span></div><div><b><?= count($short) ?></b><span>Shortlisted</span></div><div><b><?= count(array_filter($short, fn($s) => $s['ac_status'] === 'yes')) ?></b><span>Said yes</span></div><div><b><?= fmt_date($a['needed_by']) ?></b><span>Needed by</span></div></div>
</section>
<div class="grid g-main">
  <div class="card"><div class="card-head"><span class="ico-bubble amber"><?= icon('sparkles') ?></span><h2>Who can help — ranked</h2><span class="spacer"></span><span class="small muted">fit × warmth × closeness</span></div>
    <?php if (!$matches): ?><?= empty_state('search', 'No matches yet', 'Add keywords to this ask, or fill in expertise and “how they can help” on profiles.') ?><?php endif; ?>
    <?php foreach ($matches as $i => $m): $pct = (int) round(100 * $m['match_score'] / $max); ?>
      <div class="list-item">
        <span class="rank r<?= $i + 1 ?>"><?= $i + 1 ?></span>
        <a class="person-line grow" href="/people/<?= (int)$m['id'] ?>"><?= avatar($m, 'md') ?><div class="meta"><b><?= e(full_name($m)) ?></b><span><?= e(trim(($m['role'] ?? '') . ($m['org_name'] ? ' @ ' . $m['org_name'] : ''))) ?></span>
          <span class="chips mt-s"><?php foreach (array_slice($m['matched_on'], 0, 5) as $t): ?><mark class="tiny"><?= e($t) ?></mark><?php endforeach; ?></span></div></a>
        <div class="score-ring" style="--v:<?= $pct ?>" title="Relative fit"><b><?= $pct ?></b></div>
        <?php if (in_array((int)$m['id'], $shortIds, true)): ?><span class="badge badge-ok">Shortlisted</span>
        <?php else: ?><form method="post" action="/asks/<?= (int)$a['id'] ?>/shortlist"><?= csrf_field() ?><input type="hidden" name="contact_id" value="<?= (int)$m['id'] ?>"><button class="btn btn-sm"><?= icon('plus') ?>Shortlist</button></form><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="stack">
    <div class="card"><div class="card-head"><span class="ico-bubble green"><?= icon('list-checks') ?></span><h2>Outreach tracker</h2></div>
      <?php if (!$short): ?><p class="muted small">Shortlist people, then track who you've asked and who said yes.</p><?php endif; ?>
      <?php foreach ($short as $s): ?>
        <div class="list-item"><a class="person-line grow" href="/people/<?= (int)$s['id'] ?>"><?= avatar($s, 'sm') ?><div class="meta"><b><?= e(full_name($s)) ?></b></div></a>
          <form method="post" action="/asks/<?= (int)$a['id'] ?>/shortlist" class="row"><?= csrf_field() ?><input type="hidden" name="contact_id" value="<?= (int)$s['id'] ?>">
            <select name="status" onchange="this.form.submit()" style="width:auto;padding:5px 8px"><?php foreach ($stLbl as $k => [$l]): ?><option value="<?= $k ?>" <?= selected($k, $s['ac_status']) ?>><?= $l ?></option><?php endforeach; ?></select></form>
          <button class="btn btn-xs" data-modal="m-log" data-set-contact-id="<?= (int)$s['id'] ?>" title="Log the ask"><?= icon('message-square-plus') ?></button>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="card"><h3><?= icon('pencil') ?> Edit ask</h3>
      <form method="post" action="/asks/<?= (int)$a['id'] ?>" class="form-grid mt-s"><?= csrf_field() ?>
        <label class="span-2">Ask<input name="title" value="<?= e($a['title']) ?>" required></label><label>Pillar<?= pillar_select('pillar_id', $a['pillar_id']) ?></label>
        <label>Status<select name="status"><?php foreach (['open', 'fulfilled', 'parked'] as $k): ?><option <?= selected($k, $a['status']) ?>><?= $k ?></option><?php endforeach; ?></select></label>
        <label>Needed by<input type="date" name="needed_by" value="<?= e($a['needed_by']) ?>"></label><label>Keywords<input name="keywords" value="<?= e($a['keywords']) ?>"></label>
        <label class="span-2">Details<textarea name="details"><?= e($a['details']) ?></textarea></label><button class="btn btn-primary span-2">Save</button></form>
      <form method="post" action="/asks/<?= (int)$a['id'] ?>/delete" data-confirm="Delete this ask?" class="mt-s"><?= csrf_field() ?><button class="btn btn-sm btn-danger btn-block"><?= icon('trash-2') ?>Delete</button></form>
    </div>
  </div>
</div>
