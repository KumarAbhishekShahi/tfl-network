<?php need('chart.umd.min.js'); $types = interaction_types(); ?>
<div class="page-head"><div><h1>Conversations</h1><p class="sub">Every call, coffee and message — with outcomes.</p></div>
  <div class="actions"><button class="btn btn-amber" data-modal="m-log"><?= icon('message-square-plus') ?>Log conversation</button></div></div>
<div class="grid g-main">
  <div>
    <form class="filters" method="get">
      <select name="type" onchange="this.form.submit()"><option value="">All channels</option><?php foreach ($types as $k => [$l]): ?><option value="<?= $k ?>" <?= selected($k, $f['type']) ?>><?= e($l) ?></option><?php endforeach; ?></select>
      <select name="pillar" onchange="this.form.submit()"><option value="">All pillars</option><?php foreach (pillars() as $p): ?><option value="<?= $p['id'] ?>" <?= selected($p['id'], $f['pillar']) ?>><?= e($p['name']) ?></option><?php endforeach; ?></select>
    </form>
    <div class="card">
      <?php if (!$rows): ?><?= empty_state('inbox', 'No conversations logged', 'Use “Log conversation” after every call — it takes 30 seconds and powers your reminders.') ?>
      <?php else: ?><div class="timeline"><?php $day = ''; foreach ($rows as $i): [$tl, $ti] = $types[$i['type']] ?? ['Other', 'sticky-note']; $d = date('l, d M Y', strtotime($i['occurred_at'])); ?>
        <?php if ($d !== $day): $day = $d; ?><div class="small muted" style="font-weight:800;margin:4px 0 10px -6px;text-transform:uppercase;letter-spacing:.06em"><?= e($d) ?></div><?php endif; ?>
        <div class="tl-item"><span class="tl-dot"><?= icon($ti) ?></span><div class="tl-card">
          <div class="tl-meta"><a class="person-line" href="/people/<?= (int)$i['contact_id'] ?>"><?= avatar($i, 'xs') ?><b style="display:inline"><?= e(full_name($i)) ?></b></a><span>· <?= e($tl) ?> · <?= date('g:i A', strtotime($i['occurred_at'])) ?></span><span class="sent"><?= sentiment_emoji((int)$i['sentiment']) ?></span><?= pillar_chip(pillar_by_id($i['pillar_id'])) ?></div>
          <div style="white-space:pre-line"><?= e($i['summary']) ?></div><?php if ($i['outcome']): ?><div class="tl-outcome"><?= e($i['outcome']) ?></div><?php endif; ?>
        </div></div>
      <?php endforeach; ?></div><?php endif; ?>
    </div>
  </div>
  <div class="stack">
    <div class="card"><div class="card-head"><span class="ico-bubble"><?= icon('pie-chart') ?></span><h3>Channels · 90 days</h3></div><div class="chart-box sm"><canvas id="ch-types"></canvas></div></div>
    <div class="card diagram-card"><div class="card-head"><span class="ico-bubble amber"><?= icon('workflow') ?></span><h3>The 30-second log</h3></div>
      <p class="small muted">One form captures everything that matters after a conversation:</p>
      <div class="steps small"><div class="step"><div><b>Summary &amp; outcome</b><br><span class="muted">What happened, how it felt</span></div></div><div class="step"><div><b>On me / On them</b><br><span class="muted">Promises with due dates</span></div></div><div class="step"><div><b>To share</b><br><span class="muted">Decks, intros, articles</span></div></div><div class="step"><div><b>Next follow-up</b><br><span class="muted">Reminder pops in the app</span></div></div></div></div>
  </div>
</div>
<?php start_script(); ?><script>
new Chart(document.getElementById('ch-types'), { type: 'doughnut', data: { labels: <?= json_encode(array_map(fn($r) => $types[$r['type']][0] ?? $r['type'], $byType)) ?>, datasets: [{ data: <?= json_encode(array_map(fn($r) => (int)$r['n'], $byType)) ?>, backgroundColor: TFLViz.palette, borderWidth: 0 }] }, options: { cutout: '62%', plugins: { legend: { position: 'right' } } } });
</script><?php end_script(); ?>
