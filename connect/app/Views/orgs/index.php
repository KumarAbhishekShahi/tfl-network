<div class="page-head"><div><h1>Organisations</h1><p class="sub">Companies and institutions where you know people.</p></div>
  <div class="actions"><button class="btn btn-primary" data-modal="m-org"><?= icon('plus') ?>Add organisation</button></div></div>
<?php if (!$orgs): ?><div class="card"><?= empty_state('people', 'No organisations yet', 'They are created automatically when you add a company to a person.') ?></div>
<?php else: ?><div class="grid g-auto">
  <?php foreach ($orgs as $o): ?>
    <a class="card hover reveal" href="/orgs/<?= (int)$o['id'] ?>" style="text-decoration:none;color:inherit">
      <div class="row"><span class="avatar avatar-md" style="border-radius:13px;background:<?= avatar_gradient($o['name']) ?>"><?= e(initials($o['name'])) ?></span><div style="min-width:0"><b><?= e($o['name']) ?></b><div class="small muted"><?= e($o['industry'] ?: 'Organisation') ?><?= $o['city'] ? ' · ' . e($o['city']) : '' ?></div></div></div>
      <div class="mini-stats mt-s" style="grid-template-columns:1fr 1fr"><div><b><?= (int)$o['people'] ?></b><span>People</span></div><div><b><?= money($o['pipeline']) ?></b><span>Pipeline</span></div></div>
    </a>
  <?php endforeach; ?>
</div><?php endif; ?>
<dialog class="modal" id="m-org" style="width:min(560px,calc(100vw - 24px))"><form method="post" action="/orgs"><?= csrf_field() ?>
  <div class="modal-head"><span class="ico-bubble"><?= icon('building-2') ?></span><h2>Add organisation</h2><button type="button" class="x" data-close><?= icon('x') ?></button></div>
  <div class="modal-body"><div class="form-grid"><label class="span-2">Name<input name="name" required autofocus></label><label>Industry<input name="industry"></label><label>City<input name="city"></label><label class="span-2">Website<input name="website"></label><label class="span-2">Notes<textarea name="notes"></textarea></label></div></div>
  <div class="modal-foot"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary">Add</button></div></form></dialog>
