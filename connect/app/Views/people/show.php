<?php
use App\Services\Warmth;
need('mermaid.min.js');
$cid = (int)$c['id'];
[$wl, $wc, $wcol] = Warmth::label($warmth);
$wa = preg_replace('/\D+/', '', (string)($c['whatsapp'] ?: $c['phone']));
$onMe = array_filter($commitments, fn($m) => $m['owner'] === 'me');
$onThem = array_filter($commitments, fn($m) => $m['owner'] === 'them');
$openCount = fn($rows) => count(array_filter($rows, fn($r) => ($r['status'] ?? '') === 'open' || ($r['status'] ?? '') === 'scheduled' || ($r['status'] ?? '') === 'pending'));
$mm = fn($s) => str_replace(['"', '<', '>', '#'], ['＂', '‹', '›', '＃'], (string)$s);
// Referral chain diagram
$lines = ['flowchart LR'];
$lines[] = '  ME(("You")):::me';
if ($c['referred_by_id']) {
    $lines[] = '  R["' . $mm($c['ref_first'] . ' ' . $c['ref_last']) . '"]:::p';
    $lines[] = '  ME --> R -->|introduced| C';
} else { $lines[] = '  ME --> C'; }
$lines[] = '  C["' . $mm(full_name($c)) . '"]:::focus';
foreach ($introduced as $k => $p) { $lines[] = '  I' . $k . '["' . $mm(full_name($p)) . '"]:::p'; $lines[] = "  C -->|introduced| I$k"; }
foreach ($referralsOut as $k => $r) {
    if ($r['referred_id'] && in_array((int)$r['referred_id'], array_map('intval', array_column($introduced, 'id')), true)) continue;
    $nm = $r['referred_id'] ? full_name($r) : ($r['referred_name'] ?: 'Someone');
    $st = referral_statuses()[$r['status']][0] ?? $r['status'];
    $lines[] = '  X' . $k . '["' . $mm($nm) . '"]:::' . ($r['status'] === 'converted' ? 'ok' : 'pend');
    $lines[] = "  C -.->|" . $mm($st) . "| X$k";
}
$lines[] = '  classDef me fill:#EC8F10,stroke:#C9760A,color:#fff,font-weight:bold';
$lines[] = '  classDef focus fill:#1F51C6,stroke:#173E9C,color:#fff,font-weight:bold';
$lines[] = '  classDef p fill:#EEF3FF,stroke:#1F51C6,color:#0F172A';
$lines[] = '  classDef ok fill:#D9F6EA,stroke:#059669,color:#065F46';
$lines[] = '  classDef pend fill:#FFF6E8,stroke:#EC8F10,color:#7C4A00,stroke-dasharray:4';
$hasChain = $c['referred_by_id'] || $introduced || $referralsOut;
?>
<section class="profile-hero reveal">
  <div class="cover" style="background:<?= avatar_gradient(full_name($c)) ?>">
    <svg viewBox="0 0 800 140" preserveAspectRatio="none" aria-hidden="true"><defs><radialGradient id="pg"><stop offset="0" stop-color="#fff" stop-opacity=".35"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></radialGradient></defs>
      <circle cx="680" cy="10" r="160" fill="url(#pg)"/><path d="M0 120 C150 60 300 140 450 80 S700 40 800 70 V140 H0Z" fill="#fff" fill-opacity=".10"/><path d="M0 135 C200 90 350 150 520 105 S720 90 800 110 V140 H0Z" fill="#fff" fill-opacity=".12"/>
      <g fill="#fff" fill-opacity=".5"><circle cx="120" cy="40" r="3"/><circle cx="210" cy="70" r="2"/><circle cx="330" cy="30" r="2.5"/><circle cx="520" cy="50" r="2"/></g>
      <g stroke="#fff" stroke-opacity=".3"><line x1="120" y1="40" x2="210" y2="70"/><line x1="210" y1="70" x2="330" y2="30"/></g></svg>
  </div>
  <div class="ph-body">
    <?= avatar($c, 'xl') ?>
    <div class="ph-id">
      <div class="row wrap"><h1><?= e(full_name($c)) ?></h1><?php if ($c['archived']): ?><span class="badge badge-muted">Archived</span><?php endif; ?><?php if ($c['is_demo']): ?><span class="badge badge-info">Demo</span><?php endif; ?></div>
      <div class="muted"><?= e(trim(($c['role'] ?? '') . ($c['org_name'] ? ' @ ' . $c['org_name'] : ''))) ?><?= $c['city'] ? ' · ' . icon('map-pin') . ' ' . e($c['city']) : '' ?></div>
      <div class="chips mt-s"><?php foreach ($pillarIds as $pid) echo pillar_chip(pillar_by_id($pid)); ?><?php foreach ($tags as $t): ?><a class="chip chip-tag" href="/people?tag=<?= urlencode($t) ?>"><?= e($t) ?></a><?php endforeach; ?></div>
      <div class="contact-links">
        <?php if ($c['phone']): ?><a class="btn btn-sm" href="tel:<?= e($c['phone']) ?>"><?= icon('phone') ?>Call</a><?php endif; ?>
        <?php if ($wa): ?><a class="btn btn-sm" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener" style="color:#128C7E"><?= icon('message-circle') ?>WhatsApp</a><?php endif; ?>
        <?php if ($c['email']): ?><a class="btn btn-sm" href="mailto:<?= e($c['email']) ?>"><?= icon('mail') ?>Email</a><?php endif; ?>
        <?php if ($c['linkedin']): ?><a class="btn btn-sm" href="<?= e($c['linkedin']) ?>" target="_blank" rel="noopener" style="color:#0A66C2"><?= icon('linkedin') ?>LinkedIn</a><?php endif; ?>
        <?php if ($c['website']): ?><a class="btn btn-sm" href="<?= e($c['website']) ?>" target="_blank" rel="noopener"><?= icon('globe') ?>Web</a><?php endif; ?>
      </div>
    </div>
    <div class="row" style="gap:18px">
      <div class="gauge" style="--v:<?= $warmth ?>;--gc:<?= $wcol ?>" title="Warmth = recency + frequency + closeness"><div><b><?= $warmth ?></b><span><?= $wl ?></span></div></div>
      <div class="small"><div><b><?= e(strength_label((int)$c['strength'])) ?></b> <?= strength_bars((int)$c['strength']) ?></div><div class="muted">Every <?= (int)$c['cadence_days'] ?> days</div><div class="muted">Last: <?= time_ago($c['last_contacted_at']) ?></div><div class="muted"><?= $freq90 ?> touches / 90d</div></div>
    </div>
  </div>
  <div class="btn-group" style="padding:0 26px 22px">
    <button class="btn btn-amber" data-modal="m-log" data-set-contact-id="<?= $cid ?>"><?= icon('message-square-plus') ?>Log conversation</button>
    <button class="btn" data-modal="m-followup" data-set-contact-id="<?= $cid ?>"><?= icon('calendar-plus') ?>Schedule</button>
    <button class="btn" data-modal="m-commit" data-set-contact-id="<?= $cid ?>"><?= icon('list-plus') ?>Commitment</button>
    <button class="btn" data-modal="m-share" data-set-contact-id="<?= $cid ?>"><?= icon('share') ?>Share</button>
    <?php if (!empty($c['email']) && empty($c['email_optout'])): ?><button class="btn" data-modal="m-email"><?= icon('mail') ?>Email</button><?php endif; ?>
    <button class="btn" data-modal="m-ref" data-set-referrer-id="<?= $cid ?>"><?= icon('git-fork') ?>They referred someone</button>
    <button class="btn" data-modal="m-opp" data-set-source-contact-id="<?= $cid ?>"><?= icon('target') ?>Opportunity</button>
    <span class="spacer"></span>
    <a class="btn btn-ghost" href="/people/<?= $cid ?>/edit"><?= icon('pencil') ?>Edit</a>
    <form method="post" action="/people/<?= $cid ?>/archive"><?= csrf_field() ?><button class="btn btn-ghost"><?= icon('archive') ?><?= $c['archived'] ? 'Unarchive' : 'Archive' ?></button></form>
    <form method="post" action="/people/<?= $cid ?>/delete" data-confirm="Delete <?= e(full_name($c)) ?> and all their history? This cannot be undone."><?= csrf_field() ?><button class="btn btn-ghost btn-danger"><?= icon('trash-2') ?></button></form>
  </div>
</section>

<div class="grid g-side">
  <div class="stack">
    <?php if ($c['how_they_help']): ?><div class="help-box reveal"><h3><?= icon('hand-helping') ?>How they can help</h3><p><?= e($c['how_they_help']) ?></p></div><?php endif; ?>
    <?php if ($c['how_i_help']): ?><div class="help-box blue reveal"><h3><?= icon('gift') ?>How I can help them</h3><p><?= e($c['how_i_help']) ?></p></div><?php endif; ?>
    <div class="card reveal"><h3><?= icon('info') ?> About</h3>
      <dl class="dl mt-s">
        <?php foreach (['What they do' => $c['what_they_do'], 'Expertise' => $c['expertise'], 'How we met' => $c['how_met'], 'Email' => $c['email'], 'Phone' => $c['phone'], 'Birthday' => $c['birthday'] ? fmt_date($c['birthday'], 'd M') : null, 'Notes' => $c['notes']] as $k => $val): if (!$val) continue; ?>
          <dt><?= e($k) ?></dt><dd style="white-space:pre-line"><?= e($val) ?></dd>
        <?php endforeach; ?>
        <?php if ($c['referred_by_id']): ?><dt>Introduced by</dt><dd><a href="/people/<?= (int)$c['referred_by_id'] ?>"><?= e($c['ref_first'] . ' ' . $c['ref_last']) ?></a></dd><?php endif; ?>
        <dt>Added</dt><dd><?= fmt_date($c['created_at']) ?></dd>
      </dl>
    </div>
    <div class="card diagram-card reveal"><div class="card-head"><span class="ico-bubble violet"><?= icon('git-fork') ?></span><h3>Referral chain</h3></div>
      <?php if ($hasChain): ?><pre class="mermaid"><?= e(implode("\n", $lines)) ?></pre>
      <?php else: ?><p class="muted small">No intros yet. When <?= e($c['first_name']) ?> introduces someone, the chain appears here.</p><button class="btn btn-sm" data-modal="m-ref" data-set-referrer-id="<?= $cid ?>"><?= icon('plus') ?>Track an intro</button><?php endif; ?>
    </div>
    <?php if ($colleagues): ?><div class="card reveal"><h3><?= icon('building-2') ?> Also at <a href="/orgs/<?= (int)$c['org_id'] ?>"><?= e($c['org_name']) ?></a></h3>
      <?php foreach ($colleagues as $p): ?><a class="person-line mt-s" href="/people/<?= (int)$p['id'] ?>"><?= avatar($p, 'sm') ?><div class="meta"><b><?= e(full_name($p)) ?></b><span><?= e($p['role']) ?></span></div></a><?php endforeach; ?></div><?php endif; ?>
    <?php if ($projects): ?><div class="card reveal"><h3><?= icon('folder-kanban') ?> Projects</h3>
      <?php foreach ($projects as $p): ?><a class="list-item" href="/projects/<?= (int)$p['id'] ?>"><span class="grow"><b><?= e($p['title']) ?></b><div class="sub"><?= e($p['role'] ?: 'Member') ?></div></span><span class="badge badge-info"><?= e(str_replace('_', ' ', $p['status'])) ?></span></a><?php endforeach; ?></div><?php endif; ?>
  </div>

  <div>
    <div class="tabs" data-tabs>
      <button data-tab="timeline"><?= icon('history') ?>Timeline <span class="n"><?= count($interactions) ?></span></button>
      <button data-tab="commitments"><?= icon('list-checks') ?>On me / On them <span class="n"><?= $openCount($commitments) ?></span></button>
      <button data-tab="followups"><?= icon('calendar-clock') ?>Follow-ups <span class="n"><?= $openCount($followups) ?></span></button>
      <button data-tab="shares"><?= icon('share-2') ?>Shares <span class="n"><?= $openCount($shares) ?></span></button>
      <button data-tab="intros"><?= icon('git-fork') ?>Intros <span class="n"><?= count($referralsOut) ?></span></button>
      <button data-tab="opps"><?= icon('target') ?>Opportunities <span class="n"><?= count($opps) ?></span></button>
    </div>

    <div class="tab-panel card" id="timeline">
      <?php if (!$interactions): ?><?= empty_state('inbox', 'No conversations yet', 'Log your first call, coffee or message — capture promises and the next step in one go.', '<button class="btn btn-primary btn-sm" data-modal="m-log" data-set-contact-id="' . $cid . '">Log conversation</button>') ?>
      <?php else: ?><div class="timeline">
        <?php foreach ($interactions as $i): [$tl, $ti] = interaction_types()[$i['type']] ?? ['Other', 'sticky-note']; ?>
          <div class="tl-item"><span class="tl-dot"><?= icon($ti) ?></span>
            <div class="tl-card">
              <div class="tl-meta"><b style="color:var(--text)"><?= e($tl) ?></b><span><?= fmt_dt($i['occurred_at']) ?></span><span>· <?= time_ago($i['occurred_at']) ?></span><span class="sent"><?= sentiment_emoji((int)$i['sentiment']) ?></span><?= pillar_chip(pillar_by_id($i['pillar_id'])) ?><?php if ($i['opp_title']): ?><a class="chip" href="/opportunities/<?= (int)$i['opportunity_id'] ?>"><?= icon('target') ?><?= e($i['opp_title']) ?></a><?php endif; ?>
                <span class="spacer"></span><form method="post" action="/interactions/<?= (int)$i['id'] ?>/delete" data-confirm="Delete this conversation?"><?= csrf_field() ?><button class="btn btn-xs btn-ghost" title="Delete"><?= icon('trash-2') ?></button></form></div>
              <div style="white-space:pre-line"><?= e($i['summary']) ?></div>
              <?php if ($i['outcome']): ?><div class="tl-outcome"><b>Outcome:</b> <?= e($i['outcome']) ?></div><?php endif; ?>
            </div></div>
        <?php endforeach; ?></div>
      <?php endif; ?>
    </div>

    <div class="tab-panel" id="commitments"><div class="grid g-2">
      <?php foreach ([['On me', $onMe, 'hand', 'amber', 'me'], ['On them', $onThem, 'hourglass', '', 'them']] as [$lbl, $rows, $ic, $tone, $own]): ?>
        <div class="card"><div class="card-head"><span class="ico-bubble <?= $tone ?>"><?= icon($ic) ?></span><h3><?= $lbl ?></h3></div>
          <?php if (!$rows): ?><p class="muted small">Nothing yet.</p><?php endif; ?>
          <?php foreach ($rows as $m): [$dl, $dc] = due_label($m['due_date']); ?>
            <div class="list-item"><input type="checkbox" class="check js-toggle" data-url="/api/commitments/<?= (int)$m['id'] ?>/toggle" <?= checked($m['status'] === 'done') ?> aria-label="Done">
              <div class="grow"><div class="title small <?= $m['status'] === 'done' ? 'done' : '' ?>"><?= e($m['title']) ?></div></div>
              <?php if ($m['status'] === 'open'): ?><span class="badge badge-<?= $dc ?>"><?= e($dl) ?></span><?php endif; ?></div>
          <?php endforeach; ?>
          <form method="post" action="/commitments" class="row mt-s"><?= csrf_field() ?><input type="hidden" name="contact_id" value="<?= $cid ?>"><input type="hidden" name="owner" value="<?= $own ?>"><input name="title" placeholder="Add…" required><input type="date" name="due_date" style="width:150px"><button class="btn btn-sm btn-icon"><?= icon('plus') ?></button></form>
        </div>
      <?php endforeach; ?>
    </div></div>

    <div class="tab-panel card" id="followups">
      <div class="card-head"><span class="spacer"></span><button class="btn btn-sm btn-primary" data-modal="m-followup" data-set-contact-id="<?= $cid ?>"><?= icon('calendar-plus') ?>Schedule</button></div>
      <?php if (!$followups): ?><?= empty_state('calendar', 'No follow-ups', 'Schedule the next touchpoint so it never slips.') ?><?php endif; ?>
      <?php foreach ($followups as $f): $ts = strtotime($f['scheduled_at']); ?>
        <a class="agenda-item" href="/followups/<?= (int)$f['id'] ?>" style="<?= $f['status'] !== 'scheduled' ? 'opacity:.6' : '' ?>">
          <div class="agenda-date <?= $f['status'] === 'scheduled' && $ts < time() ? 'over' : '' ?>"><div class="m"><?= date('M', $ts) ?></div><div class="d"><?= date('d', $ts) ?></div><div class="t"><?= date('g:ia', $ts) ?></div></div>
          <div class="grow"><b><?= e($f['title']) ?></b> <span class="badge badge-<?= $f['status'] === 'scheduled' ? 'info' : 'ok' ?>"><?= e($f['status']) ?></span><div class="small muted"><?= e(ucfirst($f['kind'])) ?><?= $f['location'] ? ' · ' . e($f['location']) : '' ?></div><?php if ($f['agenda']): ?><div class="small"><?= e(excerpt($f['agenda'], 120)) ?></div><?php endif; ?></div>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="tab-panel card" id="shares">
      <?php if (!$shares): ?><p class="muted">Nothing in the share queue. Add decks, articles or intros you plan to send — or things they sent you.</p><?php endif; ?>
      <?php foreach ($shares as $s): ?>
        <div class="list-item"><input type="checkbox" class="check js-toggle" data-url="/api/shares/<?= (int)$s['id'] ?>/toggle" <?= checked($s['status'] === 'done') ?>>
          <span class="ico-bubble <?= $s['direction'] === 'to_them' ? '' : 'green' ?>" style="width:32px;height:32px"><?= icon($s['direction'] === 'to_them' ? 'send' : 'inbox') ?></span>
          <div class="grow"><div class="title small <?= $s['status'] === 'done' ? 'done' : '' ?>"><?= e($s['title']) ?></div><div class="sub"><?= $s['direction'] === 'to_them' ? 'To share with them' : 'They shared with me' ?><?= $s['url'] ? ' · <a href="' . e($s['url']) . '" target="_blank" rel="noopener">link</a>' : '' ?></div></div></div>
      <?php endforeach; ?>
      <button class="btn btn-sm mt-s" data-modal="m-share" data-set-contact-id="<?= $cid ?>"><?= icon('plus') ?>Add to share queue</button>
    </div>

    <div class="tab-panel card" id="intros">
      <?php if (!$referralsOut && !$referredBy): ?><p class="muted">No intros tracked. When <?= e($c['first_name']) ?> shares a contact, log it here to follow it through.</p><?php endif; ?>
      <?php foreach ($referredBy as $r): ?><div class="list-item"><span class="ico-bubble violet"><?= icon('corner-down-right') ?></span><div class="grow">Introduced to you by <a href="/people/<?= (int)$r['referrer_id'] ?>"><?= e(full_name($r)) ?></a><div class="sub"><?= e($r['purpose']) ?></div></div></div><?php endforeach; ?>
      <?php foreach ($referralsOut as $r): [$rl, $rc] = referral_statuses()[$r['status']]; ?>
        <div class="list-item">
          <?= $r['referred_id'] ? avatar($r, 'sm') : '<span class="avatar avatar-sm" style="background:var(--grad-amber)">' . e(initials((string)$r['referred_name'])) . '</span>' ?>
          <div class="grow"><div class="title small"><?= $r['referred_id'] ? '<a href="/people/' . (int)$r['referred_id'] . '">' . e(full_name($r)) . '</a>' : e($r['referred_name']) ?></div><div class="sub"><?= e($r['purpose']) ?></div></div>
          <select class="js-status" data-url="/api/referrals/<?= (int)$r['id'] ?>/status" style="width:auto;padding:5px 8px"><?php foreach (referral_statuses() as $k => [$l]): ?><option value="<?= $k ?>" <?= selected($k, $r['status']) ?>><?= e($l) ?></option><?php endforeach; ?></select>
          <?php if (!$r['referred_id']): ?><a class="btn btn-xs" href="/people/new?<?= e(http_build_query(['referred_by' => $cid, 'first_name' => explode(' ', (string)$r['referred_name'])[0], 'last_name' => explode(' ', (string)$r['referred_name'], 2)[1] ?? '', 'referral_id' => $r['id']])) ?>"><?= icon('user-plus') ?>Create profile</a><?php endif; ?>
        </div>
      <?php endforeach; ?>
      <button class="btn btn-sm mt-s" data-modal="m-ref" data-set-referrer-id="<?= $cid ?>"><?= icon('plus') ?>Track intro</button>
    </div>

    <div class="tab-panel card" id="opps">
      <?php if (!$opps): ?><p class="muted">No opportunities sourced from <?= e($c['first_name']) ?> yet.</p><?php endif; ?>
      <?php foreach ($opps as $o): [$sl, $scol] = opp_stages()[$o['stage']]; ?>
        <a class="list-item" href="/opportunities/<?= (int)$o['id'] ?>" style="color:inherit;text-decoration:none"><span class="ico-bubble red"><?= icon('target') ?></span><div class="grow"><div class="title small"><?= e($o['title']) ?></div><div class="sub"><?= e(opp_types()[$o['type']] ?? '') ?> · <?= money($o['value']) ?> · <?= (int)$o['probability'] ?>%</div></div><span class="stage-pill" style="--sc:<?= $scol ?>"><?= e($sl) ?></span></a>
      <?php endforeach; ?>
      <button class="btn btn-sm mt-s" data-modal="m-opp" data-set-source-contact-id="<?= $cid ?>"><?= icon('plus') ?>Add opportunity</button>
    </div>
  </div>
</div>
<?php if (!empty($c['email']) && empty($c['email_optout'])): require __DIR__ . '/../mail/compose_modal.php'; start_script(); ?><script>
(function () {
  const m = document.getElementById('m-email'); if (!m) return;
  const T = JSON.parse(document.getElementById('em-tpls').textContent);
  document.getElementById('em-tpl').addEventListener('change', (e) => { const t = T[e.target.value]; if (t) { document.getElementById('em-subject').value = t.subject; document.getElementById('em-body').value = t.body; } });
  if (new URLSearchParams(location.search).get('email') === '1') { m.showModal(); history.replaceState(null, '', location.pathname); }
})();
</script><?php end_script(); endif; ?>
