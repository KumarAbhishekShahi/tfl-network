<?php
use App\Core\{Auth, Csrf, DB};
use App\Services\Contacts;
$user = Auth::user();
$path = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';
$is = fn(string $p) => $p === '/' ? $path === '/' : str_starts_with($path, $p);
$nOverdue = (int) DB::val("SELECT COUNT(*) FROM followups WHERE status='scheduled' AND scheduled_at < NOW()");
$nOnMe = (int) DB::val("SELECT COUNT(*) FROM commitments WHERE owner='me' AND status='open' AND due_date <= CURDATE()");
$nAsks = (int) DB::val("SELECT COUNT(*) FROM asks WHERE status='open'");
$nMailFail = (int) DB::val("SELECT COUNT(*) FROM outbox WHERE status = 'failed'");
$contactOpts = Contacts::options();
$nav = [
  'Overview' => [['/', 'layout-dashboard', 'Dashboard'], ['/network', 'share-2', 'Network map'], ['/calendar', 'calendar-days', 'Calendar']],
  'Relationships' => [['/people', 'users', 'People'], ['/orgs', 'building-2', 'Organisations'], ['/interactions', 'messages-square', 'Conversations'], ['/referrals', 'git-fork', 'Referrals & intros']],
  'Action' => [['/followups', 'calendar-clock', 'Follow-ups', $nOverdue, 'red'], ['/commitments', 'list-checks', 'On me / On them', $nOnMe], ['/outbox', 'mail', 'Email outbox', $nMailFail, 'red']],
  'Growth' => [['/opportunities', 'target', 'Opportunities'], ['/projects', 'folder-kanban', 'Projects'], ['/pillars', 'layers', 'Pillars'], ['/asks', 'megaphone', 'Asks', $nAsks], ['/match', 'sparkles', 'Who can help?']],
];
$cmdStatic = [];
foreach ($nav as $g => $items) foreach ($items as $it) $cmdStatic[] = ['group' => 'Go to', 'label' => $it[2], 'url' => $it[0], 'icon' => $it[1]];
foreach ([['Add person', '/people/new', 'user-plus', null], ['Log a conversation', '#', 'message-square-plus', 'm-log'], ['Schedule follow-up / meeting', '#', 'calendar-plus', 'm-followup'],
          ['Add commitment', '#', 'list-plus', 'm-commit'], ['Add opportunity', '#', 'target', 'm-opp'], ['Track a referral', '#', 'git-fork', 'm-ref'], ['New ask', '#', 'megaphone', 'm-ask']] as [$l, $u, $i, $m])
  $cmdStatic[] = ['group' => 'Create', 'label' => $l, 'url' => $u, 'icon' => $i, 'modal' => $m, 'tone' => 'amber'];
foreach (pillars() as $p) $cmdStatic[] = ['group' => 'Pillars', 'label' => $p['label'], 'sub' => $p['subdomain'], 'url' => '/pillars/' . $p['slug'], 'icon' => $p['icon']];
?><!doctype html>
<html lang="en" data-theme="light">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= e($title ?? 'TFL Connect') ?> · TFL Connect</title>
<meta name="csrf" content="<?= e(Csrf::token()) ?>">
<meta name="theme-color" content="#0B1640">
<link rel="icon" href="/assets/img/logo.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/img/icon-192.png">
<link rel="manifest" href="/manifest.json">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<script>try{var t=localStorage.getItem('tfl-theme');if(t)document.documentElement.dataset.theme=t;}catch(e){}</script>
</head>
<body>
<div class="app">
  <aside class="sidebar" aria-label="Main navigation">
    <a class="brand" href="/"><img src="/assets/img/logo.svg" alt=""><div><b>TFL Connect</b><span>The Final Leap network</span></div></a>
    <?php foreach ($nav as $group => $items): ?>
      <div class="nav-label"><?= e($group) ?></div>
      <nav class="nav">
        <?php foreach ($items as $it): ?>
          <a href="<?= e($it[0]) ?>" class="<?= $is($it[0]) ? 'active' : '' ?>"><?= icon($it[1]) ?><?= e($it[2]) ?><?php if (!empty($it[3])): ?><span class="count <?= e($it[4] ?? '') ?>"><?= (int)$it[3] ?></span><?php endif; ?></a>
        <?php endforeach; ?>
      </nav>
    <?php endforeach; ?>
    <div class="nav-label">The Final Leap</div>
    <div class="side-pillars">
      <?php foreach (pillars() as $p): ?>
        <a href="<?= e(pillar_url($p) ?: '/pillars/' . $p['slug']) ?>" <?= pillar_url($p) ? 'target="_blank" rel="noopener"' : '' ?> style="--pc:<?= e($p['color']) ?>;<?= $p['depth'] ? 'padding-left:26px;font-size:.92em' : '' ?>" title="<?= e($p['subdomain'] ?: 'Open hub') ?>"><span class="dot"></span><?= e($p['name']) ?><?= pillar_url($p) ? icon('external-link', 'ext') : '' ?></a>
      <?php endforeach; ?>
    </div>
    <nav class="nav" style="margin-top:10px">
      <a href="/guide" class="<?= $is('/guide') ? 'active' : '' ?>"><?= icon('book-open') ?>How it works</a>
      <a href="/settings" class="<?= $is('/settings') ? 'active' : '' ?>"><?= icon('settings') ?>Settings</a>
    </nav>
    <div class="side-foot">Signed in as <b style="color:#C9D3F0"><?= e($user['name'] ?? '') ?></b></div>
  </aside>

  <div class="main">
    <header class="topbar">
      <button class="icon-btn menu-toggle" data-nav-toggle aria-label="Menu"><?= icon('menu') ?></button>
      <div class="titles"><div class="page-title"><?= e($title ?? '') ?></div><div class="crumb"><?= date('l, d F Y') ?></div></div>
      <button class="searchbox" data-cmdk type="button" aria-label="Search"><?= icon('search') ?><span class="txt">Search people, skills, deals…</span><kbd>Ctrl K</kbd></button>
      <div class="dropdown">
        <button class="btn btn-amber" data-dropdown type="button"><?= icon('plus') ?><span class="hide-sm">Quick add</span></button>
        <div class="dropdown-menu">
          <a href="/people/new"><span class="ico-bubble"><?= icon('user-plus') ?></span>Person</a>
          <button data-modal="m-log"><span class="ico-bubble amber"><?= icon('message-square-plus') ?></span>Log conversation</button>
          <button data-modal="m-followup"><span class="ico-bubble violet"><?= icon('calendar-plus') ?></span>Follow-up / meeting</button>
          <button data-modal="m-commit"><span class="ico-bubble green"><?= icon('list-plus') ?></span>Commitment</button>
          <button data-modal="m-share"><span class="ico-bubble"><?= icon('share') ?></span>Something to share</button>
          <div class="sep"></div>
          <button data-modal="m-opp"><span class="ico-bubble red"><?= icon('target') ?></span>Opportunity</button>
          <button data-modal="m-ref"><span class="ico-bubble violet"><?= icon('git-fork') ?></span>Referral / intro</button>
          <button data-modal="m-ask"><span class="ico-bubble amber"><?= icon('megaphone') ?></span>Ask for help</button>
        </div>
      </div>
      <button class="icon-btn" data-theme-toggle type="button" aria-label="Toggle dark mode" title="Light / dark"><?= icon('moon') ?></button>
      <button class="icon-btn" data-alerts type="button" aria-label="Notifications" title="Notifications"><?= icon('bell') ?><span class="badge-dot hidden" data-alert-count>0</span></button>
      <div class="dropdown">
        <button class="icon-btn" data-dropdown type="button" aria-label="Account" style="padding:0;overflow:hidden"><span class="avatar avatar-sm" style="background:var(--grad-amber);color:#1f1300;box-shadow:none"><?= e(initials($user['name'] ?? 'U')) ?></span></button>
        <div class="dropdown-menu">
          <a href="/settings"><?= icon('settings') ?>Settings</a>
          <a href="/guide"><?= icon('book-open') ?>How it works</a>
          <div class="sep"></div>
          <form method="post" action="/logout"><?= csrf_field() ?><button type="submit"><?= icon('log-out') ?>Sign out</button></form>
        </div>
      </div>
    </header>

    <main class="content">
      <?php foreach (flashes() as $f): ?><span hidden data-flash="<?= e($f['msg']) ?>" data-type="<?= e($f['type']) ?>"></span><?php endforeach; ?>
      <?= $content ?>
    </main>
  </div>
</div>

<button class="fab" data-modal="m-log" aria-label="Log conversation"><?= icon('message-square-plus') ?></button>

<!-- Notifications drawer -->
<aside class="drawer" id="alerts-drawer" aria-label="Notifications">
  <div class="drawer-head">
    <button class="x" data-drawer-close aria-label="Close"><?= icon('x') ?></button>
    <h2><?= icon('bell-ring') ?>Reminders</h2>
    <p>Follow-ups, promises, next steps and people going cold. <button class="btn btn-xs btn-glass" data-enable-push style="margin-left:6px;background:rgba(255,255,255,.15);color:#fff;border-color:rgba(255,255,255,.3)">Enable desktop alerts</button></p>
  </div>
  <div class="drawer-filters">
    <button class="active" data-f="all">All<span></span></button><button data-f="overdue">Overdue<span></span></button><button data-f="today">Today<span></span></button><button data-f="soon">Upcoming<span></span></button><button data-f="nudge">Reconnect<span></span></button>
  </div>
  <div class="drawer-body" id="alerts-body"></div>
</aside>
<div class="drawer-backdrop" id="drawer-backdrop"></div>

<!-- Command palette -->
<div class="cmdk" id="cmdk" role="dialog" aria-label="Search">
  <div class="cmdk-box">
    <div class="cmdk-in"><?= icon('search') ?><input type="text" placeholder="Search people, skills, companies, deals… or type an action" aria-label="Search"><kbd>Esc</kbd></div>
    <div class="cmdk-list"></div>
    <div class="cmdk-foot"><span><kbd>/</kbd> search · <kbd>n</kbd> add · <kbd>g</kbd> <kbd>d</kbd> go</span><span><kbd>↑</kbd> <kbd>↓</kbd> navigate</span><span><kbd>Enter</kbd> open</span><span><kbd>/</kbd> or <kbd>Ctrl K</kbd> anywhere</span></div>
  </div>
</div>
<script type="application/json" id="cmdk-static"><?= json_encode($cmdStatic, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>

<?= \App\Core\View::partial('partials/modals', ['contactOpts' => $contactOpts]) ?>

<div class="toasts" id="toasts" aria-live="polite"></div>
<script src="/assets/vendor/lucide.min.js"></script>
<script src="<?= asset('js/app.js') ?>"></script>
<?php foreach ($GLOBALS['__need'] ?? [] as $s): ?><script src="/assets/vendor/<?= e($s) ?>"></script>
<?php endforeach; ?><?php if (!empty($GLOBALS['__need'])): ?><script src="<?= asset('js/viz.js') ?>"></script><?php endif; ?><?php if (in_array('vis-network.min.js', $GLOBALS['__need'] ?? [], true)): ?><script src="<?= asset('js/graph.js') ?>"></script><?php endif; ?>
<?= $GLOBALS['__js'] ?? '' ?>
</body>
</html>
