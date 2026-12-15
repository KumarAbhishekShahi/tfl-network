<?php $pl = pillar_by_id($p['pillar_id']); $stc = ['idea' => 'Idea', 'active' => 'Active', 'on_hold' => 'On hold', 'done' => 'Done']; ?>
<section class="hero pillar-hero reveal mb" style="--pc:<?= e($pl['color'] ?? '#1F51C6') ?>">
  <?php if ($pl): ?><img class="hero-art pillar-art" src="/assets/img/illustrations/pillar-<?= e($pl['slug']) ?>.svg" alt=""><?php endif; ?>
  <span class="chip" style="background:rgba(255,255,255,.14);color:#fff"><?= icon('folder-kanban') ?>Project · <?= e($stc[$p['status']]) ?><?= $pl ? ' · ' . e($pl['name']) : '' ?></span>
  <h1 style="margin-top:10px"><?= e($p['title']) ?></h1><p><?= e($p['description']) ?></p>
  <div class="hero-stats"><div><b><?= count($members) ?></b><span>People</span></div><div><b><?= fmt_date($p['start_date']) ?></b><span>Start</span></div><div><b><?= fmt_date($p['end_date']) ?></b><span>End</span></div></div>
</section>
<div class="grid g-main">
  <div class="card"><div class="card-head"><span class="ico-bubble"><?= icon('users') ?></span><h2>Team from your network</h2></div>
    <?php if (!$members): ?><p class="muted">Add the people who are helping on this.</p><?php endif; ?>
    <div class="grid g-2" style="gap:6px 20px"><?php foreach ($members as $m): ?>
      <div class="list-item"><a class="person-line grow" href="/people/<?= (int)$m['id'] ?>"><?= avatar($m, 'md') ?><div class="meta"><b><?= e(full_name($m)) ?></b><span><?= e($m['pc_role'] ?: $m['role']) ?></span></div></a>
        <form method="post" action="/projects/<?= (int)$p['id'] ?>/members/<?= (int)$m['id'] ?>/delete"><?= csrf_field() ?><button class="btn btn-xs btn-ghost" title="Remove"><?= icon('x') ?></button></form></div>
    <?php endforeach; ?></div>
    <form method="post" action="/projects/<?= (int)$p['id'] ?>/members" class="form-grid mt"><?= csrf_field() ?><label>Add person<?= contact_select($contacts) ?></label><label>Role on project<input name="role" placeholder="Sponsor, faculty, advisor…"></label><button class="btn btn-primary span-2"><?= icon('user-plus') ?>Add to team</button></form>
  </div>
  <div class="card"><h3><?= icon('pencil') ?> Edit</h3>
    <form method="post" action="/projects/<?= (int)$p['id'] ?>" class="form-grid mt-s"><?= csrf_field() ?>
      <label class="span-2">Title<input name="title" value="<?= e($p['title']) ?>" required></label><label>Pillar<?= pillar_select('pillar_id', $p['pillar_id']) ?></label>
      <label>Status<select name="status"><?php foreach ($stc as $k => $l): ?><option value="<?= $k ?>" <?= selected($k, $p['status']) ?>><?= $l ?></option><?php endforeach; ?></select></label>
      <label>Start<input type="date" name="start_date" value="<?= e($p['start_date']) ?>"></label><label>End<input type="date" name="end_date" value="<?= e($p['end_date']) ?>"></label>
      <label class="span-2">Description<textarea name="description"><?= e($p['description']) ?></textarea></label><button class="btn btn-primary span-2">Save</button></form>
    <form method="post" action="/projects/<?= (int)$p['id'] ?>/delete" data-confirm="Delete project?" class="mt-s"><?= csrf_field() ?><button class="btn btn-sm btn-danger btn-block"><?= icon('trash-2') ?>Delete</button></form>
  </div>
</div>
