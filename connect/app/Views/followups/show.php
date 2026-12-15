<?php $ts = strtotime($f['scheduled_at']); $wa = preg_replace('/\D+/', '', (string)($f['whatsapp'] ?: $f['phone'])); ?>
<section class="hero reveal" style="margin-bottom:20px">
  <div class="row wrap" style="gap:20px">
    <div class="agenda-date <?= $f['status'] === 'scheduled' && $ts < time() ? 'over' : 'today' ?>" style="width:84px;color:var(--text)"><div class="m"><?= date('M', $ts) ?></div><div class="d" style="font-size:2rem"><?= date('d', $ts) ?></div><div class="t"><?= date('D g:ia', $ts) ?></div></div>
    <div style="flex:1;min-width:240px">
      <span class="chip" style="background:rgba(255,255,255,.14);color:#fff"><?= icon($f['kind'] === 'meeting' ? 'users' : ($f['kind'] === 'call' ? 'phone' : 'repeat')) ?><?= e(ucfirst($f['kind'])) ?> · <?= (int)$f['duration_min'] ?> min · <?= e($f['status']) ?></span>
      <h1 style="margin-top:10px"><?= e($f['title']) ?></h1>
      <p><?= time_ago($f['scheduled_at']) ?><?= $f['location'] ? ' · ' . e($f['location']) : '' ?></p>
    </div>
    <a class="person-line" href="/people/<?= (int)$f['contact_id'] ?>" style="color:#fff"><?= avatar($f, 'lg') ?><div class="meta"><b><?= e(full_name($f)) ?></b><span style="color:#C8D4FA"><?= e($f['role']) ?></span></div></a>
  </div>
  <div class="btn-group mt">
    <?php if ($f['status'] === 'scheduled'): ?><button class="btn btn-amber" data-modal="m-log" data-set-contact-id="<?= (int)$f['contact_id'] ?>" data-set-complete-followup-id="<?= (int)$f['id'] ?>"><?= icon('check') ?>Done — log outcome</button><?php endif; ?>
    <a class="btn btn-glass" href="/followups/<?= (int)$f['id'] ?>/ics"><?= icon('calendar-plus') ?>Add to my calendar</a>
    <?php if ($f['phone']): ?><a class="btn btn-glass" href="tel:<?= e($f['phone']) ?>"><?= icon('phone') ?>Call</a><?php endif; ?>
    <?php if ($wa): ?><a class="btn btn-glass" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('message-circle') ?>WhatsApp</a><?php endif; ?>
    <?php if (preg_match('#^https?://#', (string)$f['location'])): ?><a class="btn btn-glass" href="<?= e($f['location']) ?>" target="_blank" rel="noopener"><?= icon('video') ?>Join</a><?php endif; ?>
  </div>
</section>
<div class="grid g-main">
  <div class="stack">
    <div class="grid g-2">
      <div class="help-box blue"><h3><?= icon('list') ?>Agenda</h3><p><?= e($f['agenda'] ?: 'No agenda yet — edit to add one.') ?></p></div>
      <div class="help-box"><h3><?= icon('notebook-pen') ?>Prep notes</h3><p><?= e($f['prep_notes'] ?: 'Nothing to prepare noted.') ?></p></div>
    </div>
    <div class="grid g-3">
      <?php foreach ([['On me', $onMe, 'hand', 'amber'], ['On them', $onThem, 'hourglass', ''], ['To share', $shares, 'send', 'violet']] as [$l, $rows, $ic, $tone]): ?>
        <div class="card"><div class="card-head"><span class="ico-bubble <?= $tone ?>"><?= icon($ic) ?></span><h3><?= $l ?></h3></div>
          <?php if (!$rows): ?><p class="muted small">Nothing open.</p><?php endif; ?>
          <?php foreach ($rows as $r): ?><div class="list-item"><input type="checkbox" class="check js-toggle" data-url="/api/<?= isset($r['owner']) ? 'commitments' : 'shares' ?>/<?= (int)$r['id'] ?>/toggle"><div class="grow small title"><?= e($r['title']) ?></div></div><?php endforeach; ?></div>
      <?php endforeach; ?>
    </div>
    <?php if ($last): ?><div class="card"><div class="card-head"><span class="ico-bubble green"><?= icon('history') ?></span><h3>Last conversation · <?= time_ago($last['occurred_at']) ?></h3></div><p style="white-space:pre-line"><?= e($last['summary']) ?></p><?php if ($last['outcome']): ?><div class="tl-outcome"><?= e($last['outcome']) ?></div><?php endif; ?></div><?php endif; ?>
    <?php if ($f['outcome']): ?><div class="card"><h3>Outcome</h3><p style="white-space:pre-line"><?= e($f['outcome']) ?></p></div><?php endif; ?>
  </div>
  <div class="card">
    <h3><?= icon('pencil') ?> Edit</h3>
    <form method="post" action="/followups/<?= (int)$f['id'] ?>" class="stack mt-s" style="gap:12px">
      <?= csrf_field() ?>
      <label>Title<input name="title" value="<?= e($f['title']) ?>" required></label>
      <div class="form-grid"><label>Type<select name="kind"><?php foreach (['meeting', 'call', 'followup'] as $k): ?><option <?= selected($k, $f['kind']) ?>><?= $k ?></option><?php endforeach; ?></select></label>
      <label>Status<select name="status"><?php foreach (['scheduled', 'done', 'cancelled'] as $k): ?><option <?= selected($k, $f['status']) ?>><?= $k ?></option><?php endforeach; ?></select></label></div>
      <div class="form-grid"><label>When<input type="datetime-local" name="scheduled_at" value="<?= date('Y-m-d\TH:i', $ts) ?>"></label><label>Minutes<input type="number" name="duration_min" value="<?= (int)$f['duration_min'] ?>"></label></div>
      <label>Location / link<input name="location" value="<?= e($f['location']) ?>"></label>
      <label>Agenda<textarea name="agenda"><?= e($f['agenda']) ?></textarea></label>
      <label>Prep notes<textarea name="prep_notes"><?= e($f['prep_notes']) ?></textarea></label>
      <label>Email a reminder to them<select name="email_reminder_hours"><option value="">No — only remind me</option><?php foreach ([2 => '2 hours before', 24 => '1 day before', 48 => '2 days before'] as $h => $l): ?><option value="<?= $h ?>" <?= selected($h, $f['email_reminder_hours']) ?>><?= $l ?></option><?php endforeach; ?></select></label>
      <label>Outcome<textarea name="outcome"><?= e($f['outcome']) ?></textarea></label>
      <button class="btn btn-primary">Save</button>
    </form>
    <form method="post" action="/followups/<?= (int)$f['id'] ?>/delete" data-confirm="Delete this follow-up?" class="mt-s"><?= csrf_field() ?><button class="btn btn-sm btn-danger btn-block"><?= icon('trash-2') ?>Delete</button></form>
  </div>
</div>
