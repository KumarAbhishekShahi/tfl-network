<div class="page-head"><div><h1>Search</h1><p class="sub">Tip: press <kbd>/</kbd> or <kbd>Ctrl K</kbd> anywhere for instant search.</p></div></div>
<form method="get" class="filters"><input class="search-in" name="q" value="<?= e($q) ?>" placeholder="Search everything…" autofocus><button class="btn btn-primary"><?= icon('search') ?>Search</button><?php if ($q): ?><a class="btn" href="/match?q=<?= urlencode($q) ?>"><?= icon('sparkles') ?>Who can help with “<?= e($q) ?>”</a><?php endif; ?></form>
<?php if ($q !== '' && !$r): ?><div class="card"><?= empty_state('search', 'Nothing found', 'Try a different word, or ask who can help.') ?></div><?php endif; ?>
<div class="grid g-2"><?php foreach ($r as $group => $items): ?>
  <div class="card reveal"><h3><?= e($group) ?> <span class="muted">(<?= count($items) ?>)</span></h3>
    <?php foreach ($items as $it): ?><a class="list-item" href="<?= e($it['url']) ?>" style="color:inherit;text-decoration:none"><?= $it['avatar'] ?? '<span class="ico-bubble" style="width:32px;height:32px">' . icon($it['icon'] ?? 'circle') . '</span>' ?><div class="grow"><div class="title small"><?= e($it['label']) ?></div><div class="sub"><?= e($it['sub']) ?></div></div></a><?php endforeach; ?>
  </div>
<?php endforeach; ?></div>
