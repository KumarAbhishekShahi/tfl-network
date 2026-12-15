<?php $prev = (clone $first)->modify('-1 month')->format('Y-m'); $next = (clone $first)->modify('+1 month')->format('Y-m'); ?>
<div class="page-head"><div><h1><?= $first->format('F Y') ?></h1><p class="sub">Meetings, follow-ups, promises, deal next-steps and birthdays.</p></div>
  <div class="actions"><a class="btn" href="/calendar?m=<?= $prev ?>"><?= icon('chevron-left') ?></a><a class="btn" href="/calendar">Today</a><a class="btn" href="/calendar?m=<?= $next ?>"><?= icon('chevron-right') ?></a><button class="btn btn-primary" data-modal="m-followup"><?= icon('calendar-plus') ?>Schedule</button></div></div>
<div class="legend mb"><span><i style="background:#1F51C6"></i>Meeting</span><span><i style="background:#0284C7"></i>Call</span><span><i style="background:#7C3AED"></i>Follow-up</span><span><i style="background:#EC8F10"></i>On me</span><span><i style="background:#059669"></i>On them</span><span><i style="background:#E11D48"></i>Deal next step</span><span><i style="background:#EC4899"></i>Birthday</span></div>
<div class="cal reveal">
  <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d): ?><div class="dow"><?= $d ?></div><?php endforeach; ?>
  <?php for ($d = clone $start; $d <= $end; $d->modify('+1 day')): $k = $d->format('Y-m-d'); $evs = $events[$k] ?? []; ?>
    <div class="day <?= $d->format('m') !== $first->format('m') ? 'other' : '' ?> <?= $k === date('Y-m-d') ? 'today' : '' ?>">
      <span class="dn"><?= $d->format('j') ?></span>
      <?php foreach (array_slice($evs, 0, 4) as $ev): ?><a class="ev <?= e($ev['k']) ?>" href="<?= e($ev['u']) ?>" title="<?= e($ev['t']) ?>"><?= e($ev['t']) ?></a><?php endforeach; ?>
      <?php if (count($evs) > 4): ?><span class="tiny muted">+<?= count($evs) - 4 ?> more</span><?php endif; ?>
    </div>
  <?php endfor; ?>
</div>
