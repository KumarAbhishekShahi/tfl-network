<?php use App\Services\Warmth; $qs = fn(array $o) => '/people?' . http_build_query(array_filter(array_merge(['q' => $f['q'], 'tag' => $f['tag'], 'pillar' => $f['pillar'] ?: null, 'warmth' => $f['warmF'], 'sort' => $f['sort'], 'view' => $view_mode, 'due' => $f['due']], $o))); ?>
<div class="page-head">
  <div><h1>People</h1><p class="sub"><?= (int)$pager['count'] ?> <?= $f['archived'] ? 'archived' : '' ?> people in your network — who they are and how they can help.</p></div>
  <div class="actions">
    <div class="seg"><a href="<?= e($qs(['view' => 'grid'])) ?>" class="btn btn-sm <?= $view_mode === 'grid' ? 'btn-primary' : 'btn-ghost' ?>"><?= icon('layout-grid') ?></a><a href="<?= e($qs(['view' => 'table'])) ?>" class="btn btn-sm <?= $view_mode === 'table' ? 'btn-primary' : 'btn-ghost' ?>"><?= icon('table') ?></a></div>
    <a class="btn" href="/settings#import"><?= icon('upload') ?>Import</a>
    <a class="btn btn-primary" href="/people/new"><?= icon('user-plus') ?>Add person</a>
  </div>
</div>
<form class="filters" method="get">
  <input type="hidden" name="view" value="<?= e($view_mode) ?>">
  <input class="search-in" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Search name, skill, company, city…">
  <select name="pillar" onchange="this.form.submit()"><option value="">All pillars</option><?php foreach (pillars() as $p): ?><option value="<?= $p['id'] ?>" <?= selected($p['id'], $f['pillar']) ?>><?= e($p['name']) ?></option><?php endforeach; ?></select>
  <select name="warmth" onchange="this.form.submit()"><option value="">Any warmth</option><?php foreach (['hot', 'warm', 'cooling', 'cold'] as $w): ?><option value="<?= $w ?>" <?= selected($w, $f['warmF']) ?>><?= ucfirst($w) ?></option><?php endforeach; ?></select>
  <select name="sort" onchange="this.form.submit()"><option value="name" <?= selected('name', $f['sort']) ?>>Sort: Name</option><option value="warmth" <?= selected('warmth', $f['sort']) ?>>Sort: Warmth</option><option value="strength" <?= selected('strength', $f['sort']) ?>>Sort: Closeness</option><option value="recent" <?= selected('recent', $f['sort']) ?>>Sort: Recently contacted</option></select>
  <?php if ($f['tag']): ?><input type="hidden" name="tag" value="<?= e($f['tag']) ?>"><a class="chip chip-tag" href="<?= e($qs(['tag' => null])) ?>"><?= e($f['tag']) ?> ✕</a><?php endif; ?>
  <select name="due" onchange="this.form.submit()"><option value="">Any last touch</option><option value="overdue" <?= selected('overdue', $f['due']) ?>>Overdue to contact</option><option value="never" <?= selected('never', $f['due']) ?>>Never contacted</option></select>
  <button class="btn btn-sm"><?= icon('search') ?>Filter</button>
  <a class="btn btn-sm btn-ghost" href="/people?archived=<?= $f['archived'] ? '0' : '1' ?>"><?= icon('archive') ?><?= $f['archived'] ? 'Active' : 'Archived' ?></a>
</form>
<?php if ($tags): ?><div class="chips mb"><?php foreach ($tags as $t): ?><a class="chip chip-tag" href="<?= e($qs(['tag' => $t['name']])) ?>"><?= e($t['name']) ?> <span class="muted"><?= (int)$t['n'] ?></span></a><?php endforeach; ?></div><?php endif; ?>

<?php if (!$people): ?>
  <div class="card"><?= empty_state('people', $f['q'] || $f['tag'] || $f['pillar'] ? 'No one matches' : 'Start mapping your network', 'Add the people who can open doors for The Final Leap — or import your LinkedIn connections.',
    '<div class="btn-group" style="justify-content:center"><a class="btn btn-primary" href="/people/new">Add person</a><a class="btn" href="/settings#import">Import CSV</a></div>') ?></div>
<?php elseif ($view_mode === 'table'): ?>
  <div class="card flush"><div class="table-wrap"><table class="table">
    <thead><tr><th>Person</th><th>Organisation</th><th>Can help</th><th>Pillars</th><th>Warmth</th><th>Closeness</th><th>Last touch</th><th></th></tr></thead>
    <tbody><?php foreach ($people as $c): $pids = array_filter(explode(',', (string)$c['pillar_ids'])); ?>
      <tr>
        <td><a class="person-line" href="/people/<?= (int)$c['id'] ?>"><?= avatar($c, 'sm') ?><div class="meta"><b><?= e(full_name($c)) ?></b><span><?= e($c['role']) ?></span></div></a></td>
        <td><?= e($c['org_name']) ?></td>
        <td class="small" style="max-width:280px"><?= e(excerpt($c['how_they_help'], 80)) ?></td>
        <td><div class="chips"><?php foreach ($pids as $pid) echo pillar_chip(pillar_by_id($pid)); ?></div></td>
        <td><?= Warmth::badge($c) ?></td>
        <td><?= strength_bars((int)$c['strength']) ?></td>
        <td class="small muted nowrap"><?= time_ago($c['last_contacted_at']) ?></td>
        <td><button class="btn btn-xs" data-modal="m-log" data-set-contact-id="<?= (int)$c['id'] ?>" title="Log conversation"><?= icon('message-square-plus') ?></button></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table></div></div>
<?php else: ?>
  <div class="grid g-auto">
    <?php foreach ($people as $c): $pids = array_filter(explode(',', (string)$c['pillar_ids'])); ?>
      <div class="card hover person-card reveal">
        <div class="pc-cover" style="background:<?= avatar_gradient(full_name($c)) ?>"></div>
        <div class="pc-body">
          <div class="row" style="align-items:flex-end;justify-content:space-between"><a href="/people/<?= (int)$c['id'] ?>"><?= avatar($c, 'lg') ?></a><?= Warmth::badge($c) ?></div>
          <div><h3><a href="/people/<?= (int)$c['id'] ?>"><?= e(full_name($c)) ?></a></h3><div class="role"><?= e(trim(($c['role'] ?? '') . ($c['org_name'] ? ' · ' . $c['org_name'] : ''))) ?></div></div>
          <?php if ($c['how_they_help']): ?><div class="helps"><b>Can help with</b><?= e(excerpt($c['how_they_help'], 110)) ?></div><?php endif; ?>
          <?php if ($pids): ?><div class="chips"><?php foreach ($pids as $pid) echo pillar_chip(pillar_by_id($pid)); ?></div><?php endif; ?>
          <div class="pc-foot"><?= strength_bars((int)$c['strength']) ?><span><?= $c['last_contacted_at'] ? time_ago($c['last_contacted_at']) : 'no contact yet' ?></span><?php if ($c['open_items']): ?><span class="badge badge-warn"><?= (int)$c['open_items'] ?> open</span><?php endif; ?>
            <span class="spacer"></span><button class="btn btn-xs" data-modal="m-log" data-set-contact-id="<?= (int)$c['id'] ?>" title="Log conversation"><?= icon('message-square-plus') ?></button></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php if ($pager['pages'] > 1): ?><nav class="pager" aria-label="Pages">
  <?php if ($pager['page'] > 1): ?><a class="btn btn-sm" href="<?= e($qs(['page' => $pager['page'] - 1])) ?>"><?= icon('chevron-left') ?>Previous</a><?php endif; ?>
  <span class="small muted">Showing <?= ($pager['page'] - 1) * $pager['per'] + 1 ?>–<?= min($pager['count'], $pager['page'] * $pager['per']) ?> of <?= (int)$pager['count'] ?> · page <?= (int)$pager['page'] ?>/<?= (int)$pager['pages'] ?></span>
  <?php if ($pager['page'] < $pager['pages']): ?><a class="btn btn-sm" href="<?= e($qs(['page' => $pager['page'] + 1])) ?>">Next<?= icon('chevron-right') ?></a><?php endif; ?>
</nav><?php endif; ?>
