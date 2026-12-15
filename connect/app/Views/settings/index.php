<div class="page-head"><div><h1>Settings</h1><p class="sub">Account, data import/export and demo data.</p></div></div>
<div class="grid g-2">
  <div class="card reveal"><div class="card-head"><span class="ico-bubble"><?= icon('user-cog') ?></span><h2>Your account</h2></div>
    <form method="post" action="/settings/profile" class="form-grid"><?= csrf_field() ?>
      <label>Name<input name="name" value="<?= e($user['name']) ?>"></label><label>Email<input type="email" name="email" value="<?= e($user['email']) ?>"></label>
      <label>New password <span class="hint">leave blank to keep</span><input type="password" name="new_password" minlength="10" autocomplete="new-password"></label>
      <label>Current password *<input type="password" name="current" required autocomplete="current-password"></label>
      <button class="btn btn-primary span-2">Save account</button></form></div>
  <div class="card reveal" id="import"><div class="card-head"><span class="ico-bubble green"><?= icon('upload') ?></span><h2>Import contacts</h2></div>
    <p class="small muted">Upload a CSV from <b>LinkedIn</b> (Settings → Data privacy → Get a copy of your data → Connections), <b>Google Contacts</b> (Export → Google CSV) or any sheet with columns like first_name, last_name, email, phone, company, role, city, linkedin, tags. Duplicates are skipped by email, LinkedIn URL or name.</p>
    <form method="post" action="/settings/import" enctype="multipart/form-data" class="form-grid"><?= csrf_field() ?>
      <label class="span-2">CSV file<input type="file" name="csv" accept=".csv,text/csv" required></label>
      <label class="span-2">Tag everyone imported as <input name="tag" placeholder="e.g. linkedin-2026"></label>
      <button class="btn btn-primary span-2"><?= icon('upload') ?>Import</button></form></div>
  <div class="card reveal"><div class="card-head"><span class="ico-bubble amber"><?= icon('download') ?></span><h2>Export &amp; backup</h2></div>
    <p class="small muted"><?= $counts['people'] ?> people · <?= $counts['conversations'] ?> conversations · <?= $counts['opportunities'] ?> opportunities</p>
    <div class="btn-group"><a class="btn" href="/settings/export/csv"><?= icon('file-spreadsheet') ?>Contacts CSV</a><a class="btn" href="/settings/export/vcf"><?= icon('contact') ?>vCard (phone)</a><a class="btn" href="/settings/export/json"><?= icon('database-backup') ?>Full JSON backup</a></div>
    <p class="tiny muted mt-s">For a complete backup also use cPanel → Backup → MySQL database + the <code>connect/uploads</code> folder.</p></div>
  <?php require __DIR__ . '/_email.php'; ?>
  <div class="card reveal"><div class="card-head"><span class="ico-bubble violet"><?= icon('wand-sparkles') ?></span><h2>Demo data</h2></div>
    <?php if ($demo): ?><p class="small">Demo data is loaded (<?= $demo ?> sample people). Remove it before you go live — your own records are untouched.</p>
      <form method="post" action="/settings/demo" data-confirm="Remove all demo people, deals, projects and asks?"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="btn btn-danger"><?= icon('trash-2') ?>Remove demo data</button></form>
    <?php else: ?><p class="small muted">Load 12 sample people with conversations, follow-ups, deals, intros, projects and asks to explore every screen.</p>
      <form method="post" action="/settings/demo"><?= csrf_field() ?><button class="btn btn-amber"><?= icon('wand-sparkles') ?>Load demo data</button></form><?php endif; ?></div>
  <div class="card reveal span-2" style="grid-column:1/-1"><div class="card-head"><span class="ico-bubble"><?= icon('layers') ?></span><h2>Pillars</h2><span class="spacer"></span><span class="small muted">Add, edit or archive hubs from the Pillars page</span></div>
    <div class="grid g-3"><?php foreach (pillars() as $p): ?><a class="pillar-tile" href="/pillars/<?= e($p['slug']) ?>" style="--pc:<?= e($p['color']) ?>"><span class="ico-bubble"><?= icon($p['icon']) ?></span><div><b><?= e($p['label']) ?></b><span><?= e($p['subdomain'] ?: 'no site address') ?></span></div></a><?php endforeach; ?></div></div>
</div>
