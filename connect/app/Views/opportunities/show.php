<?php [$sl, $scol] = opp_stages()[$o['stage']]; $p = pillar_by_id($o['pillar_id']); $keys = array_keys(opp_stages()); $idx = array_search($o['stage'], $keys, true); ?>
<section class="hero reveal mb" style="<?= $p ? 'background:linear-gradient(135deg,' . e($p['color']) . ',#0B1640)' : '' ?>">
  <span class="chip" style="background:rgba(255,255,255,.14);color:#fff"><?= icon('target') ?><?= e(opp_types()[$o['type']] ?? 'Opportunity') ?><?= $p ? ' · ' . e($p['name']) : '' ?></span>
  <h1 style="margin-top:10px"><?= e($o['title']) ?></h1>
  <div class="hero-stats"><div><b><?= money($o['value']) ?></b><span>Value</span></div><div><b><?= (int)$o['probability'] ?>%</b><span>Probability</span></div><div><b><?= money($o['value'] * $o['probability'] / 100) ?></b><span>Weighted</span></div><div><b><?= e($sl) ?></b><span>Stage</span></div></div>
</section>
<div class="card mb"><div class="row wrap" style="gap:6px">
  <?php foreach (array_slice(opp_stages(), 0, 5, true) as $k => [$l, $c]): $i = array_search($k, $keys, true); ?>
    <div style="flex:1;min-width:110px;text-align:center;padding:10px;border-radius:12px;font-weight:700;font-size:.84rem;background:<?= $i <= $idx && $idx < 5 ? 'color-mix(in srgb,' . $c . ' 16%,var(--surface))' : 'var(--surface-2)' ?>;color:<?= $i <= $idx && $idx < 5 ? $c : 'var(--muted)' ?>;border:1px solid <?= $k === $o['stage'] ? $c : 'var(--border)' ?>"><?= e($l) ?></div>
    <?php if ($i < 4): ?><span class="muted"><?= icon('chevron-right') ?></span><?php endif; ?>
  <?php endforeach; ?>
</div></div>
<div class="grid g-main">
  <div class="stack">
    <?php if ($o['next_step']): [$dl, $dc] = due_label($o['next_step_date']); ?><div class="help-box"><h3><?= icon('corner-down-right') ?>Next step <span class="badge badge-<?= $dc ?>"><?= e($dl) ?></span></h3><p><?= e($o['next_step']) ?></p></div><?php endif; ?>
    <?php if ($o['first_name']): ?><div class="card"><div class="card-head"><span class="ico-bubble"><?= icon('user') ?></span><h3>Came from</h3></div><a class="person-line" href="/people/<?= (int)$o['source_contact_id'] ?>"><?= avatar($o, 'md') ?><div class="meta"><b><?= e(full_name($o)) ?></b><span><?= e($o['org_name'] ?? '') ?></span></div></a>
      <div class="btn-group mt-s"><button class="btn btn-sm btn-amber" data-modal="m-log" data-set-contact-id="<?= (int)$o['source_contact_id'] ?>" data-set-opportunity-id="<?= (int)$o['id'] ?>"><?= icon('message-square-plus') ?>Log conversation on this deal</button></div></div><?php endif; ?>
    <div class="card"><div class="card-head"><span class="ico-bubble green"><?= icon('history') ?></span><h3>Deal conversations</h3></div>
      <?php if (!$interactions): ?><p class="muted small">Conversations logged against this opportunity appear here.</p><?php endif; ?>
      <div class="timeline"><?php foreach ($interactions as $i): ?><div class="tl-item"><span class="tl-dot"><?= icon((interaction_types()[$i['type']] ?? ['', 'sticky-note'])[1]) ?></span><div class="tl-card"><div class="tl-meta"><b><?= e(full_name($i)) ?></b> · <?= fmt_dt($i['occurred_at']) ?></div><?= e($i['summary']) ?><?php if ($i['outcome']): ?><div class="tl-outcome"><?= e($i['outcome']) ?></div><?php endif; ?></div></div><?php endforeach; ?></div>
    </div>
    <?php if ($o['notes']): ?><div class="card"><h3>Notes</h3><p style="white-space:pre-line"><?= e($o['notes']) ?></p></div><?php endif; ?>
  </div>
  <div class="card"><h3><?= icon('pencil') ?> Edit</h3>
    <form method="post" action="/opportunities/<?= (int)$o['id'] ?>" class="form-grid mt-s"><?= csrf_field() ?>
      <label class="span-2">Title<input name="title" value="<?= e($o['title']) ?>" required></label>
      <label>Type<select name="type"><?php foreach (opp_types() as $k => $l): ?><option value="<?= $k ?>" <?= selected($k, $o['type']) ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
      <label>Stage<select name="stage"><?php foreach (opp_stages() as $k => [$l]): ?><option value="<?= $k ?>" <?= selected($k, $o['stage']) ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
      <label>Pillar<?= pillar_select('pillar_id', $o['pillar_id']) ?></label>
      <label>Came from<?= contact_select($contacts, 'source_contact_id', $o['source_contact_id'], false, 'No one') ?></label>
      <label>Organisation<input name="org_name" list="dl-orgs" value="<?= e($o['org_name']) ?>"></label>
      <label>Value<input type="number" name="value" value="<?= (float)$o['value'] ?>" min="0" step="1000"></label>
      <label class="span-2">Probability<div class="range-row"><input type="range" name="probability" min="0" max="100" step="5" value="<?= (int)$o['probability'] ?>" data-out="op-prob" data-suffix="%"><output id="op-prob"></output></div></label>
      <label>Next step<input name="next_step" value="<?= e($o['next_step']) ?>"></label>
      <label>Next step date<input type="date" name="next_step_date" value="<?= e($o['next_step_date']) ?>"></label>
      <label class="span-2">Notes<textarea name="notes"><?= e($o['notes']) ?></textarea></label>
      <button class="btn btn-primary span-2">Save</button>
    </form>
    <form method="post" action="/opportunities/<?= (int)$o['id'] ?>/delete" data-confirm="Delete this opportunity?" class="mt-s"><?= csrf_field() ?><button class="btn btn-sm btn-danger btn-block"><?= icon('trash-2') ?>Delete</button></form>
  </div>
</div>
