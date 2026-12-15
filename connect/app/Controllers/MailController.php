<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{DB, View, Auth};
use App\Services\{Mailer, Notifier, Secret};

/** Outbox, composing to a contact, email settings (CR-0006). Delivery logic lives in Services/Notifier + Mailer. */
final class MailController
{
    public function outbox(): void
    {
        $status = (string) input('status', '');
        $where = in_array($status, ['queued', 'sent', 'failed', 'cancelled', 'skipped'], true) ? 'WHERE o.status = ?' : '';
        $rows = DB::all("SELECT o.*, c.first_name, c.last_name FROM outbox o LEFT JOIN contacts c ON c.id = o.contact_id $where ORDER BY o.id DESC LIMIT 200", $where ? [$status] : []);
        $counts = []; foreach (DB::all('SELECT status, COUNT(*) n FROM outbox GROUP BY status') as $r) $counts[$r['status']] = (int)$r['n'];
        View::render('mail/outbox', ['title' => 'Email outbox', 'rows' => $rows, 'counts' => $counts, 'status' => $status, 'cfg' => Mailer::config()]);
    }

    public function retry(string $id): void
    {
        DB::q("UPDATE outbox SET status = 'queued', attempts = 0, last_error = NULL, send_after = NOW() WHERE id = ? AND status IN ('failed','cancelled')", [(int)$id]);
        Notifier::sendDue(time(), Mailer::config());
        flash('Retried.'); redirect('/outbox');
    }

    public function cancel(string $id): void
    {
        DB::q("UPDATE outbox SET status = 'cancelled' WHERE id = ? AND status = 'queued'", [(int)$id]);
        flash('Cancelled.'); redirect('/outbox');
    }

    public function compose(string $id): void
    {
        $c = DB::one('SELECT * FROM contacts WHERE id = ?', [(int)$id]);
        if (!$c) { http_response_code(404); View::render('errors/404', ['title' => 'Not found']); return; }
        $back = '/people/' . (int)$id;
        if ((int)$c['email_optout']) { flash('This contact has opted out of email.', 'error'); redirect($back); }
        $when = nullable(input('send_at')); $ts = $when ? strtotime((string)$when) : false;
        try {
            Notifier::enqueue(['kind' => 'manual', 'contact_id' => (int)$id, 'to_email' => (string)$c['email'], 'to_name' => full_name($c),
                'subject' => (string) input('subject'), 'body_text' => trim((string) input('body')), 'body_html' => \App\Services\MailTemplates::toHtml(trim((string) input('body'))),
                'send_after' => date('Y-m-d H:i:s', $ts && $ts > time() ? $ts : time())]);
        } catch (\InvalidArgumentException $e) { flash($e->getMessage(), 'error'); redirect($back); }
        if ($ts && $ts > time()) { flash('Scheduled for ' . date('D j M, g:i A', $ts) . '. It will go out automatically (cron).'); redirect($back); }
        Notifier::sendDue(time(), Mailer::config());
        $row = DB::one('SELECT status, last_error FROM outbox WHERE contact_id = ? ORDER BY id DESC LIMIT 1', [(int)$id]);
        if ($row && $row['status'] === 'sent') flash('Email sent' . (Mailer::config()['transport'] === 'log' ? ' (log mode — not actually delivered; set up SMTP in Settings → Email).' : '.'));
        else flash('Email queued but not sent yet: ' . ($row['last_error'] ?? 'see the outbox') . ' It will retry automatically.', 'error');
        redirect($back);
    }

    public function saveSettings(): void
    {
        $transport = in_array(input('transport'), ['log', 'mail', 'smtp'], true) ? input('transport') : 'log';
        $port = (int) input('port', 587); $sec = in_array(input('security'), ['ssl', 'tls', 'none'], true) ? input('security') : 'tls';
        $host = trim((string) input('host'));
        $from = trim((string) input('from_email'));
        if ($transport === 'smtp' && ($host === '' || !preg_match('/^[a-z0-9.-]+$/i', $host))) { flash('Enter a valid SMTP host (for example mail.thefinalleap.top).', 'error'); redirect('/settings#email'); }
        if ($from !== '' && !Mailer::validEmail($from)) { flash('From address looks invalid.', 'error'); redirect('/settings#email'); }
        try { $pass = (string)($_POST['pass'] ?? ''); $enc = $pass !== '' ? Secret::encrypt($pass) : null; }
        catch (\RuntimeException $e) { flash($e->getMessage(), 'error'); redirect('/settings#email'); }
        foreach (['mail_transport' => $transport, 'mail_host' => $host, 'mail_port' => (string) max(1, min(65535, $port)), 'mail_security' => $sec, 'mail_user' => trim((string) input('user')),
                  'mail_from_email' => $from, 'mail_from_name' => Mailer::clean((string) input('from_name')), 'mail_digest_on' => input('digest_on') ? '1' : '0',
                  'mail_digest_hour' => (string) max(0, min(23, (int) input('digest_hour', 8))), 'mail_daily_cap' => (string) max(1, min(500, (int) input('daily_cap', 30)))] as $k => $v) set_setting($k, $v);
        if ($enc !== null) set_setting('mail_pass', $enc);
        if (input('clear_pass')) set_setting('mail_pass', '');
        flash('Email settings saved.'); redirect('/settings#email');
    }

    public function test(): void
    {
        $o = Notifier::owner(); $cfg = Mailer::config();
        try {
            Notifier::enqueue(['kind' => 'test', 'to_email' => $o['email'], 'to_name' => $o['name'], 'subject' => 'TFL Connect test email', 'body_text' => "This is a test from TFL Connect.\nIf you can read it, sending works.\n"]);
        } catch (\InvalidArgumentException $e) { flash($e->getMessage(), 'error'); redirect('/settings#email'); }
        Notifier::sendDue(time(), $cfg);
        $row = DB::one("SELECT status, last_error FROM outbox WHERE kind = 'test' ORDER BY id DESC LIMIT 1");
        if ($row['status'] === 'sent') flash($cfg['transport'] === 'log' ? 'Test recorded in the outbox (log mode: nothing is delivered). Choose SMTP to send for real.' : 'Test email sent to ' . $o['email'] . '.');
        else flash('Test failed: ' . ($row['last_error'] ?? 'unknown error'), 'error');
        redirect('/settings#email');
    }

    public function runNow(): void
    {
        $r = Notifier::run();
        flash('Ran: ' . ($r['note'] ?? "digest {$r['digest']}, reminders queued {$r['reminders']}, sent {$r['sent']}, failed {$r['failed']}, skipped {$r['skipped']}") . '.');
        redirect('/settings#email');
    }
}
