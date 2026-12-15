<?php /** Hub form fields. Expects $hub (array|null) and $parents (list of top-level hubs). */
$hub = $hub ?? null; $v = fn($k, $d = '') => e($hub[$k] ?? $d); ?>
<div class="form-grid">
  <label>Name<input name="name" required maxlength="80" value="<?= $v('name') ?>" placeholder="e.g. Consulting"></label>
  <label>Colour<input type="color" name="color" value="<?= $v('color', '#1F51C6') ?>"></label>
  <label>Icon<select name="icon"><?php foreach (hub_icons() as $i): ?><option <?= selected($i, $hub['icon'] ?? 'sparkles') ?>><?= e($i) ?></option><?php endforeach; ?></select></label>
  <label>Part of<select name="parent_id"><option value="">— top-level hub —</option><?php foreach ($parents as $pp): ?><option value="<?= (int)$pp['id'] ?>" <?= selected($pp['id'], $hub['parent_id'] ?? '') ?>><?= e($pp['name']) ?></option><?php endforeach; ?></select></label>
  <label class="span-2">Site address <span class="muted small">(optional — e.g. thefinalleap.top)</span><input name="subdomain" value="<?= $v('subdomain') ?>" placeholder="thefinalleap.top"></label>
  <label class="span-2">Tagline<input name="tagline" maxlength="255" value="<?= $v('tagline') ?>"></label>
  <label class="span-2">What it's looking for<textarea name="goal"><?= $v('goal') ?></textarea></label>
</div>
