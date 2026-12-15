<?php
// Email automation tests that need the database (CR-0006). Run: php tests/mail.php   (uses the app's config / TFL_CONFIG; never sends real mail)
declare(strict_types=1);
require __DIR__ . '/../connect/app/bootstrap.php';
use App\Core\DB;
use App\Services\{Mailer, Notifier};

$pass = 0; $fail = 0;
function t(string $n, bool $ok): void { global $pass, $fail; $ok ? $pass++ : $fail++; echo ($ok ? '  ✓ ' : '  ✗ ') . $n . PHP_EOL; }
$U = bin2hex(random_bytes(4)); $now = time();
echo "Notifier (database)\n";
DB::q("DELETE FROM outbox");
$cid = DB::insert('contacts', ['first_name' => "Mail$U", 'last_name' => 'Test', 'email' => "mail$U@example.com", 'strength' => 3, 'cadence_days' => 30]);
$optout = DB::insert('contacts', ['first_name' => "Quiet$U", 'email' => "quiet$U@example.com", 'email_optout' => 1]);
$noEmail = DB::insert('contacts', ['first_name' => "NoMail$U"]);
foreach (['mail_transport' => 'log', 'mail_digest_on' => '1', 'mail_digest_hour' => '0', 'mail_daily_cap' => '3', 'mail_from_email' => "me$U@thefinalleap.top"] as $k => $v) set_setting($k, $v);
DB::insert('commitments', ['contact_id' => $cid, 'owner' => 'me', 'title' => "Digest item $U", 'due_date' => date('Y-m-d')]);
$sent = []; $ok = function (array $row, array $cfg) use (&$sent) { $sent[] = $row; return [true, '']; };
$r = Notifier::run($now, $ok);
t('digest queued and sent once', $r['digest'] === 1 && count(array_filter($sent, fn($x) => $x['kind'] === 'digest')) === 1);
$sent = []; $r = Notifier::run($now + 60, $ok);
t('second run the same day sends no second digest', $r['digest'] === 0 && !array_filter($sent, fn($x) => $x['kind'] === 'digest'));
t('digest mentions the due item', (bool) DB::val("SELECT 1 FROM outbox WHERE kind='digest' AND body_text LIKE ?", ["%Digest item $U%"]));

$f1 = DB::insert('followups', ['contact_id' => $cid, 'kind' => 'meeting', 'title' => "Rem $U", 'scheduled_at' => date('Y-m-d H:i:s', $now + 3600), 'email_reminder_hours' => 2]);
$f2 = DB::insert('followups', ['contact_id' => $optout, 'kind' => 'call', 'title' => "Opt $U", 'scheduled_at' => date('Y-m-d H:i:s', $now + 3600), 'email_reminder_hours' => 2]);
$f3 = DB::insert('followups', ['contact_id' => $noEmail, 'kind' => 'call', 'title' => "None $U", 'scheduled_at' => date('Y-m-d H:i:s', $now + 3600), 'email_reminder_hours' => 2]);
$f4 = DB::insert('followups', ['contact_id' => $cid, 'kind' => 'call', 'title' => "Far $U", 'scheduled_at' => date('Y-m-d H:i:s', $now + 86400 * 5), 'email_reminder_hours' => 2]);
$f5 = DB::insert('followups', ['contact_id' => $cid, 'kind' => 'call', 'title' => "NoOpt $U", 'scheduled_at' => date('Y-m-d H:i:s', $now + 3600)]);
$sent = []; $r = Notifier::run($now + 120, $ok);
t('reminder queued + sent to the contact only', $r['reminders'] === 1 && count($sent) === 1 && $sent[0]['to_email'] === "mail$U@example.com" && (int)$sent[0]['followup_id'] === $f1);
t('opt-out and no-email contacts are skipped with a reason', (int) DB::val("SELECT COUNT(*) FROM outbox WHERE status='skipped' AND followup_id IN ($f2,$f3)") === 2);
t('far-away follow-up and one without the option are not mailed', !DB::val("SELECT 1 FROM outbox WHERE followup_id IN ($f4,$f5)"));
$sent = []; Notifier::run($now + 180, $ok);
t('reminder is never sent twice', !array_filter($sent, fn($x) => $x['kind'] === 'reminder'));
DB::q('UPDATE followups SET scheduled_at = scheduled_at + INTERVAL 1 HOUR WHERE id = ?', [$f1]);
$sent = []; Notifier::run($now + 240, $ok);
t('rescheduled follow-up gets a fresh reminder', count(array_filter($sent, fn($x) => $x['kind'] === 'reminder')) === 1);

echo "Retry, cap, compose\n";
DB::q("DELETE FROM outbox");
$id = Notifier::enqueue(['kind' => 'manual', 'contact_id' => $cid, 'to_email' => "mail$U@example.com", 'subject' => "Hello\r\nBcc: x@y.com", 'body_text' => 'Body', 'send_after' => date('Y-m-d H:i:s', $now)]);
t('subject is sanitised on enqueue', DB::val('SELECT subject FROM outbox WHERE id = ?', [$id]) === 'Hello Bcc: x@y.com');
$boom = fn() => [false, 'boom'];
Notifier::sendDue($now, Mailer::config(), $boom);
$row = DB::one('SELECT * FROM outbox WHERE id = ?', [$id]);
t('failure keeps it queued with back-off and error', $row['status'] === 'queued' && (int)$row['attempts'] === 1 && $row['last_error'] === 'boom' && strtotime($row['send_after']) >= $now + 600);
Notifier::sendDue($now + 100, Mailer::config(), $boom);
t('not retried before back-off elapses', (int) DB::val('SELECT attempts FROM outbox WHERE id = ?', [$id]) === 1);
Notifier::sendDue($now + 700, Mailer::config(), $boom); Notifier::sendDue($now + 700 + 2400 + 10, Mailer::config(), $boom);
t('fails permanently after 3 attempts', DB::val('SELECT status FROM outbox WHERE id = ?', [$id]) === 'failed' && (int) DB::val('SELECT attempts FROM outbox WHERE id = ?', [$id]) === 3);
DB::q("DELETE FROM outbox"); DB::q('DELETE FROM interactions WHERE contact_id = ?', [$cid]);
for ($i = 0; $i < 5; $i++) Notifier::enqueue(['kind' => 'manual', 'contact_id' => $cid, 'to_email' => "mail$U@example.com", 'subject' => "Cap $i", 'body_text' => 'x', 'send_after' => date('Y-m-d H:i:s', $now)]);
$res = Notifier::sendDue($now, Mailer::config(), $ok, 20);
t('daily cap enforced (3 of 5 sent, rest deferred)', $res['sent'] === 3 && $res['skipped'] === 2 && (int) DB::val("SELECT COUNT(*) FROM outbox WHERE status='queued' AND send_after > ?", [date('Y-m-d H:i:s', $now + 3600)]) === 2);
t('sent manual email is logged as a conversation and touches the contact', (int) DB::val("SELECT COUNT(*) FROM interactions WHERE contact_id = ? AND type='email'", [$cid]) === 3 && DB::val('SELECT last_contacted_at FROM contacts WHERE id = ?', [$cid]) !== null);
$rejected = false; try { Notifier::enqueue(['to_email' => "bad\r\nx@y.com", 'subject' => 's', 'body_text' => 'b']); } catch (InvalidArgumentException $e) { $rejected = true; }
t('invalid recipient rejected', $rejected);

echo "SMTP wire (fake server)\n";
$out = sys_get_temp_dir() . '/tfl-smtp-' . $U . '.log'; $port = 25000 + random_int(0, 999);
$p = proc_open([PHP_BINARY, __DIR__ . '/fake-smtp.php', (string)$port, $out], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
usleep(500000);
[$okS, $errS] = Mailer::send(['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => $port, 'security' => 'none', 'user' => 'u@x.com', 'pass' => 'pw'], ['from_email' => 'me@x.com', 'to_email' => 'a@x.com', 'subject' => 'Wire ✓', 'text' => "Hello\n.single dot\n", 'html' => '<p>Hello</p>']);
proc_close($p); $logTxt = (string) @file_get_contents($out); @unlink($out);
t('SMTP send succeeds', $okS === true);
t('server saw AUTH, MAIL FROM, RCPT TO, DATA', str_contains($logTxt, 'AUTH LOGIN') && str_contains($logTxt, base64_encode('u@x.com')) && str_contains($logTxt, base64_encode('pw')) && str_contains($logTxt, 'MAIL FROM:<me@x.com>') && str_contains($logTxt, 'RCPT TO:<a@x.com>'));
t('dot-stuffing protects a line that starts with "."', str_contains($logTxt, 'D: ..single dot'));
[$okF, $errF] = Mailer::send(['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'security' => 'none'], ['from_email' => 'me@x.com', 'to_email' => 'a@x.com', 'subject' => 's', 'text' => 't']);
t('unreachable server gives a readable error', $okF === false && str_contains($errF, 'Cannot connect'));

DB::q("DELETE FROM outbox"); DB::q('DELETE FROM contacts WHERE id IN (?,?,?)', [$cid, $optout, $noEmail]);
foreach (['mail_digest_on', 'mail_from_email', 'mail_daily_cap', 'mail_digest_hour'] as $k) set_setting($k, null);
echo PHP_EOL . "$pass passed, $fail failed" . PHP_EOL; exit($fail ? 1 : 0);
