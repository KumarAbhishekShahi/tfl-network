<?php
// Non-interactive installer for Docker/CI. Reads env vars; safe to re-run (idempotent).
// DB_HOST DB_PORT DB_NAME DB_USER DB_PASS ADMIN_NAME ADMIN_EMAIL ADMIN_PASSWORD APP_URL LOAD_DEMO=1
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$env = fn($k, $d = '') => getenv($k) !== false ? (string) getenv($k) : $d;
$db = ['host' => $env('DB_HOST', '127.0.0.1'), 'port' => (int) $env('DB_PORT', '3306'), 'name' => $env('DB_NAME', 'tfl_network'), 'user' => $env('DB_USER', 'tfl'), 'pass' => $env('DB_PASS', '')];
for ($i = 1; $i <= 30; $i++) {   // wait for the database container
    try { \App\Core\DB::connect($db); break; } catch (\Throwable $e) { if ($i === 30) { fwrite(STDERR, "DB not reachable: {$e->getMessage()}\n"); exit(1); } sleep(2); }
}
\App\Services\Installer::run($db, $env('ADMIN_NAME', 'Owner'), $env('ADMIN_EMAIL', 'owner@example.com'), $env('ADMIN_PASSWORD', 'ChangeMe123!'), $env('APP_URL', 'http://localhost:8070'));
if ($env('LOAD_DEMO') === '1' && (int) \App\Core\DB::val('SELECT COUNT(*) FROM contacts WHERE is_demo = 1') === 0) { \App\Services\Demo::load(); echo "Demo data loaded\n"; }
echo "TFL Connect installed. Sign in as " . $env('ADMIN_EMAIL', 'owner@example.com') . "\n";
