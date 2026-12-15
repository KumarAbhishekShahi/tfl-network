<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{DB, View};

final class FollowupController
{
    public function index(): void
    {
        $tab = (string) input('tab', 'upcoming');
        $base = 'SELECT f.*, c.first_name, c.last_name, c.photo FROM followups f JOIN contacts c ON c.id = f.contact_id WHERE ';
        $sets = [
            'overdue' => $base . "f.status = 'scheduled' AND f.scheduled_at < NOW() ORDER BY f.scheduled_at",
            'today' => $base . "f.status = 'scheduled' AND DATE(f.scheduled_at) = CURDATE() ORDER BY f.scheduled_at",
            'upcoming' => $base . "f.status = 'scheduled' AND f.scheduled_at >= NOW() ORDER BY f.scheduled_at",
            'done' => $base . "f.status <> 'scheduled' ORDER BY f.scheduled_at DESC LIMIT 100",
        ];
        $counts = [];
        foreach ($sets as $k => $sql) $counts[$k] = count(DB::all($sql));
        if (!isset($sets[$tab])) $tab = 'upcoming';
        View::render('followups/index', ['title' => 'Follow-ups & meetings', 'rows' => DB::all($sets[$tab]), 'tab' => $tab, 'counts' => $counts]);
    }

    public function show(string $id): void
    {
        $f = DB::one('SELECT f.*, c.first_name, c.last_name, c.photo, c.role, c.phone, c.email, c.whatsapp FROM followups f JOIN contacts c ON c.id = f.contact_id WHERE f.id = ?', [(int)$id]);
        if (!$f) { http_response_code(404); View::render('errors/404', ['title' => 'Not found']); return; }
        $cid = (int)$f['contact_id'];
        View::render('followups/show', ['title' => $f['title'], 'f' => $f,
            'onMe' => DB::all("SELECT * FROM commitments WHERE contact_id = ? AND owner = 'me' AND status = 'open'", [$cid]),
            'onThem' => DB::all("SELECT * FROM commitments WHERE contact_id = ? AND owner = 'them' AND status = 'open'", [$cid]),
            'shares' => DB::all("SELECT * FROM share_items WHERE contact_id = ? AND direction = 'to_them' AND status = 'pending'", [$cid]),
            'last' => DB::one('SELECT * FROM interactions WHERE contact_id = ? ORDER BY occurred_at DESC LIMIT 1', [$cid])]);
    }

    public function store(): void
    {
        $cid = (int) input('contact_id');
        if (!$cid || !input('scheduled_at')) { flash('Person and date/time are required.', 'error'); back('/followups'); }
        $id = DB::insert('followups', $this->data() + ['contact_id' => $cid]);
        flash('Scheduled. You will be reminded in the app.');
        back('/followups/' . $id);
    }

    public function update(string $id): void
    {
        DB::update('followups', (int)$id, $this->data() + ['status' => in_array(input('status'), ['scheduled', 'done', 'cancelled'], true) ? input('status') : 'scheduled', 'outcome' => nullable(input('outcome'))]);
        flash('Updated.'); redirect('/followups/' . (int)$id);
    }

    public function done(string $id): void
    {
        DB::q("UPDATE followups SET status = 'done' WHERE id = ?", [(int)$id]);
        if (is_ajax() || input('ajax')) json_out(['ok' => true]);
        flash('Marked done — log what happened from their profile.'); back('/followups');
    }

    public function destroy(string $id): void { DB::delete('followups', (int)$id); flash('Removed.'); redirect('/followups'); }

    public function ics(string $id): void
    {
        $f = DB::one('SELECT f.*, c.first_name, c.last_name FROM followups f JOIN contacts c ON c.id = f.contact_id WHERE f.id = ?', [(int)$id]);
        if (!$f) { http_response_code(404); exit; }
        $esc = fn($s) => str_replace(["\\", ";", ",", "\n", "\r"], ["\\\\", "\;", "\\,", "\\n", ''], (string)$s);
        $start = strtotime($f['scheduled_at']); $end = $start + 60 * (int)$f['duration_min'];
        $fmt = fn($t) => gmdate('Ymd\THis\Z', $t);
        $body = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//TFL Connect//EN\r\nBEGIN:VEVENT\r\nUID:fu-{$f['id']}@connect.thefinalleap.top\r\nDTSTAMP:" . $fmt(time()) .
            "\r\nDTSTART:" . $fmt($start) . "\r\nDTEND:" . $fmt($end) . "\r\nSUMMARY:" . $esc($f['title'] . ' — ' . full_name($f)) .
            "\r\nLOCATION:" . $esc($f['location']) . "\r\nDESCRIPTION:" . $esc(trim($f['agenda'] . "\n\n" . $f['prep_notes'])) .
            "\r\nBEGIN:VALARM\r\nTRIGGER:-PT15M\r\nACTION:DISPLAY\r\nDESCRIPTION:Reminder\r\nEND:VALARM\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="followup-' . $f['id'] . '.ics"');
        echo $body;
    }

    private function data(): array
    {
        return [
            'kind' => in_array(input('kind'), ['meeting', 'call', 'followup'], true) ? input('kind') : 'followup',
            'title' => trim((string) input('title')) ?: 'Follow up',
            'scheduled_at' => date('Y-m-d H:i:s', strtotime((string) input('scheduled_at'))),
            'duration_min' => max(5, min(600, (int) input('duration_min', 30))),
            'email_reminder_hours' => in_array((int) input('email_reminder_hours'), [2, 24, 48], true) ? (int) input('email_reminder_hours') : null,
            'location' => nullable(input('location')), 'agenda' => nullable(input('agenda')), 'prep_notes' => nullable(input('prep_notes')),
        ];
    }
}
