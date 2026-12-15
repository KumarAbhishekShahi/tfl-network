<?php
need('mermaid.min.js');
$st = referral_statuses();
$counts = array_fill_keys(array_keys($st), 0);
foreach ($rows as $r) $counts[$r['status']]++;
$mm = fn($s) => str_replace(['"', '<', '>', '#'], ['＂', '‹', '›', '＃'], (string)$s);
$g = ['flowchart LR', '  ME(("You")):::me'];
$seen = [];
foreach (array_slice($rows, 0, 40) as $k => $r) {
    $a = 'A' . $r['referrer_id'];
    if (!isset($seen[$a])) { $g[] = '  ' . $a . '["' . $mm($r['a_first'] . ' ' . $r['a_last']) . '"]:::p'; $g[] = '  ME --- ' . $a; $seen[$a] = 1; }
    $b = $r['referred_id'] ? 'A' . $r['referred_id'] : 'N' . $r['id'];
    $nm = $r['referred_id'] ? $r['b_first'] . ' ' . $r['b_last'] : ($r['referred_name'] ?: 'Someone');
    if (!isset($seen[$b])) { $g[] = '  ' . $b . '["' . $mm($nm) . '"]:::' . $r['status']; $seen[$b] = 1; }
    $g[] = "  $a " . ($r['status'] === 'requested' || $r['status'] === 'stalled' ? '-.->' : '-->') . '|' . $mm($st[$r['status']][0]) . "| $b";
}
foreach (['me' => '#EC8F10,stroke:#C9760A,color:#fff', 'p' => '#EEF3FF,stroke:#1F51C6,color:#0F172A', 'requested' => '#F1F5F9,stroke:#94A3B8,color:#334155', 'made' => '#E0F2FE,stroke:#0284C7,color:#075985',
          'met' => '#F2ECFE,stroke:#7C3AED,color:#5B21B6', 'converted' => '#D9F6EA,stroke:#059669,color:#065F46', 'stalled' => '#FFF1F3,stroke:#E11D48,color:#9F1239'] as $c => $sty) $g[] = "  classDef $c fill:$sty";
?>
<div class="page-head"><div><h1>Referrals &amp; intros</h1><p class="sub">When someone shares a contact, follow it from request to converted.</p></div>
  <div class="actions"><button class="btn btn-primary" data-modal="m-ref"><?= icon('git-fork') ?>Track a referral</button></div></div>

<div class="card diagram-card mb reveal">
  <div class="card-head"><span class="ico-bubble violet"><?= icon('workflow') ?></span><h2>Intro pipeline</h2></div>
  <div class="grid" style="grid-template-columns:repeat(5,minmax(0,1fr));gap:10px">
    <?php foreach ($st as $k => [$l, $col]): ?>
      <div style="border-radius:14px;padding:14px;background:color-mix(in srgb,<?= $col ?> 10%,var(--surface));border:1px solid color-mix(in srgb,<?= $col ?> 25%,transparent);text-align:center">
        <div style="font-size:1.6rem;font-weight:800;color:<?= $col ?>"><?= $counts[$k] ?></div><div class="small" style="font-weight:700"><?= e($l) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
  <pre class="mermaid mt" style="font-size:12px">flowchart LR
  R[Requested]:::requested --> M[Intro made]:::made --> T[Met]:::met --> C[Converted]:::converted
  M -.-> S[Stalled]:::stalled
  T -.-> S
  S -. nudge .-> M
  classDef requested fill:#F1F5F9,stroke:#94A3B8
  classDef made fill:#E0F2FE,stroke:#0284C7
  classDef met fill:#F2ECFE,stroke:#7C3AED
  classDef converted fill:#D9F6EA,stroke:#059669
  classDef stalled fill:#FFF1F3,stroke:#E11D48</pre>
</div>

<div class="grid g-main">
  <div class="card flush">
    <?php if (!$rows): ?><div style="padding:20px"><?= empty_state('people', 'No referrals yet', 'Track every contact someone shares with you — and every intro you ask for.', '<button class="btn btn-primary btn-sm" data-modal="m-ref">Track a referral</button>') ?></div>
    <?php else: ?><div class="table-wrap"><table class="table"><thead><tr><th>From</th><th></th><th>To</th><th>Purpose</th><th>Status</th><th></th></tr></thead><tbody>
      <?php foreach ($rows as $r): ?><tr>
        <td><a class="person-line" href="/people/<?= (int)$r['referrer_id'] ?>"><?= avatar(['first_name' => $r['a_first'], 'last_name' => $r['a_last'], 'photo' => $r['a_photo']], 'sm') ?><div class="meta"><b><?= e($r['a_first'] . ' ' . $r['a_last']) ?></b></div></a></td>
        <td class="muted"><?= icon('arrow-right') ?></td>
        <td><?php if ($r['referred_id']): ?><a class="person-line" href="/people/<?= (int)$r['referred_id'] ?>"><?= avatar(['first_name' => $r['b_first'], 'last_name' => $r['b_last'], 'photo' => $r['b_photo']], 'sm') ?><div class="meta"><b><?= e($r['b_first'] . ' ' . $r['b_last']) ?></b></div></a>
          <?php else: ?><div class="row"><span class="avatar avatar-sm" style="background:var(--grad-amber)"><?= e(initials((string)$r['referred_name'])) ?></span><div><b><?= e($r['referred_name']) ?></b><br><a class="tiny" href="/people/new?<?= e(http_build_query(['referred_by' => $r['referrer_id'], 'first_name' => explode(' ', (string)$r['referred_name'])[0], 'last_name' => explode(' ', (string)$r['referred_name'], 2)[1] ?? '', 'referral_id' => $r['id']])) ?>">+ create profile</a></div></div><?php endif; ?></td>
        <td class="small"><?= e($r['purpose']) ?> <?= pillar_chip(pillar_by_id($r['pillar_id'])) ?></td>
        <td><select class="js-status" data-url="/api/referrals/<?= (int)$r['id'] ?>/status" style="width:auto;padding:5px 8px"><?php foreach ($st as $k => [$l]): ?><option value="<?= $k ?>" <?= selected($k, $r['status']) ?>><?= e($l) ?></option><?php endforeach; ?></select></td>
        <td><form method="post" action="/referrals/<?= (int)$r['id'] ?>/delete" data-confirm="Delete this referral?"><?= csrf_field() ?><button class="btn btn-xs btn-ghost"><?= icon('x') ?></button></form></td>
      </tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
  </div>
  <div class="stack">
    <div class="card"><div class="card-head"><span class="ico-bubble amber"><?= icon('trophy') ?></span><h3>Top connectors</h3></div>
      <?php if (!$top): ?><p class="muted small">Your super-connectors will show here.</p><?php endif; ?>
      <?php foreach ($top as $i => $t): ?><div class="list-item"><span class="rank r<?= $i + 1 ?>"><?= $i + 1 ?></span><a class="person-line grow" href="/people/<?= (int)$t['id'] ?>"><?= avatar($t, 'sm') ?><div class="meta"><b><?= e(full_name($t)) ?></b><span><?= (int)$t['n'] ?> intros · <?= (int)$t['conv'] ?> converted</span></div></a></div><?php endforeach; ?>
    </div>
    <?php if ($rows): ?><div class="card diagram-card"><div class="card-head"><span class="ico-bubble"><?= icon('share-2') ?></span><h3>Who introduced whom</h3></div><pre class="mermaid"><?= e(implode("\n", $g)) ?></pre></div><?php endif; ?>
  </div>
</div>
