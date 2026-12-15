<div class="page-head"><div><h1>Follow-ups &amp; meetings</h1><p class="sub">Every next step, with agenda and prep — reminders pop up in the app when due.</p></div>
  <div class="actions"><a class="btn" href="/calendar"><?= icon('calendar-days') ?>Calendar</a><button class="btn btn-primary" data-modal="m-followup"><?= icon('calendar-plus') ?>Schedule</button></div></div>
<div class="tabs">
  <?php foreach (['overdue' => ['Overdue', 'alarm-clock'], 'today' => ['Today', 'sun'], 'upcoming' => ['Upcoming', 'calendar-range'], 'done' => ['Done', 'check-circle-2']] as $k => [$l, $i]): ?>
    <a href="/followups?tab=<?= $k ?>" class="<?= $tab === $k ? 'active' : '' ?>"><?= icon($i) ?><?= $l ?> <span class="n" <?= $k === 'overdue' && $counts[$k] ? 'style="background:#FFE4E9;color:#BE123C"' : '' ?>><?= $counts[$k] ?></span></a>
  <?php endforeach; ?>
</div>
<?php if (!$rows): ?><div class="card"><?= empty_state($tab === 'overdue' ? 'inbox' : 'calendar', $tab === 'overdue' ? 'Nothing overdue' : 'Nothing here', $tab === 'overdue' ? 'You are on top of every follow-up. 🙌' : 'Schedule your next coffee, call or check-in.', '<button class="btn btn-primary btn-sm" data-modal="m-followup">Schedule</button>') ?></div>
<?php else: ?><div class="grid g-2">
  <?php foreach ($rows as $f): $ts = strtotime($f['scheduled_at']); $over = $f['status'] === 'scheduled' && $ts < time(); ?>
    <div class="card hover reveal">
      <div class="row top">
        <div class="agenda-date <?= $over ? 'over' : (date('Y-m-d', $ts) === date('Y-m-d') ? 'today' : '') ?>"><div class="m"><?= date('M', $ts) ?></div><div class="d"><?= date('d', $ts) ?></div><div class="t"><?= date('g:ia', $ts) ?></div></div>
        <div class="grow" style="min-width:0">
          <a href="/followups/<?= (int)$f['id'] ?>" style="color:var(--text)"><b><?= e($f['title']) ?></b></a>
          <div class="row small muted" style="gap:6px;margin-top:4px"><?= avatar($f, 'xs') ?><a href="/people/<?= (int)$f['contact_id'] ?>"><?= e(full_name($f)) ?></a> · <?= e(ucfirst($f['kind'])) ?> · <?= time_ago($f['scheduled_at']) ?></div>
          <?php if ($f['agenda']): ?><p class="small mt-s" style="margin-bottom:0"><?= e(excerpt($f['agenda'], 140)) ?></p><?php endif; ?>
        </div>
      </div>
      <?php if ($f['status'] === 'scheduled'): ?><div class="btn-group mt-s">
        <button class="btn btn-sm btn-amber" data-modal="m-log" data-set-contact-id="<?= (int)$f['contact_id'] ?>" data-set-complete-followup-id="<?= (int)$f['id'] ?>"><?= icon('check') ?>Done — log it</button>
        <a class="btn btn-sm" href="/followups/<?= (int)$f['id'] ?>/ics"><?= icon('calendar-plus') ?>.ics</a>
        <a class="btn btn-sm btn-ghost" href="/followups/<?= (int)$f['id'] ?>">Details</a>
      </div><?php else: ?><div class="mt-s"><span class="badge badge-ok"><?= e($f['status']) ?></span></div><?php endif; ?>
    </div>
  <?php endforeach; ?>
</div><?php endif; ?>
