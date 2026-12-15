<?php
declare(strict_types=1);
/**
 * One-time installer: writes config/config.php, creates tables, seeds pillars, creates the owner account.
 * Locks itself once config exists. Delete this file after install for extra safety.
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\{DB, Csrf};

$locked = is_file(CONFIG_FILE);
$errors = []; $done = false;

if (!$locked && $_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::check();
    $db = ['host' => trim($_POST['db_host'] ?? 'localhost'), 'port' => (int)($_POST['db_port'] ?? 3306), 'name' => trim($_POST['db_name'] ?? ''), 'user' => trim($_POST['db_user'] ?? ''), 'pass' => (string)($_POST['db_pass'] ?? '')];
    $name = trim($_POST['name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? '')); $pw = (string)($_POST['password'] ?? '');
    $base = rtrim(trim($_POST['base_url'] ?? ''), '/');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
    if (strlen($pw) < 10) $errors[] = 'Password must be at least 10 characters.';
    if ($name === '') $errors[] = 'Enter your name.';
    if (!$errors) {
        try {
            $pdo = DB::connect($db);
            foreach (['schema.sql', 'seed.sql'] as $f) {
                $sql = (string) file_get_contents(APP_ROOT . '/database/' . $f);
                foreach (preg_split('/;\s*\n/', $sql) as $stmt) {
                    $stmt = trim(preg_replace('/^\s*--.*$/m', '', $stmt));
                    if ($stmt !== '') $pdo->exec($stmt);
                }
            }
            if ((int) DB::val('SELECT COUNT(*) FROM users') === 0) {
                DB::insert('users', ['name' => $name, 'email' => $email, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT)]);
            }
            $cfg = "<?php\nreturn " . var_export([
                'app_name' => 'TFL Connect', 'base_url' => $base ?: 'https://connect.thefinalleap.top', 'timezone' => 'Asia/Kolkata', 'currency' => '₹',
                'db' => $db, 'debug' => false,
            ], true) . ";\n";
            if (@file_put_contents(CONFIG_FILE, $cfg) === false) throw new RuntimeException('Could not write config/config.php — make the config folder writable (755) and retry.');
            @chmod(CONFIG_FILE, 0640);
            $done = true;
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }
}
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Install · TFL Connect</title><link rel="stylesheet" href="/assets/css/app.css"><link rel="icon" href="/assets/img/logo.svg"></head>
<body class="auth-body">
<div class="auth-wrap"><div class="auth-card">
  <div class="auth-brand"><img src="/assets/img/logo.svg" alt="" width="44" height="44"><div><b>TFL Connect</b><span>Installer</span></div></div>
  <?php if ($locked && !$done): ?>
    <h1>Already installed</h1><p class="muted">Configuration exists, so the installer is locked. You can delete <code>public/install.php</code>.</p>
    <a class="btn btn-primary btn-block" href="/login">Go to sign in</a>
  <?php elseif ($done): ?>
    <h1>You're all set 🎉</h1><p class="muted">Tables created, pillars seeded and your owner account is ready. For extra safety, delete <code>public/install.php</code> now.</p>
    <a class="btn btn-primary btn-block" href="/login">Sign in</a>
  <?php else: ?>
    <h1>Set up your network hub</h1><p class="muted">Create a MySQL database + user in cPanel first, then fill this in.</p>
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" class="form-grid">
      <?= csrf_field() ?>
      <fieldset class="span-2"><legend>Database</legend>
        <div class="form-grid">
        <label>Host<input name="db_host" value="<?= e($_POST['db_host'] ?? 'localhost') ?>" required></label>
        <label>Port<input name="db_port" type="number" value="<?= e($_POST['db_port'] ?? '3306') ?>"></label>
        <label>Database name<input name="db_name" value="<?= e($_POST['db_name'] ?? '') ?>" required placeholder="cpaneluser_tflnet"></label>
        <label>Database user<input name="db_user" value="<?= e($_POST['db_user'] ?? '') ?>" required></label>
        <label class="span-2">Database password<input name="db_pass" type="password"></label>
        </div>
      </fieldset>
      <fieldset class="span-2"><legend>Your owner account</legend>
        <div class="form-grid">
        <label>Your name<input name="name" value="<?= e($_POST['name'] ?? '') ?>" required></label>
        <label>Email<input name="email" type="email" value="<?= e($_POST['email'] ?? '') ?>" required></label>
        <label class="span-2">Password (10+ chars)<input name="password" type="password" minlength="10" required></label>
        <label class="span-2">Site URL<input name="base_url" value="<?= e($_POST['base_url'] ?? 'https://connect.thefinalleap.top') ?>"></label>
        </div>
      </fieldset>
      <button class="btn btn-primary btn-block span-2">Install</button>
    </form>
  <?php endif; ?>
</div></div>
</body></html>
