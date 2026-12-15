<?php
$stages = opp_stages();
$total = array_sum(array_map(fn($r) => in_array($r['stage'], ['won', 'lost', 'parked'], true) ? 0 : (float)$r['value'], $rows));
$weighted = array_sum(array_map(fn($r) => in_array($r['stage'], ['won', 'lost', 'parked'], true) ? 0 : (float)$r['value'] * $r['probability'] / 100, $rows));
$won = array_sum(array_map(fn($r) => $r['stage'] === 'won' ? (float)$r['value'] : 0, $rows));
$closed = count(array_filter($rows, fn($r) => in_array($r['stage'], ['won', 'lost'], true)));
$winRate = $closed ? round(100 * count(array_filter($rows, fn($r) => $r['stage'] === 'won')) / $closed) : 0;
?>
<div class="page-head"><div><h1>Opportunities</h1><p class="sub">Leads, projects, gigs and partnerships your network brings — drag cards between stages.</p></div>
  <div class="actions">
    <form method="get"><select name="pillar" onchange="this.form.submit()" style="width:auto"><option value="">All pillars</option><?php foreach (pillars() as $p): ?><option value="<?= $p['id'] ?>" <?= selected($p['id'], $pillar) ?>><?= e($p['name']) ?></option><?php endforeach; ?></select></form>
    <button class="btn btn-primary" data-modal="m-opp" <?= $pillar ? 'data-set-pillar-id="' . (int)$pillar . '"' : '' ?>><?= icon('plus') ?>New opportunity</button></div></div>
<div class="grid g-4 mb">
  <?php foreach ([['Open pipeline', money($total), 'target', 'red'], ['Weighted', money($weighted), 'scale', 'amber'], ['Won', money($won), 'trophy', 'green'], ['Win rate', $winRate . '%', 'percent', 'violet']] as [$l, $v, $i, $t]): ?>
    <div class="card kpi reveal"><div class="kpi-top"><span class="lbl"><?= $l ?></span><span class="ico-bubble <?= $t ?>"><?= icon($i) ?></span></div><div class="val"><?= $v ?></div></div>
  <?php endforeach; ?>
</div>
<?php if (!$rows): ?><div class="card"><?= empty_state('pipeline', 'Your pipeline is empty', 'Every intro and conversation can turn into an opportunity. Add the first one.', '<button class="btn btn-primary btn-sm" data-modal="m-opp">New opportunity</button>') ?></div><?php endif; ?>
<div class="kanban">
  <?php foreach ($cols as $k => $cards): [$label, $col] = $stages[$k]; ?>
    <div class="k-col" data-stage="<?= $k ?>" data-label="<?= e($label) ?>" style="--sc:<?= $col ?>">
      <div class="k-head"><span class="dot"></span><?= e($label) ?><span class="n"><?= count($cards) ?></span></div>
      <div class="k-sum"><?= money(array_sum(array_column($cards, 'value'))) ?></div>
      <div class="k-cards">
        <?php foreach ($cards as $o): $p = pillar_by_id($o['pillar_id']); ?>
          <div class="k-card" draggable="true" data-id="<?= (int)$o['id'] ?>" data-value="<?= (float)$o['value'] ?>" style="--pc:<?= e($p['color'] ?? '#94A3B8') ?>">
            <a class="kt" href="/opportunities/<?= (int)$o['id'] ?>"><?= e($o['title']) ?></a>
            <div class="row" style="justify-content:space-between"><span class="kv"><?= money($o['value']) ?></span><span class="tiny muted"><?= e(opp_types()[$o['type']] ?? '') ?></span></div>
            <?php if ($o['first_name']): ?><div class="row tiny muted mt-s" style="gap:6px"><?= avatar($o, 'xs') ?>via <?= e(full_name($o)) ?></div><?php endif; ?>
            <?php if ($o['next_step']): [$dl, $dc] = due_label($o['next_step_date']); ?><div class="tiny mt-s"><?= icon('corner-down-right') ?> <?= e(excerpt($o['next_step'], 40)) ?> <?php if ($o['next_step_date']): ?><span class="badge badge-<?= $dc ?>"><?= e($dl) ?></span><?php endif; ?></div><?php endif; ?>
            <div class="prob" title="<?= (int)$o['probability'] ?>% probability"><i style="width:<?= (int)$o['probability'] ?>%"></i></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
