<?php $m = \App\Services\Mailer::config(); $hasPass = (string) setting('mail_pass', '') !== ''; $cron = '*/10 * * * * /usr/local/bin/php ' . APP_ROOT . '/tools/send-due.php >/dev/null 2>&1'; ?>
<div class="card reveal" id="email" style="grid-column:1/-1"><div class="card-head"><span class="ico-bubble violet"><?= icon('mail') ?></span><h2>Email</h2><span class="spacer"></span><a class="link-more" href="/outbox">Outbox</a></div>
  <p class="small muted">Send a daily "Today" digest to yourself, reminder emails to people before a meeting, and your own follow-ups — automatically, even when you are not logged in.</p>
  <form method="post" action="/settings/email" class="form-grid"><?= csrf_field() ?>
    <label>Delivery<select name="transport"><option value="log" <?= selected('log', $m['transport']) ?>>Log only (testing — nothing leaves the server)</option><option value="smtp" <?= selected('smtp', $m['transport']) ?>>SMTP (recommended on cPanel)</option><option value="mail" <?= selected('mail', $m['transport']) ?>>PHP mail()</option></select></label>
    <label>From address <span class="hint">use a mailbox on your domain</span><input type="email" name="from_email" value="<?= e($m['from_email']) ?>" placeholder="you@thefinalleap.top"></label>
    <label>From name<input name="from_name" value="<?= e($m['from_name']) ?>" placeholder="Kumar Abhishek Shahi"></label>
    <label>SMTP host<input name="host" value="<?= e($m['host']) ?>" placeholder="mail.thefinalleap.top"></label>
    <label>Port<input type="number" name="port" value="<?= (int)$m['port'] ?>"></label>
    <label>Security<select name="security"><option value="tls" <?= selected('tls', $m['security']) ?>>STARTTLS (587)</option><option value="ssl" <?= selected('ssl', $m['security']) ?>>SSL/TLS (465)</option><option value="none" <?= selected('none', $m['security']) ?>>None (local test servers only)</option></select></label>
    <label>SMTP username<input name="user" value="<?= e($m['user']) ?>" autocomplete="off"></label>
    <label>SMTP password <span class="hint"><?= $hasPass ? 'saved (encrypted) — leave blank to keep' : 'not set' ?></span><input type="password" name="pass" autocomplete="new-password"></label>
    <label class="check-row"><input type="checkbox" name="digest_on" <?= checked($m['digest_on']) ?>> Email me a daily "Today" digest</label>
    <label>Digest time (hour, 0–23)<input type="number" name="digest_hour" min="0" max="23" value="<?= (int)$m['digest_hour'] ?>"></label>
    <label>Max emails to people per day<input type="number" name="daily_cap" min="1" max="500" value="<?= (int)$m['daily_cap'] ?>"></label>
    <?php if ($hasPass): ?><label class="check-row"><input type="checkbox" name="clear_pass"> Remove the saved password</label><?php endif; ?>
    <div class="btn-group span-2"><button class="btn btn-primary"><?= icon('save') ?>Save email settings</button></div>
  </form>
  <div class="btn-group mt-s">
    <form method="post" action="/settings/email/test"><?= csrf_field() ?><button class="btn"><?= icon('send') ?>Send test email to me</button></form>
    <form method="post" action="/settings/email/run"><?= csrf_field() ?><button class="btn"><?= icon('play') ?>Run the sender now</button></form>
  </div>
  <div class="help-box blue mt"><h3><?= icon('clock') ?>Make it automatic (cPanel → Cron Jobs)</h3>
    <p class="small">Add this cron job (every 10 minutes). It queues the digest and reminders and sends anything due:</p>
    <pre style="white-space:pre-wrap;word-break:break-all;margin:6px 0"><code><?= e($cron) ?></code></pre>
    <p class="tiny muted">If your host's PHP path differs, use the one shown in cPanel → MultiPHP. Docker: the <code>scheduler</code> service does this for you.</p></div>
</div>
