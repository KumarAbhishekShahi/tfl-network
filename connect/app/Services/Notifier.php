<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\DB;

/**
 * Automatic email (CR-0006). run() is what cron calls: queue the daily digest, queue due reminders, then send whatever is due.
 * Everything is recorded in `outbox`; dedupe keys make every step safe to repeat.
 */
final class Notifier
{
    public const MAX_ATTEMPTS = 3;

    /** @param callable|null $sender fn(array $outboxRow, array $cfg): array{0:bool,1:string}  (tests inject one) */
    public static function run(?int $now = null, ?callable $sender = null): array
    {
        $now ??= time(); $cfg = Mailer::config(); $r = ['digest' => 0, 'reminders' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0];
        if (self::fromEmail($cfg) === '') return $r + ['note' => 'Set a From address in Settings → Email.'];
        if ($cfg['digest_on'] && (int) date('G', $now) >= $cfg['digest_hour']) $r['digest'] = self::queueDigest($now, $cfg) ? 1 : 0;
        $r['reminders'] = self::queueReminders($now);
        foreach (self::sendDue($now, $cfg, $sender) as $k => $n) $r[$k] = $n;
        return $r;
    }

    public static function fromEmail(array $cfg): string
    {
        if ($cfg['from_email'] !== '' && Mailer::validEmail($cfg['from_email'])) return $cfg['from_email'];
        $u = (string) DB::val('SELECT email FROM users ORDER BY id LIMIT 1');
        return Mailer::validEmail($u) ? $u : '';
    }

    public static function owner(): array { return DB::one('SELECT name, email FROM users ORDER BY id LIMIT 1') ?: ['name' => '', 'email' => '']; }

    public static function enqueue(array $row): ?int
    {
        $row += ['contact_id' => null, 'followup_id' => null, 'to_name' => null, 'body_html' => null, 'dedupe_key' => null, 'kind' => 'manual', 'send_after' => date('Y-m-d H:i:s')];
        if (!Mailer::validEmail((string)$row['to_email'])) throw new \InvalidArgumentException('That email address looks invalid.');
        $row['subject'] = mb_substr(Mailer::clean((string)$row['subject']), 0, 250);
        if ($row['subject'] === '') throw new \InvalidArgumentException('Subject is required.');
        if (trim((string)$row['body_text']) === '') throw new \InvalidArgumentException('Message is empty.');
        if ($row['dedupe_key'] !== null && DB::val('SELECT 1 FROM outbox WHERE dedupe_key = ?', [$row['dedupe_key']])) return null;
        return DB::insert('outbox', $row);
    }

    /** One digest per day, only if something needs doing. Returns true if queued. */
    public static function queueDigest(int $now, array $cfg): bool
    {
        $key = 'digest:' . date('Y-m-d', $now);
        if (DB::val('SELECT 1 FROM outbox WHERE dedupe_key = ?', [$key])) return false;
        $owner = self::owner(); if (!Mailer::validEmail((string)$owner['email'])) return false;
        $t = Today::build(Alerts::all(), 0, 5);
        $body = self::digestBody($t, (string) explode(' ', trim((string)$owner['name']))[0], (string) config('base_url', ''), $now);
        if ($body === null) return false;
        return self::enqueue(['kind' => 'digest', 'to_email' => $owner['email'], 'to_name' => $owner['name'], 'subject' => $body['subject'], 'body_text' => $body['text'], 'body_html' => $body['html'], 'dedupe_key' => $key]) !== null;
    }

    /** Pure: build the digest from a Today::build() result, or null when there is nothing to do. */
    public static function digestBody(array $today, string $firstName, string $baseUrl, int $now): ?array
    {
        $items = $today['items'];
        if (!$items) return null;
        $hr = (int) date('G', $now); $greet = $hr < 12 ? 'Good morning' : ($hr < 17 ? 'Good afternoon' : 'Good evening');
        $lines = []; foreach ($items as $a) $lines[] = '- ' . ($a['severity'] === 'overdue' ? '[OVERDUE] ' : '') . $a['title'] . ' (' . $a['when'] . ')';
        $text = "$greet" . ($firstName !== '' ? ", $firstName" : '') . ".\n\nHere is what needs you today:\n\n" . implode("\n", $lines)
              . ($baseUrl !== '' ? "\n\nOpen TFL Connect: " . rtrim($baseUrl, '/') . '/' : '') . "\n";
        $subject = 'TFL Connect — today: ' . ($today['overdue'] ? $today['overdue'] . ' overdue, ' : '') . $today['open'] . ' to do';
        return ['subject' => $subject, 'text' => $text, 'html' => MailTemplates::toHtml($text)];
    }

    /** Reminder emails to contacts for follow-ups that ticked "email a reminder". Returns number queued. */
    public static function queueReminders(int $now): int
    {
        $n = 0;
        $rows = DB::all("SELECT f.*, c.first_name, c.last_name, c.email, c.email_optout FROM followups f JOIN contacts c ON c.id = f.contact_id
            WHERE f.status = 'scheduled' AND f.email_reminder_hours IS NOT NULL AND f.scheduled_at > ? AND f.scheduled_at <= ? + INTERVAL f.email_reminder_hours HOUR",
            [date('Y-m-d H:i:s', $now), date('Y-m-d H:i:s', $now)]);
        $owner = self::owner();
        foreach ($rows as $f) {
            $key = 'rem:' . $f['id'] . ':' . strtotime($f['scheduled_at']);
            if (DB::val('SELECT 1 FROM outbox WHERE dedupe_key = ?', [$key])) continue;
            $why = (int)$f['email_optout'] ? 'contact opted out of email' : (!Mailer::validEmail((string)$f['email']) ? 'contact has no valid email' : '');
            $m = self::reminderBody($f, (string)$owner['name']);
            $id = DB::insert('outbox', ['kind' => 'reminder', 'contact_id' => $f['contact_id'], 'followup_id' => $f['id'], 'to_email' => $why ? ($f['email'] ?: 'none') : $f['email'], 'to_name' => full_name($f),
                'subject' => $m['subject'], 'body_text' => $m['text'], 'body_html' => $m['html'], 'status' => $why ? 'skipped' : 'queued', 'last_error' => $why ?: null,
                'send_after' => date('Y-m-d H:i:s', $now), 'dedupe_key' => $key]);
            if (!$why) $n++;
        }
        return $n;
    }

    /** Pure: reminder content for a follow-up row (+ first_name). */
    public static function reminderBody(array $f, string $myName): array
    {
        $when = date('l, j F Y \a\t g:i A', strtotime($f['scheduled_at']));
        $kind = ['meeting' => 'meeting', 'call' => 'call', 'followup' => 'catch-up'][$f['kind'] ?? 'followup'] ?? 'catch-up';
        $text = "Hi " . ($f['first_name'] ?? '') . ",\n\nA friendly reminder about our $kind: " . $f['title'] . "\nWhen: $when\n"
              . (!empty($f['location']) ? 'Where: ' . $f['location'] . "\n" : '') . (!empty($f['agenda']) ? "\nAgenda:\n" . $f['agenda'] . "\n" : '')
              . "\nPlease let me know if the time no longer works.\n\nWarm regards,\n" . $myName . "\n";
        return ['subject' => 'Reminder: ' . $f['title'] . ' — ' . date('D j M, g:i A', strtotime($f['scheduled_at'])), 'text' => $text, 'html' => MailTemplates::toHtml($text)];
    }

    /** Send queued rows that are due (respecting the daily cap and retry back-off). */
    public static function sendDue(int $now, array $cfg, ?callable $sender = null, int $limit = 20): array
    {
        $res = ['sent' => 0, 'failed' => 0, 'skipped' => 0];
        $sender ??= fn(array $row, array $cfg) => Mailer::send($cfg, ['from_email' => self::fromEmail($cfg), 'from_name' => $cfg['from_name'] ?: (self::owner()['name'] ?? ''), 'reply_to' => self::fromEmail($cfg),
            'to_email' => $row['to_email'], 'to_name' => $row['to_name'], 'subject' => $row['subject'], 'text' => $row['body_text'], 'html' => $row['body_html']]);
        $rows = DB::all("SELECT * FROM outbox WHERE status = 'queued' AND send_after <= ? AND attempts < ? ORDER BY id LIMIT $limit", [date('Y-m-d H:i:s', $now), self::MAX_ATTEMPTS]);
        foreach ($rows as $row) {
            $toContact = $row['kind'] !== 'digest' && $row['kind'] !== 'test';
            if ($toContact) {
                $sentToday = (int) DB::val("SELECT COUNT(*) FROM outbox WHERE status = 'sent' AND kind IN ('reminder','manual') AND sent_at >= ?", [date('Y-m-d 00:00:00', $now)]);
                if ($sentToday >= $cfg['daily_cap']) { DB::update('outbox', (int)$row['id'], ['send_after' => date('Y-m-d 00:00:00', $now + 86400), 'last_error' => 'Daily send limit reached — will retry tomorrow']); $res['skipped']++; continue; }
                if ($row['contact_id'] && (int) DB::val('SELECT email_optout FROM contacts WHERE id = ?', [$row['contact_id']])) { DB::update('outbox', (int)$row['id'], ['status' => 'skipped', 'last_error' => 'contact opted out of email']); $res['skipped']++; continue; }
            }
            [$ok, $err] = $sender($row, $cfg);
            $attempts = (int)$row['attempts'] + 1;
            if ($ok) {
                DB::update('outbox', (int)$row['id'], ['status' => 'sent', 'attempts' => $attempts, 'sent_at' => date('Y-m-d H:i:s', $now), 'last_error' => $err ?: null]);
                if ($row['kind'] === 'manual' && $row['contact_id']) {
                    DB::insert('interactions', ['contact_id' => $row['contact_id'], 'type' => 'email', 'occurred_at' => date('Y-m-d H:i:s', $now), 'summary' => 'Emailed: ' . $row['subject']]);
                    DB::q('UPDATE contacts SET last_contacted_at = ? WHERE id = ? AND (last_contacted_at IS NULL OR last_contacted_at < ?)', [date('Y-m-d H:i:s', $now), $row['contact_id'], date('Y-m-d H:i:s', $now)]);
                }
                $res['sent']++;
            } else {
                $final = $attempts >= self::MAX_ATTEMPTS;
                DB::update('outbox', (int)$row['id'], ['status' => $final ? 'failed' : 'queued', 'attempts' => $attempts, 'last_error' => mb_substr($err, 0, 250),
                    'send_after' => date('Y-m-d H:i:s', $now + 600 * (4 ** ($attempts - 1)))]);
                $res['failed']++;
            }
        }
        return $res;
    }
}
