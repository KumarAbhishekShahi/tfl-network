<div class="page-head"><div class="row"><span class="avatar avatar-lg" style="border-radius:18px;background:<?= avatar_gradient($o['name']) ?>"><?= e(initials($o['name'])) ?></span><div><h1><?= e($o['name']) ?></h1><p class="sub"><?= e($o['industry'] ?: 'Organisation') ?><?= $o['city'] ? ' · ' . e($o['city']) : '' ?><?= $o['website'] ? ' · <a href="' . e($o['website']) . '" target="_blank" rel="noopener">website</a>' : '' ?></p></div></div>
  <div class="actions"><button class="btn" data-modal="m-org-edit"><?= icon('pencil') ?>Edit</button><form method="post" action="/orgs/<?= (int)$o['id'] ?>/delete" data-confirm="Delete organisation? People stay, but lose the link."><?= csrf_field() ?><button class="btn btn-danger"><?= icon('trash-2') ?></button></form></div></div>
<div class="grid g-2">
  <div class="card"><div class="card-head"><span class="ico-bubble"><?= icon('users') ?></span><h2>People (<?= count($people) ?>)</h2></div>
    <?php foreach ($people as $p): ?><div class="list-item"><a class="person-line grow" href="/people/<?= (int)$p['id'] ?>"><?= avatar($p, 'sm') ?><div class="meta"><b><?= e(full_name($p)) ?></b><span><?= e($p['role']) ?></span></div></a><?= \App\Services\Warmth::badge($p) ?></div><?php endforeach; ?>
    <?php if (!$people): ?><p class="muted">Nobody yet.</p><?php endif; ?></div>
  <div class="card"><div class="card-head"><span class="ico-bubble red"><?= icon('target') ?></span><h2>Opportunities</h2></div>
    <?php foreach ($opps as $op): [$sl, $sc] = opp_stages()[$op['stage']]; ?><a class="list-item" href="/opportunities/<?= (int)$op['id'] ?>" style="color:inherit;text-decoration:none"><div class="grow"><div class="title small"><?= e($op['title']) ?></div><div class="sub"><?= money($op['value']) ?></div></div><span class="stage-pill" style="--sc:<?= $sc ?>"><?= e($sl) ?></span></a><?php endforeach; ?>
    <?php if (!$opps): ?><p class="muted">None yet.</p><?php endif; ?>
    <?php if ($o['notes']): ?><div class="divider"></div><p style="white-space:pre-line"><?= e($o['notes']) ?></p><?php endif; ?></div>
</div>
<dialog class="modal" id="m-org-edit" style="width:min(560px,calc(100vw - 24px))"><form method="post" action="/orgs/<?= (int)$o['id'] ?>"><?= csrf_field() ?>
  <div class="modal-head"><h2>Edit organisation</h2><button type="button" class="x" data-close><?= icon('x') ?></button></div>
  <div class="modal-body"><div class="form-grid"><label class="span-2">Name<input name="name" required value="<?= e($o['name']) ?>"></label><label>Industry<input name="industry" value="<?= e($o['industry']) ?>"></label><label>City<input name="city" value="<?= e($o['city']) ?>"></label><label class="span-2">Website<input name="website" value="<?= e($o['website']) ?>"></label><label class="span-2">Notes<textarea name="notes"><?= e($o['notes']) ?></textarea></label></div></div>
  <div class="modal-foot"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary">Save</button></div></form></dialog>
