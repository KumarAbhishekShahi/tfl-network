<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Core\{Router, View};
use App\Controllers\{MailController as M, AuthController as A, DashboardController as D, PeopleController as P, OrgController as O, InteractionController as I,
    FollowupController as F, CommitmentController as C, ReferralController as R, OpportunityController as Op, ProjectController as Pr,
    PillarController as Pi, AskController as Ak, ExploreController as X, SettingsController as S};

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; font-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");

if (!is_file(CONFIG_FILE)) { header('Location: /install.php'); exit; }

$r = new Router();
$r->get('/login', [A::class, 'loginForm'], true);
$r->post('/login', [A::class, 'login'], true);
$r->post('/logout', [A::class, 'logout']);

$r->get('/', [D::class, 'index']);

$r->get('/people', [P::class, 'index']);
$r->get('/people/new', [P::class, 'create']);
$r->post('/people', [P::class, 'store']);
$r->get('/people/{id}', [P::class, 'show']);
$r->get('/people/{id}/edit', [P::class, 'edit']);
$r->post('/people/{id}', [P::class, 'update']);
$r->post('/people/{id}/archive', [P::class, 'archive']);
$r->post('/people/{id}/delete', [P::class, 'destroy']);

$r->get('/orgs', [O::class, 'index']);
$r->post('/orgs', [O::class, 'store']);
$r->get('/orgs/{id}', [O::class, 'show']);
$r->post('/orgs/{id}', [O::class, 'update']);
$r->post('/orgs/{id}/delete', [O::class, 'destroy']);

$r->get('/interactions', [I::class, 'index']);
$r->post('/interactions', [I::class, 'store']);
$r->post('/interactions/{id}/delete', [I::class, 'destroy']);

$r->get('/followups', [F::class, 'index']);
$r->post('/followups', [F::class, 'store']);
$r->get('/followups/{id}', [F::class, 'show']);
$r->post('/followups/{id}', [F::class, 'update']);
$r->post('/followups/{id}/delete', [F::class, 'destroy']);
$r->get('/followups/{id}/ics', [F::class, 'ics']);

$r->get('/commitments', [C::class, 'index']);
$r->post('/commitments', [C::class, 'store']);
$r->post('/commitments/{id}/delete', [C::class, 'destroy']);
$r->post('/shares', [C::class, 'shareStore']);
$r->post('/shares/{id}/delete', [C::class, 'shareDestroy']);

$r->get('/referrals', [R::class, 'index']);
$r->post('/referrals', [R::class, 'store']);
$r->post('/referrals/{id}/delete', [R::class, 'destroy']);

$r->get('/opportunities', [Op::class, 'index']);
$r->post('/opportunities', [Op::class, 'store']);
$r->get('/opportunities/{id}', [Op::class, 'show']);
$r->post('/opportunities/{id}', [Op::class, 'update']);
$r->post('/opportunities/{id}/delete', [Op::class, 'destroy']);

$r->get('/projects', [Pr::class, 'index']);
$r->post('/projects', [Pr::class, 'store']);
$r->get('/projects/{id}', [Pr::class, 'show']);
$r->post('/projects/{id}', [Pr::class, 'update']);
$r->post('/projects/{id}/members', [Pr::class, 'addMember']);
$r->post('/projects/{id}/members/{cid}/delete', [Pr::class, 'removeMember']);
$r->post('/projects/{id}/delete', [Pr::class, 'destroy']);

$r->get('/pillars', [Pi::class, 'index']);
$r->post('/pillars', [Pi::class, 'store']);
$r->get('/pillars/{slug}', [Pi::class, 'show']);
$r->post('/pillars/{slug}', [Pi::class, 'update']);
$r->post('/pillars/{slug}/archive', [Pi::class, 'archive']);
$r->post('/pillars/{slug}/delete', [Pi::class, 'destroy']);

$r->get('/asks', [Ak::class, 'index']);
$r->post('/asks', [Ak::class, 'store']);
$r->get('/asks/{id}', [Ak::class, 'show']);
$r->post('/asks/{id}', [Ak::class, 'update']);
$r->post('/asks/{id}/shortlist', [Ak::class, 'shortlist']);
$r->post('/asks/{id}/delete', [Ak::class, 'destroy']);

$r->get('/match', [X::class, 'match']);
$r->get('/network', [X::class, 'network']);
$r->get('/calendar', [X::class, 'calendar']);
$r->get('/search', [X::class, 'search']);
$r->get('/guide', [X::class, 'guide']);

$r->get('/outbox', [M::class, 'outbox']);
$r->post('/outbox/{id}/retry', [M::class, 'retry']);
$r->post('/outbox/{id}/cancel', [M::class, 'cancel']);
$r->post('/people/{id}/email', [M::class, 'compose']);
$r->post('/settings/email', [M::class, 'saveSettings']);
$r->post('/settings/email/test', [M::class, 'test']);
$r->post('/settings/email/run', [M::class, 'runNow']);

$r->get('/settings', [S::class, 'index']);
$r->post('/settings/profile', [S::class, 'profile']);
$r->post('/settings/import', [S::class, 'import']);
$r->get('/settings/export/{fmt}', [S::class, 'export']);
$r->post('/settings/demo', [S::class, 'demo']);

// JSON API (session + CSRF protected)
$r->get('/api/alerts', [X::class, 'alerts']);
$r->post('/api/alerts/action', [X::class, 'alertAction']);
$r->get('/api/search', [X::class, 'searchApi']);
$r->get('/api/network', [X::class, 'networkData']);
$r->get('/api/network/find', [X::class, 'networkFind']);
$r->get('/api/network/node/{id}', [X::class, 'networkNode']);
$r->post('/api/network/rebuild', [X::class, 'networkRebuild']);
$r->post('/api/opportunities/{id}/stage', [Op::class, 'stage']);
$r->post('/api/followups/{id}/done', [F::class, 'done']);
$r->post('/api/commitments/{id}/done', [C::class, 'toggle']);
$r->post('/api/commitments/{id}/toggle', [C::class, 'toggle']);
$r->post('/api/shares/{id}/toggle', [C::class, 'shareToggle']);
$r->post('/api/referrals/{id}/status', [R::class, 'status']);

try {
    $r->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (\PDOException $e) {
    error_log('[tfl] ' . $e->getMessage());
    http_response_code(500);
    if (is_ajax()) json_out(['error' => 'Database error'], 500);
    View::render('errors/500', ['title' => 'Something went wrong', 'msg' => config('debug') ? $e->getMessage() : 'A database error occurred. Check config/config.php and that the schema is installed.'], '');
} catch (\Throwable $e) {
    error_log('[tfl] ' . $e);
    http_response_code(500);
    if (is_ajax()) json_out(['error' => 'Server error'], 500);
    View::render('errors/500', ['title' => 'Something went wrong', 'msg' => config('debug') ? $e->getMessage() : 'Unexpected error. Details were written to the PHP error log.'], '');
}
