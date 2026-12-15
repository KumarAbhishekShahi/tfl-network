<div class="page-head"><div><h1>On me / On them</h1><p class="sub">Promises are the currency of trust. Keep yours, chase theirs.</p></div>
  <div class="actions"><a class="btn btn-ghost" href="/commitments?show=<?= $show === 'all' ? 'open' : 'all' ?>"><?= icon('eye') ?><?= $show === 'all' ? 'Open only' : 'Show done' ?></a><button class="btn btn-primary" data-modal="m-commit"><?= icon('plus') ?>Add commitment</button></div></div>
<div class="grid g-2">
  <?php foreach ([['On me', 'What I promised', $me, 'hand', 'amber'], ['On them', 'What they promised me', $them, 'hourglass', '']] as [$l, $sub, $rows, $ic, $tone]): $over = count(array_filter($rows, fn($m) => $m['status'] === 'open' && $m['due_date'] && $m['due_date'] < date('Y-m-d'))); ?>
    <div class="card reveal">
      <div class="card-head"><span class="ico-bubble <?= $tone ?>"><?= icon($ic) ?></span><div><h2><?= $l ?></h2><div class="small muted"><?= $sub ?></div></div><span class="spacer"></span><?php if ($over): ?><span class="badge badge-danger"><?= $over ?> overdue</span><?php endif; ?></div>
      <?php if (!$rows): ?><?= empty_state('inbox', 'Clear', 'Nothing open here.') ?><?php endif; ?>
      <?php foreach ($rows as $m): [$dl, $dc] = due_label($m['due_date']); ?>
        <div class="list-item">
          <input type="checkbox" class="check js-toggle" data-url="/api/commitments/<?= (int)$m['id'] ?>/toggle" <?= checked($m['status'] === 'done') ?> aria-label="Done">
          <a href="/people/<?= (int)$m['contact_id'] ?>" title="<?= e(full_name($m)) ?>"><?= avatar($m, 'sm') ?></a>
          <div class="grow"><div class="title <?= $m['status'] === 'done' ? 'done' : '' ?>"><?= e($m['title']) ?></div><div class="sub"><a href="/people/<?= (int)$m['contact_id'] ?>"><?= e(full_name($m)) ?></a></div></div>
          <?php if ($m['status'] === 'open'): ?><span class="badge badge-<?= $dc ?>"><?= e($dl) ?></span><?php endif; ?>
          <form method="post" action="/commitments/<?= (int)$m['id'] ?>/delete"><?= csrf_field() ?><button class="btn btn-xs btn-ghost" title="Delete"><?= icon('x') ?></button></form>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
</div>
<div class="card mt reveal" id="shares">
  <div class="card-head"><span class="ico-bubble violet"><?= icon('share-2') ?></span><div><h2>Share queue</h2><div class="small muted">Things to send — and things people sent you</div></div><span class="spacer"></span><button class="btn btn-sm" data-modal="m-share"><?= icon('plus') ?>Add</button></div>
  <?php if (!$shares): ?><p class="muted">Empty. Add decks, intros, articles or templates you've promised to share.</p><?php endif; ?>
  <div class="grid g-2" style="gap:0 24px">
  <?php foreach ($shares as $s): ?>
    <div class="list-item">
      <input type="checkbox" class="check js-toggle" data-url="/api/shares/<?= (int)$s['id'] ?>/toggle" <?= checked($s['status'] === 'done') ?>>
      <span class="ico-bubble <?= $s['direction'] === 'to_them' ? '' : 'green' ?>" style="width:32px;height:32px" title="<?= $s['direction'] === 'to_them' ? 'To them' : 'From them' ?>"><?= icon($s['direction'] === 'to_them' ? 'send' : 'inbox') ?></span>
      <div class="grow"><div class="title small <?= $s['status'] === 'done' ? 'done' : '' ?>"><?= e($s['title']) ?></div><div class="sub"><?= $s['direction'] === 'to_them' ? 'to' : 'from' ?> <a href="/people/<?= (int)$s['contact_id'] ?>"><?= e(full_name($s)) ?></a><?= $s['url'] ? ' · <a href="' . e($s['url']) . '" target="_blank" rel="noopener">open link</a>' : '' ?></div></div>
      <form method="post" action="/shares/<?= (int)$s['id'] ?>/delete"><?= csrf_field() ?><button class="btn btn-xs btn-ghost"><?= icon('x') ?></button></form>
    </div>
  <?php endforeach; ?></div>
</div>
