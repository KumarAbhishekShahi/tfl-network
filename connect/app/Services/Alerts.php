<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\DB;

/**
 * Computes alerts on read from source tables. Snooze/dismiss persisted in alert_state by deterministic key.
 */
final class Alerts
{
    public static function all(): array
    {
        $alerts = [];
        $ctx = self::contextLoader();

        // Follow-ups / appointments: overdue or within next 3 days
        foreach (DB::all("SELECT f.*, c.first_name, c.last_name, c.photo FROM followups f JOIN contacts c ON c.id = f.contact_id
                WHERE f.status = 'scheduled' AND f.scheduled_at <= (NOW() + INTERVAL 3 DAY) ORDER BY f.scheduled_at") as $f) {
            $ts = strtotime($f['scheduled_at']);
            $sev = $ts < time() ? 'overdue' : (date('Y-m-d', $ts) === date('Y-m-d') ? 'today' : 'soon');
            $kindLabel = ['meeting' => 'Meeting', 'call' => 'Call', 'followup' => 'Follow-up'][$f['kind']] ?? 'Follow-up';
            $alerts[] = [
                'key' => 'fu:' . $f['id'], 'cid' => (int)$f['contact_id'], 'type' => 'followup', 'severity' => $sev, 'icon' => $f['kind'] === 'meeting' ? 'calendar-clock' : 'phone-forwarded',
                'title' => $kindLabel . ' with ' . full_name($f) . ' — ' . $f['title'],
                'when' => fmt_dt($f['scheduled_at']), 'when_rel' => time_ago($f['scheduled_at']), 'ts' => $ts,
                'details' => array_filter(['Agenda' => $f['agenda'], 'Prep' => $f['prep_notes'], 'Where' => $f['location']]),
                'context' => $ctx((int)$f['contact_id']),
                'person' => full_name($f), 'avatar' => avatar($f, 'sm'),
                'link' => '/followups/' . $f['id'], 'done_url' => '/api/followups/' . $f['id'] . '/done',
            ];
        }

        // Commitments due within 2 days or overdue
        foreach (DB::all("SELECT m.*, c.first_name, c.last_name, c.photo FROM commitments m JOIN contacts c ON c.id = m.contact_id
                WHERE m.status = 'open' AND m.due_date IS NOT NULL AND m.due_date <= (CURDATE() + INTERVAL 2 DAY) ORDER BY m.due_date") as $m) {
            $ts = strtotime($m['due_date'] . ' 18:00');
            $sev = $m['due_date'] < date('Y-m-d') ? 'overdue' : ($m['due_date'] === date('Y-m-d') ? 'today' : 'soon');
            $alerts[] = [
                'key' => 'cm:' . $m['id'], 'cid' => (int)$m['contact_id'], 'type' => 'commitment', 'severity' => $sev, 'icon' => $m['owner'] === 'me' ? 'hand' : 'hourglass',
                'title' => ($m['owner'] === 'me' ? 'You owe ' . full_name($m) : full_name($m) . ' owes you') . ': ' . $m['title'],
                'when' => 'Due ' . fmt_date($m['due_date']), 'when_rel' => due_label($m['due_date'])[0], 'ts' => $ts,
                'details' => [], 'context' => $ctx((int)$m['contact_id']),
                'person' => full_name($m), 'avatar' => avatar($m, 'sm'),
                'link' => '/people/' . $m['contact_id'] . '#commitments', 'done_url' => '/api/commitments/' . $m['id'] . '/done',
            ];
        }

        // Opportunity next steps
        foreach (DB::all("SELECT o.*, c.first_name, c.last_name, c.photo FROM opportunities o LEFT JOIN contacts c ON c.id = o.source_contact_id
                WHERE o.stage NOT IN ('won','lost','parked') AND o.next_step_date IS NOT NULL AND o.next_step_date <= (CURDATE() + INTERVAL 1 DAY)") as $o) {
            $sev = $o['next_step_date'] < date('Y-m-d') ? 'overdue' : ($o['next_step_date'] === date('Y-m-d') ? 'today' : 'soon');
            $alerts[] = [
                'key' => 'op:' . $o['id'] . ':' . $o['next_step_date'], 'cid' => (int)$o['source_contact_id'], 'type' => 'opportunity', 'severity' => $sev, 'icon' => 'target',
                'title' => 'Next step on "' . $o['title'] . '"' . ($o['next_step'] ? ': ' . $o['next_step'] : ''),
                'when' => 'Due ' . fmt_date($o['next_step_date']), 'when_rel' => due_label($o['next_step_date'])[0], 'ts' => strtotime($o['next_step_date'] . ' 10:00'),
                'details' => array_filter(['Value' => (float)$o['value'] > 0 ? money($o['value']) : null, 'Stage' => opp_stages()[$o['stage']][0] ?? $o['stage']]),
                'context' => $o['source_contact_id'] ? $ctx((int)$o['source_contact_id']) : [],
                'person' => $o['first_name'] ? full_name($o) : '', 'avatar' => $o['first_name'] ? avatar($o, 'sm') : '',
                'link' => '/opportunities/' . $o['id'], 'done_url' => null,
            ];
        }

        // Going cold (past cadence) — re-alerts monthly
        foreach (DB::all("SELECT * FROM contacts WHERE archived = 0 AND strength >= 3 AND
                (last_contacted_at IS NULL OR last_contacted_at < (NOW() - INTERVAL cadence_days DAY)) ORDER BY strength DESC, last_contacted_at LIMIT 8") as $c) {
            $alerts[] = [
                'key' => 'cold:' . $c['id'] . ':' . date('Ym'), 'cid' => (int)$c['id'], 'type' => 'cold', 'severity' => 'nudge', 'icon' => 'snowflake',
                'title' => 'Reconnect with ' . full_name($c),
                'when' => $c['last_contacted_at'] ? 'Last touch ' . time_ago($c['last_contacted_at']) : 'Never logged a conversation',
                'when_rel' => 'every ' . $c['cadence_days'] . 'd', 'ts' => time() + 86400 * 2,
                'details' => array_filter(['Can help with' => excerpt($c['how_they_help'], 100)]),
                'context' => $ctx((int)$c['id']),
                'person' => full_name($c), 'avatar' => avatar($c, 'sm'),
                'link' => '/people/' . $c['id'], 'done_url' => null,
            ];
        }

        // Birthdays within 3 days
        foreach (DB::all("SELECT * FROM contacts WHERE archived = 0 AND birthday IS NOT NULL") as $c) {
            $bd = new \DateTime(date('Y') . substr($c['birthday'], 4));
            if ($bd < new \DateTime('today')) $bd->modify('+1 year');
            $days = (int)(new \DateTime('today'))->diff($bd)->days;
            if ($days > 3) continue;
            $alerts[] = [
                'key' => 'bd:' . $c['id'] . ':' . $bd->format('Y'), 'cid' => (int)$c['id'], 'type' => 'birthday', 'severity' => $days === 0 ? 'today' : 'soon', 'icon' => 'cake',
                'title' => full_name($c) . "'s birthday" . ($days === 0 ? ' is today 🎉' : ' in ' . $days . ' day' . ($days > 1 ? 's' : '')),
                'when' => $bd->format('D, d M'), 'when_rel' => $days === 0 ? 'Today' : 'In ' . $days . 'd', 'ts' => $bd->getTimestamp(),
                'details' => [], 'context' => [], 'person' => full_name($c), 'avatar' => avatar($c, 'sm'),
                'link' => '/people/' . $c['id'], 'done_url' => null,
            ];
        }

        // Asks with deadlines in 7 days
        foreach (DB::all("SELECT a.*, p.name pillar_name FROM asks a LEFT JOIN pillars p ON p.id = a.pillar_id
                WHERE a.status = 'open' AND a.needed_by IS NOT NULL AND a.needed_by <= (CURDATE() + INTERVAL 7 DAY)") as $a) {
            $alerts[] = [
                'key' => 'ask:' . $a['id'], 'type' => 'ask', 'severity' => $a['needed_by'] < date('Y-m-d') ? 'overdue' : 'soon', 'icon' => 'megaphone',
                'title' => 'Ask needs help: ' . $a['title'], 'when' => 'Needed by ' . fmt_date($a['needed_by']), 'when_rel' => due_label($a['needed_by'])[0],
                'ts' => strtotime($a['needed_by']), 'details' => array_filter(['Pillar' => $a['pillar_name']]), 'context' => [],
                'person' => '', 'avatar' => '', 'link' => '/asks/' . $a['id'], 'done_url' => null,
            ];
        }

        // Filter dismissed/snoozed
        $state = [];
        foreach (DB::all('SELECT * FROM alert_state') as $s) $state[$s['alert_key']] = $s;
        $alerts = array_values(array_filter($alerts, function ($a) use ($state) {
            $s = $state[$a['key']] ?? null;
            if (!$s) return true;
            if ($s['dismissed_at']) return false;
            if ($s['snoozed_until'] && strtotime($s['snoozed_until']) > time()) return false;
            return true;
        }));

        $rank = ['overdue' => 0, 'today' => 1, 'soon' => 2, 'nudge' => 3];
        usort($alerts, fn($a, $b) => [$rank[$a['severity']] ?? 9, $a['ts']] <=> [$rank[$b['severity']] ?? 9, $b['ts']]);
        return $alerts;
    }

    /** Returns a closure that loads "on me / on them / to share" context per contact (memoised). */
    private static function contextLoader(): \Closure
    {
        $cache = [];
        return function (int $cid) use (&$cache): array {
            if (isset($cache[$cid])) return $cache[$cid];
            $onMe = array_column(DB::all("SELECT title FROM commitments WHERE contact_id = ? AND owner = 'me' AND status = 'open' ORDER BY due_date IS NULL, due_date LIMIT 5", [$cid]), 'title');
            $onThem = array_column(DB::all("SELECT title FROM commitments WHERE contact_id = ? AND owner = 'them' AND status = 'open' ORDER BY due_date IS NULL, due_date LIMIT 5", [$cid]), 'title');
            $share = array_column(DB::all("SELECT title FROM share_items WHERE contact_id = ? AND direction = 'to_them' AND status = 'pending' LIMIT 5", [$cid]), 'title');
            return $cache[$cid] = array_filter(['On me' => $onMe, 'On them' => $onThem, 'To share' => $share]);
        };
    }

    public static function setState(string $key, string $action, int $days = 1): void
    {
        if ($action === 'dismiss') {
            DB::q('INSERT INTO alert_state (alert_key, dismissed_at) VALUES (?, NOW()) ON DUPLICATE KEY UPDATE dismissed_at = NOW()', [$key]);
        } else {
            $until = date('Y-m-d H:i:s', time() + 86400 * max(1, $days));
            DB::q('INSERT INTO alert_state (alert_key, snoozed_until) VALUES (?, ?) ON DUPLICATE KEY UPDATE snoozed_until = VALUES(snoozed_until)', [$key, $until]);
        }
    }
}
