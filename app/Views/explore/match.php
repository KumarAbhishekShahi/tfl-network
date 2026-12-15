<?php $max = max(1, $results[0]['match_score'] ?? 1); ?>
<section class="hero match-hero reveal mb">
  <span class="chip" style="background:rgba(255,255,255,.14);color:#fff"><?= icon('sparkles') ?>Matching engine</span>
  <h1 style="margin-top:12px">Who in my network can help with…</h1>
  <p style="margin:0 auto">Searches expertise, “how they can help”, roles, tags and pillars, then ranks by fit × warmth × closeness.</p>
  <form method="get">
    <input name="q" value="<?= e($q) ?>" placeholder="e.g. AI governance in banking, motion design, CTO intros" autofocus>
    <select name="pillar"><option value="">Any pillar</option><?php foreach (pillars() as $p): ?><option value="<?= $p['id'] ?>" <?= selected($p['id'], $pillar) ?>><?= e($p['name']) ?></option><?php endforeach; ?></select>
    <button class="btn btn-amber" style="padding:12px 20px"><?= icon('search') ?>Find people</button>
  </form>
  <div class="suggest"><?php foreach (['faculty', 'pilot', 'banking', 'investor', 'design', 'devex', 'cto', 'media'] as $s): ?><a href="/match?q=<?= urlencode($s) ?>"><?= e($s) ?></a><?php endforeach; ?></div>
</section>
<?php if ($q !== '' || $pillar): ?>
  <?php if (!$results): ?><div class="card"><?= empty_state('search', 'No one matches yet', 'Fill in expertise and “how they can help” on profiles — the richer the profiles, the better the matches.', '<a class="btn btn-primary btn-sm" href="/people">Enrich profiles</a>') ?></div>
  <?php else: ?>
    <div class="row mb"><h2 style="margin:0"><?= count($results) ?> people can help</h2><span class="spacer"></span><button class="btn btn-sm" data-modal="m-ask" data-set-title="<?= e($q) ?>" <?= $pillar ? 'data-set-pillar-id="' . (int)$pillar . '"' : '' ?>><?= icon('megaphone') ?>Save as an ask</button></div>
    <div class="grid g-auto">
      <?php foreach ($results as $i => $m): $pct = (int) round(100 * $m['match_score'] / $max); ?>
        <div class="card hover person-card reveal">
          <div class="pc-cover" style="background:<?= avatar_gradient(full_name($m)) ?>"><span class="rank r<?= $i + 1 ?>" style="position:absolute;right:12px;top:12px;z-index:1"><?= $i + 1 ?></span></div>
          <div class="pc-body">
            <div class="row" style="align-items:flex-end;justify-content:space-between"><a href="/people/<?= (int)$m['id'] ?>"><?= avatar($m, 'lg') ?></a><div class="score-ring" style="--v:<?= $pct ?>"><b><?= $pct ?></b></div></div>
            <div><h3><a href="/people/<?= (int)$m['id'] ?>"><?= e(full_name($m)) ?></a></h3><div class="role"><?= e(trim(($m['role'] ?? '') . ($m['org_name'] ? ' · ' . $m['org_name'] : ''))) ?></div></div>
            <?php if ($m['how_they_help']): ?><div class="helps"><b>Can help with</b><?= e(excerpt($m['how_they_help'], 120)) ?></div><?php endif; ?>
            <?php if ($m['matched_on']): ?><div class="chips"><?php foreach (array_slice($m['matched_on'], 0, 5) as $t): ?><mark class="tiny"><?= e($t) ?></mark><?php endforeach; ?></div><?php endif; ?>
            <div class="pc-foot"><?= \App\Services\Warmth::badge($m) ?><span class="spacer"></span><button class="btn btn-xs btn-amber" data-modal="m-log" data-set-contact-id="<?= (int)$m['id'] ?>"><?= icon('send') ?>Reach out</button></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php else: ?>
  <div class="grid g-3">
    <?php foreach ([['search', 'Describe the need', 'Type a skill, industry, role or outcome — “AI governance”, “pilot site”, “investor intros”.'], ['scale', 'We rank by fit', 'Expertise and “how they can help” weigh most, then roles, tags and pillar.'], ['thermometer', '…and by warmth', 'Warm, close relationships rise to the top — they are most likely to say yes.']] as [$i, $t, $d]): ?>
      <div class="card reveal"><span class="ico-bubble amber"><?= icon($i) ?></span><h3 class="mt-s"><?= $t ?></h3><p class="muted small" style="margin:0"><?= $d ?></p></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
