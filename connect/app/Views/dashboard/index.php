<?php
need('chart.umd.min.js');
$h = (int) date('G');
$greet = $h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening');
$first = explode(' ', $user['name'] ?? '')[0];
$overdue = count(array_filter($alerts, fn($a) => $a['severity'] === 'overdue'));
$todayN = count(array_filter($agenda, fn($f) => date('Y-m-d', strtotime($f['scheduled_at'])) === date('Y-m-d')));
$bar = $today['pct'];
$totalWarm = max(1, array_sum($warm));
$warmPct = (int) round(100 * ($warm['Hot'] + $warm['Warm']) / $totalWarm);
?>
<section class="hero reveal">
  <img class="hero-art" src="/assets/img/illustrations/network.svg" alt="">
  <div style="max-width:640px">
    <span class="chip" style="background:rgba(255,255,255,.14);color:#fff"><?= icon('sparkles') ?>The Final Leap · network hub</span>
    <h1 style="margin-top:12px"><?= e($greet) ?>, <?= e($first) ?> 👋</h1>
    <p>
      <?php if ($kpi['people'] === 0): ?>Let's map your network. Add the people who can help each pillar — or load demo data to explore.
      <?php else: ?>You have <b style="color:#FFD08A"><?= $overdue ?> overdue</b> item<?= $overdue === 1 ? '' : 's' ?>, <b style="color:#FFD08A"><?= $todayN ?> meeting<?= $todayN === 1 ? '' : 's' ?> today</b> and <b style="color:#FFD08A"><?= money($kpi['weighted']) ?></b> weighted pipeline across your pillars.<?php endif; ?>
    </p>
    <div class="btn-group">
      <button class="btn btn-amber" data-modal="m-log"><?= icon('message-square-plus') ?>Log conversation</button>
      <a class="btn btn-glass" href="/match"><?= icon('sparkles') ?>Who can help?</a>
      <?php if ($kpi['people'] === 0): ?>
        <form method="post" action="/settings/demo"><?= csrf_field() ?><button class="btn btn-glass"><?= icon('wand-sparkles') ?>Load demo data</button></form>
      <?php else: ?><button class="btn btn-glass" data-alerts><?= icon('bell-ring') ?>Reminders</button><?php endif; ?>
    </div>
    <div class="hero-stats">
      <div><b data-count="<?= $kpi['people'] ?>">0</b><span>People</span></div>
      <div><b><?= $warmPct ?>%</b><span>Warm or hot</span></div>
      <div><b data-count="<?= $kpi['intros'] ?>">0</b><span>Intros made</span></div>
      <div><b><?= money($kpi['won']) ?></b><span>Won so far</span></div>
    </div>
  </div>
</section>

<section class="card today reveal mt" id="today" data-total="<?= (int)$today['total'] ?>" data-done="<?= (int)$today['done'] ?>">
  <div class="card-head"><span class="ico-bubble amber"><?= icon('list-checks') ?></span><h2>Today</h2>
    <span class="small muted" id="today-sum"><?= (int)$today['done'] ?> of <?= (int)$today['total'] ?> done<?= $today['soon'] ? ' · ' . (int)$today['soon'] . ' coming up in 3 days' : '' ?></span><span class="spacer"></span>
    <button class="btn btn-sm" data-modal="m-log"><?= icon('message-square-plus') ?>Log</button><button class="btn btn-sm" data-alerts><?= icon('bell-ring') ?>All reminders</button></div>
  <div class="bar today-bar"><i id="today-bar" style="width:<?= (int)$bar ?>%"></i></div>
  <div id="today-list">
  <?php foreach ($today['items'] as $a): $sevMap = ['overdue' => ['Overdue', 'danger'], 'today' => ['Today', 'warn'], 'nudge' => ['Reconnect', 'muted']]; [$sl, $sc] = $sevMap[$a['severity']] ?? ['', 'muted']; ?>
    <div class="today-row" data-key="<?= e($a['key']) ?>" data-open="<?= $a['severity'] === 'nudge' ? 0 : 1 ?>">
      <button class="tick" data-act="<?= $a['done_url'] ? 'done' : 'dismiss' ?>" <?= $a['done_url'] ? 'data-url="' . e($a['done_url']) . '"' : '' ?> title="<?= $a['done_url'] ? 'Mark done' : 'Got it' ?>" aria-label="Mark done"><?= icon('check') ?></button>
      <?= $a['avatar'] ?: '<span class="ico-bubble">' . icon($a['icon']) . '</span>' ?>
      <a class="today-main" href="<?= e($a['link']) ?>"><b><?= e($a['title']) ?></b><span class="small muted"><?= e($a['when']) ?><?= $a['when_rel'] ? ' · ' . e($a['when_rel']) : '' ?></span></a>
      <span class="badge badge-<?= $sc ?>"><?= e($sl) ?></span>
      <span class="today-actions">
        <?php if (!empty($a['cid'])): ?><a class="btn btn-xs btn-ghost" href="/people/<?= (int)$a['cid'] ?>?email=1" title="Email"><?= icon('mail') ?></a><?php endif; ?>
        <button class="btn btn-xs btn-ghost" data-act="snooze" data-days="1" title="Snooze until tomorrow"><?= icon('alarm-clock') ?></button>
        <button class="btn btn-xs btn-ghost" data-act="snooze" data-days="7" title="Snooze a week"><?= icon('calendar-plus') ?></button>
      </span>
    </div>
  <?php endforeach; ?>
  </div>
  <div id="today-empty" style="<?= $today['items'] ? 'display:none' : '' ?>"><?= empty_state('inbox', 'All clear 🎉', $hints ? 'Nothing is due. A good use of the next ten minutes:' : 'Nothing is due today. Add a conversation or schedule your next follow-up.', '') ?></div>
  <?php if ($hints): ?><div class="today-hints"><?php foreach ($hints as $h): ?><a class="hint" href="<?= e($h['url']) ?>"><?= icon($h['icon']) ?><span><?= e($h['text']) ?></span></a><?php endforeach; ?></div><?php endif; ?>
</section>

<div class="grid g-4 mt">
  <?php foreach ([
    ['On me', $kpi['on_me'], 'hand', 'amber', '#EC8F10', '/commitments', 'promises you owe'],
    ['On them', $kpi['on_them'], 'hourglass', '', '#1F51C6', '/commitments', 'waiting on others'],
    ['Open pipeline', null, 'target', 'red', '#E11D48', '/opportunities', money($kpi['pipeline']) . ' total'],
    ['Conversations', $kpi['convos_30'], 'messages-square', 'green', '#059669', '/interactions', 'in the last 30 days'],
  ] as [$l, $v, $ic, $tone, $kc, $href, $sub]): ?>
    <a class="card kpi hover reveal" href="<?= $href ?>" style="--kc:<?= $kc ?>;text-decoration:none;color:inherit">
      <div class="kpi-top"><span class="lbl"><?= e($l) ?></span><span class="ico-bubble <?= $tone ?>"><?= icon($ic) ?></span></div>
      <div class="val"><?php if ($v === null): ?><span data-count="<?= (float)$kpi['weighted'] ?>" data-fmt="money" data-prefix="<?= e(config('currency', '₹')) ?>">0</span><?php else: ?><span data-count="<?= (int)$v ?>">0</span><?php endif; ?></div>
      <div class="small muted"><?= $v === null ? 'weighted · ' : '' ?><?= e($sub) ?></div>
    </a>
  <?php endforeach; ?>
</div>

<div class="grid g-main mt">
  <div class="card reveal">
    <div class="card-head"><span class="ico-bubble violet"><?= icon('calendar-clock') ?></span><h2>Next 7 days</h2><span class="spacer"></span><a class="link-more" href="/calendar">Calendar <?= icon('arrow-right') ?></a></div>
    <?php if (!$agenda): ?>
      <?= empty_state('calendar', 'Nothing scheduled', 'Book your next coffee or call so the relationship keeps moving.', '<button class="btn btn-primary btn-sm" data-modal="m-followup">Schedule follow-up</button>') ?>
    <?php else: ?>
      <div class="grid g-2" style="gap:4px">
      <?php foreach ($agenda as $f): $ts = strtotime($f['scheduled_at']); $cls = $ts < time() ? 'over' : (date('Y-m-d', $ts) === date('Y-m-d') ? 'today' : ''); ?>
        <a class="agenda-item" href="/followups/<?= (int)$f['id'] ?>">
          <div class="agenda-date <?= $cls ?>"><div class="m"><?= $cls === 'over' ? 'LATE' : date('M', $ts) ?></div><div class="d"><?= date('d', $ts) ?></div><div class="t"><?= date('g:ia', $ts) ?></div></div>
          <div style="min-width:0"><b style="display:block"><?= e($f['title']) ?></b>
            <div class="row small muted" style="gap:6px;margin-top:3px"><?= avatar($f, 'xs') ?><?= e(full_name($f)) ?> · <?= e(ucfirst($f['kind'])) ?></div>
            <?php if ($f['agenda']): ?><div class="tiny muted" style="margin-top:3px"><?= e(excerpt($f['agenda'], 70)) ?></div><?php endif; ?></div>
        </a>
      <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
  <div class="card reveal">
    <div class="card-head"><span class="ico-bubble red"><?= icon('siren') ?></span><h2>Needs attention</h2><span class="spacer"></span><button class="link-more btn-ghost" style="border:0;background:none;cursor:pointer;color:var(--blue)" data-alerts>All <?= icon('arrow-right') ?></button></div>
    <?php if (!$alerts): ?><?= empty_state('inbox', 'All caught up', 'No overdue items. Your network is in good shape.') ?>
    <?php else: foreach (array_slice($alerts, 0, 5) as $a): [$sl, $sc] = ['overdue' => ['Overdue', 'danger'], 'today' => ['Today', 'warn'], 'soon' => ['Soon', 'info'], 'nudge' => ['Nudge', 'muted']][$a['severity']]; ?>
      <a class="list-item" href="<?= e($a['link']) ?>" style="text-decoration:none;color:inherit">
        <?= $a['avatar'] ?: '<span class="ico-bubble">' . icon($a['icon']) . '</span>' ?>
        <div class="grow"><div class="title small"><?= e($a['title']) ?></div><div class="sub"><span class="badge badge-<?= $sc ?>"><?= $sl ?></span> <?= e($a['when']) ?></div></div>
      </a>
    <?php endforeach; endif; ?>
  </div>
</div>

<div class="card-head mt"><span class="ico-bubble amber"><?= icon('layers') ?></span><h2>Your pillars</h2><span class="spacer"></span><a class="link-more" href="/pillars">Open hubs <?= icon('arrow-right') ?></a></div>
<div class="grid g-3">
  <?php foreach ($byPillar as $b): $p = $b['p']; ?>
    <a class="pillar-tile reveal" href="/pillars/<?= e($p['slug']) ?>" style="--pc:<?= e($p['color']) ?>">
      <span class="ico-bubble"><?= icon($p['icon']) ?></span>
      <div style="flex:1;min-width:0"><b><?= e($p['name']) ?></b><span><?= $b['helpers'] ?> helpers · <?= $b['opps'] ?> open deals · <?= $b['asks'] ?> asks</span></div>
      <div class="right"><b style="color:var(--pc)"><?= money($b['value']) ?></b><span>pipeline</span></div>
    </a>
  <?php endforeach; ?>
</div>

<div class="grid g-2 mt">
  <div class="card reveal"><div class="card-head"><span class="ico-bubble"><?= icon('activity') ?></span><h2>Conversation rhythm</h2><span class="spacer"></span><span class="muted small">last 12 weeks</span></div><div class="chart-box"><canvas id="ch-activity"></canvas></div></div>
  <div class="card reveal"><div class="card-head"><span class="ico-bubble red"><?= icon('chart-bar') ?></span><h2>Pipeline by pillar</h2></div><div class="chart-box"><canvas id="ch-pillar"></canvas></div></div>
</div>

<div class="grid g-3 mt">
  <div class="card reveal"><div class="card-head"><span class="ico-bubble amber"><?= icon('thermometer') ?></span><h2>Network warmth</h2></div><div class="chart-box sm"><canvas id="ch-warm"></canvas></div></div>
  <div class="card reveal"><div class="card-head"><span class="ico-bubble violet"><?= icon('filter') ?></span><h2>Deal funnel</h2></div><div class="chart-box sm"><canvas id="ch-funnel"></canvas></div></div>
  <div class="card reveal">
    <div class="card-head"><span class="ico-bubble" style="background:#E0F2FE;color:#0284C7"><?= icon('snowflake') ?></span><h2>Going cold</h2><span class="spacer"></span><a class="link-more" href="/people?sort=recent">All</a></div>
    <?php if (!$cold): ?><p class="muted small">Everyone important is within their keep-in-touch rhythm. 🔥</p><?php endif; ?>
    <?php foreach ($cold as $c): ?>
      <div class="list-item">
        <a class="person-line grow" href="/people/<?= (int)$c['id'] ?>"><?= avatar($c, 'sm') ?><div class="meta"><b><?= e(full_name($c)) ?></b><span><?= $c['last_contacted_at'] ? 'Last ' . time_ago($c['last_contacted_at']) : 'Never logged' ?> · every <?= (int)$c['cadence_days'] ?>d</span></div></a>
        <button class="btn btn-xs" data-modal="m-log" data-set-contact-id="<?= (int)$c['id'] ?>"><?= icon('phone') ?>Reach out</button>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="grid g-3 mt">
  <?php foreach ([['On me', $onMe, 'hand', 'amber'], ['On them', $onThem, 'hourglass', '']] as [$lbl, $rows, $ic, $tone]): ?>
  <div class="card reveal">
    <div class="card-head"><span class="ico-bubble <?= $tone ?>"><?= icon($ic) ?></span><h2><?= $lbl ?></h2><span class="spacer"></span><button class="btn btn-xs" data-modal="m-commit"><?= icon('plus') ?></button></div>
    <?php if (!$rows): ?><p class="muted small">Nothing open. 🎉</p><?php endif; ?>
    <?php foreach ($rows as $m): [$dl, $dc] = due_label($m['due_date']); ?>
      <div class="list-item">
        <input type="checkbox" class="check js-toggle" data-url="/api/commitments/<?= (int)$m['id'] ?>/toggle" aria-label="Done">
        <div class="grow"><div class="title small"><?= e($m['title']) ?></div><div class="sub"><a href="/people/<?= (int)$m['contact_id'] ?>"><?= e(full_name($m)) ?></a></div></div>
        <span class="badge badge-<?= $dc ?>"><?= e($dl) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endforeach; ?>
  <div class="card reveal">
    <div class="card-head"><span class="ico-bubble green"><?= icon('history') ?></span><h2>Recent conversations</h2></div>
    <?php if (!$recent): ?><p class="muted small">Log your first conversation to start the timeline.</p><?php endif; ?>
    <?php foreach ($recent as $i): [$tl, $ti] = interaction_types()[$i['type']] ?? ['Other', 'sticky-note']; ?>
      <a class="list-item" href="/people/<?= (int)$i['contact_id'] ?>#timeline" style="text-decoration:none;color:inherit">
        <?= avatar($i, 'sm') ?><div class="grow"><div class="title small"><?= e(full_name($i)) ?> <span class="muted">· <?= e($tl) ?></span></div><div class="sub"><?= e(excerpt($i['summary'], 60)) ?></div></div>
        <span class="tiny muted nowrap"><?= time_ago($i['occurred_at']) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<?php start_script(); ?>
<script>
(function () {
  const P = TFLViz.palette;
  const act = document.getElementById('ch-activity').getContext('2d');
  new Chart(act, { type: 'line', data: { labels: <?= json_encode(array_keys($weeks)) ?>, datasets: [{ label: 'Conversations', data: <?= json_encode(array_values($weeks)) ?>, fill: true, tension: .4, borderColor: '#1F51C6', borderWidth: 3, pointRadius: 3, pointBackgroundColor: '#EC8F10', backgroundColor: TFLViz.gradient(act, 'rgba(31,81,198,.35)', 'rgba(31,81,198,0)') }] }, options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } } } });
  new Chart(document.getElementById('ch-pillar'), { type: 'bar', data: { labels: <?= json_encode(array_map(fn($b) => $b['p']['name'], $byPillar)) ?>, datasets: [{ label: 'Open pipeline', data: <?= json_encode(array_map(fn($b) => $b['value'], $byPillar)) ?>, backgroundColor: <?= json_encode(array_map(fn($b) => $b['p']['color'], $byPillar)) ?>, borderRadius: 8, borderSkipped: false }] }, options: { indexAxis: 'y', plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => '₹' + Number(c.raw).toLocaleString('en-IN') } } }, scales: { x: { ticks: { callback: (v) => v >= 1e5 ? '₹' + (v / 1e5) + 'L' : '₹' + v } }, y: { grid: { display: false } } } } });
  new Chart(document.getElementById('ch-warm'), { type: 'doughnut', data: { labels: <?= json_encode(array_keys($warm)) ?>, datasets: [{ data: <?= json_encode(array_values($warm)) ?>, backgroundColor: ['#E11D48', '#EC8F10', '#0284C7', '#94A3B8'], borderWidth: 0, hoverOffset: 8 }] }, options: { cutout: '68%', plugins: { legend: { position: 'right' } } } });
  new Chart(document.getElementById('ch-funnel'), { type: 'bar', data: { labels: <?= json_encode(array_keys($stages)) ?>, datasets: [{ data: <?= json_encode(array_values($stages)) ?>, backgroundColor: <?= json_encode(array_column(opp_stages(), 1)) ?>, borderRadius: 7 }] }, options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } } } });
})();
</script>
<?php end_script(); ?>
<?php start_script(); ?><script>
(function () {
  const root = document.getElementById('today'); if (!root) return;
  const sum = document.getElementById('today-sum'), bar = document.getElementById('today-bar'), list = document.getElementById('today-list'), empty = document.getElementById('today-empty');
  let done = +root.dataset.done, total = +root.dataset.total;
  const refresh = () => { sum.textContent = done + ' of ' + total + ' done'; bar.style.width = (total ? Math.round(100 * done / total) : 100) + '%'; if (!list.querySelector('.today-row')) empty.style.display = ''; };
  root.addEventListener('click', async (e) => {
    const b = e.target.closest('button[data-act]'); if (!b) return;
    const row = b.closest('.today-row'); const key = row.dataset.key; b.disabled = true;
    try {
      if (b.dataset.act === 'done') await TFL.post(b.dataset.url); else await TFL.post('/api/alerts/action', { key, action: b.dataset.act, days: b.dataset.days || 1 });
      if (row.dataset.open === '1') { if (b.dataset.act === 'done') done++; else total--; }
      row.classList.add('gone'); setTimeout(() => { row.remove(); refresh(); }, 220);
      TFL.toast('<div class="t-title">' + (b.dataset.act === 'done' ? 'Done ✓' : b.dataset.act === 'snooze' ? 'Snoozed' : 'Got it') + '</div>', 'success', 1800);
      if (window.TFL.refreshAlerts) TFL.refreshAlerts();
    } catch (err) { b.disabled = false; TFL.toast(String(err.message || err), 'error'); }
  });
})();
</script><?php end_script(); ?>
