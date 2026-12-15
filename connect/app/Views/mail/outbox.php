<div class="page-head"><div><h1>Email outbox</h1><p class="sub">Everything the app sends or will send — digests, reminders and your own emails. Transport: <b><?= e(['log' => 'log only (not delivered)', 'mail' => 'PHP mail()', 'smtp' => 'SMTP'][$cfg['transport']]) ?></b>.</p></div>
  <div class="actions"><a class="btn" href="/settings#email"><?= icon('settings') ?>Email settings</a></div></div>
<div class="chips mb">
  <a class="chip chip-tag" href="/outbox"><?= $status === '' ? '<b>All</b>' : 'All' ?></a>
  <?php foreach (['queued', 'sent', 'failed', 'skipped', 'cancelled'] as $s): ?><a class="chip chip-tag" href="/outbox?status=<?= $s ?>"><?= $status === $s ? '<b>' . ucfirst($s) . '</b>' : ucfirst($s) ?> <span class="muted"><?= (int)($counts[$s] ?? 0) ?></span></a><?php endforeach; ?>
</div>
<?php if (!$rows): ?><div class="card"><?= empty_state('inbox', 'Nothing here yet', 'Emails you compose from a person\'s page, follow-up reminders and the daily digest will appear here.') ?></div>
<?php else: ?><div class="card flush"><div class="table-wrap"><table class="table">
  <thead><tr><th>To</th><th>Subject</th><th>Type</th><th>When</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): $tone = ['sent' => 'ok', 'queued' => 'info', 'failed' => 'danger', 'skipped' => 'muted', 'cancelled' => 'muted'][$r['status']]; ?>
    <tr><td><?= $r['contact_id'] ? '<a href="/people/' . (int)$r['contact_id'] . '">' . e(full_name($r)) . '</a>' : e($r['to_name'] ?: $r['to_email']) ?><div class="tiny muted"><?= e($r['to_email']) ?></div></td>
      <td><?= e($r['subject']) ?><?php if ($r['last_error']): ?><div class="tiny" style="color:var(--red)"><?= e($r['last_error']) ?></div><?php endif; ?></td>
      <td><?= e($r['kind']) ?></td><td class="small"><?= e(fmt_dt($r['sent_at'] ?: $r['send_after'])) ?><?= $r['attempts'] ? '<div class="tiny muted">tries: ' . (int)$r['attempts'] . '</div>' : '' ?></td>
      <td><span class="badge badge-<?= $tone ?>"><?= e($r['status']) ?></span></td>
      <td class="row" style="gap:4px">
        <?php if ($r['status'] === 'queued'): ?><form method="post" action="/outbox/<?= (int)$r['id'] ?>/cancel"><?= csrf_field() ?><button class="btn btn-xs">Cancel</button></form><?php endif; ?>
        <?php if (in_array($r['status'], ['failed', 'cancelled'], true)): ?><form method="post" action="/outbox/<?= (int)$r['id'] ?>/retry"><?= csrf_field() ?><button class="btn btn-xs btn-primary">Retry</button></form><?php endif; ?>
      </td></tr>
  <?php endforeach; ?></tbody></table></div></div><?php endif; ?>
