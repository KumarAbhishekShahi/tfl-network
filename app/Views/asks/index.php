<div class="page-head"><div><h1>Asks</h1><p class="sub">What The Final Leap needs right now — matched to the people most likely to help.</p></div>
  <div class="actions"><a class="btn" href="/match"><?= icon('sparkles') ?>Free search</a><button class="btn btn-primary" data-modal="m-ask"><?= icon('megaphone') ?>New ask</button></div></div>
<?php if (!$asks): ?><div class="card"><?= empty_state('search', 'No asks yet', 'Write down what you need — faculty, pilot sites, intros, a designer — and see who in your network fits.', '<button class="btn btn-primary btn-sm" data-modal="m-ask">New ask</button>') ?></div>
<?php else: ?><div class="grid g-2">
  <?php foreach ($asks as $a): $p = pillar_by_id($a['pillar_id']); [$dl, $dc] = due_label($a['needed_by']); ?>
    <div class="card hover reveal" style="border-top:4px solid <?= e($p['color'] ?? '#1F51C6') ?>">
      <div class="row"><?= pillar_chip($p) ?><span class="spacer"></span><?php if ($a['status'] !== 'open'): ?><span class="badge badge-ok"><?= e($a['status']) ?></span><?php elseif ($a['needed_by']): ?><span class="badge badge-<?= $dc ?>"><?= icon('clock') ?> <?= e($dl) ?></span><?php endif; ?></div>
      <h3 class="mt-s"><a href="/asks/<?= (int)$a['id'] ?>" style="color:var(--text)"><?= e($a['title']) ?></a></h3>
      <?php if ($a['details']): ?><p class="small muted"><?= e(excerpt($a['details'], 140)) ?></p><?php endif; ?>
      <?php if ($a['top']): ?><div class="small" style="font-weight:700;color:var(--amber-600);text-transform:uppercase;letter-spacing:.06em;font-size:.7rem">Best matches</div>
        <?php foreach ($a['top'] as $i => $m): ?><div class="list-item"><span class="rank r<?= $i + 1 ?>"><?= $i + 1 ?></span><a class="person-line grow" href="/people/<?= (int)$m['id'] ?>"><?= avatar($m, 'sm') ?><div class="meta"><b><?= e(full_name($m)) ?></b><span><?= e(implode(', ', array_slice($m['matched_on'], 0, 4))) ?: e($m['role']) ?></span></div></a></div><?php endforeach; ?>
      <?php elseif ($a['status'] === 'open'): ?><p class="small muted">No matches yet — add keywords or tag people with this pillar.</p><?php endif; ?>
      <div class="row mt-s small muted"><?= icon('users') ?><?= (int)$a['shortlisted'] ?> shortlisted · <?= (int)$a['yes_count'] ?> said yes<span class="spacer"></span><a class="btn btn-sm" href="/asks/<?= (int)$a['id'] ?>">Work this ask →</a></div>
    </div>
  <?php endforeach; ?>
</div><?php endif; ?>
