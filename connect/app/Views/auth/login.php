<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Sign in · TFL Connect</title><link rel="icon" href="/assets/img/logo.svg"><meta name="theme-color" content="#0B1640">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>"><link rel="manifest" href="/manifest.json">
<script>try{var t=localStorage.getItem('tfl-theme');if(t)document.documentElement.dataset.theme=t;}catch(e){}</script></head>
<body>
<div class="auth-split">
  <section class="auth-art">
    <div class="auth-brand" style="color:#fff;position:relative"><img src="/assets/img/logo.svg" width="44" height="44" alt=""><div><b>TFL Connect</b><span style="color:#B9C8F5">The Final Leap · network hub</span></div></div>
    <img class="art" src="/assets/img/illustrations/network.svg" alt="Illustration of a connected network">
    <div>
      <h2>Your network is your leap.</h2>
      <p>Know who can help, what you owe, what they owe — and never miss a follow-up across every Final Leap pillar.</p>
      <div class="pillar-orbit">
        <?php foreach (pillars() as $p): ?><span style="--pc:<?= e($p['color']) ?>"><i></i><?= e($p['name']) ?></span><?php endforeach; ?>
      </div>
    </div>
  </section>
  <section class="auth-wrap">
    <div class="auth-card">
      <div class="auth-brand"><img src="/assets/img/logo.svg" width="44" height="44" alt=""><div><b>Welcome back</b><span>connect.thefinalleap.top</span></div></div>
      <h1>Sign in</h1>
      <p class="muted">Private workspace — owner access only.</p>
      <?php foreach (flashes() as $f): ?><div class="alert alert-<?= $f['type'] === 'error' ? 'error' : 'success' ?>"><?= e($f['msg']) ?></div><?php endforeach; ?>
      <form method="post" action="/login">
        <?= csrf_field() ?>
        <label>Email<input type="email" name="email" required autofocus autocomplete="username"></label>
        <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
        <button class="btn btn-primary btn-block" style="padding:12px">Sign in →</button>
      </form>
    </div>
  </section>
</div>
</body></html>
