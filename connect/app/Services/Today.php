<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\DB;

/** "Today" to-do list (CR-0005): the subset of alerts that need action now, plus progress and next-best-action hints. */
final class Today
{
    /**
     * Pure: pick today's items from the full alert list.
     * Order: overdue → today → reconnect nudges (capped). "soon" items are only counted, not listed.
     * @return array{items:array,open:int,done:int,total:int,pct:int,soon:int,overdue:int}
     */
    public static function build(array $alerts, int $doneToday, int $nudgeCap = 5): array
    {
        $items = []; $soon = 0; $nudges = 0; $overdue = 0;
        foreach ($alerts as $a) {
            $sev = $a['severity'] ?? '';
            if ($sev === 'overdue') { $items[] = $a; $overdue++; }
            elseif ($sev === 'today') $items[] = $a;
            elseif ($sev === 'soon') $soon++;
            elseif ($sev === 'nudge' && ($a['type'] ?? '') === 'cold' && $nudges < $nudgeCap) { $items[] = $a; $nudges++; }
        }
        $rank = ['overdue' => 0, 'today' => 1, 'nudge' => 2];
        usort($items, fn($a, $b) => [$rank[$a['severity']] ?? 9, $a['ts'] ?? 0] <=> [$rank[$b['severity']] ?? 9, $b['ts'] ?? 0]);
        $open = count(array_filter($items, fn($a) => $a['severity'] !== 'nudge')); // reconnect nudges are optional, not part of the progress bar
        $total = $open + $doneToday;
        return ['items' => $items, 'open' => $open, 'done' => $doneToday, 'total' => $total, 'pct' => $total ? (int) round(100 * $doneToday / $total) : 100, 'soon' => $soon, 'overdue' => $overdue];
    }

    /** Pure: up to 3 one-line suggestions from pre-fetched rows. */
    public static function suggestions(?array $oldestPromise, ?array $hotCold, ?array $unservedAsk): array
    {
        $out = [];
        if ($oldestPromise) $out[] = ['icon' => 'hand', 'text' => 'Keep your word: "' . $oldestPromise['title'] . '" for ' . trim($oldestPromise['first_name'] . ' ' . ($oldestPromise['last_name'] ?? '')) . ' has been open ' . max(1, (int) $oldestPromise['days']) . ' days.', 'url' => '/people/' . $oldestPromise['contact_id'] . '#commitments'];
        if ($hotCold) $out[] = ['icon' => 'snowflake', 'text' => trim($hotCold['first_name'] . ' ' . ($hotCold['last_name'] ?? '')) . ' is close (' . (int) $hotCold['strength'] . '/5) but has gone quiet. A two-line message will do.', 'url' => '/people/' . $hotCold['id']];
        if ($unservedAsk) $out[] = ['icon' => 'megaphone', 'text' => 'Ask "' . $unservedAsk['title'] . '" has no outreach yet. Shortlist people who can help.', 'url' => '/asks/' . $unservedAsk['id']];
        return $out;
    }

    public static function doneToday(): int
    {
        return (int) DB::val("SELECT COUNT(*) FROM commitments WHERE status = 'done' AND done_at >= CURDATE()")
             + (int) DB::val("SELECT COUNT(*) FROM followups WHERE status = 'done' AND scheduled_at >= CURDATE() AND scheduled_at < CURDATE() + INTERVAL 1 DAY");
    }

    public static function hints(): array
    {
        return self::suggestions(
            DB::one("SELECT m.title, m.contact_id, c.first_name, c.last_name, DATEDIFF(CURDATE(), DATE(m.created_at)) days FROM commitments m JOIN contacts c ON c.id = m.contact_id WHERE m.owner = 'me' AND m.status = 'open' ORDER BY m.created_at LIMIT 1"),
            DB::one("SELECT * FROM contacts WHERE archived = 0 AND strength >= 4 AND (last_contacted_at IS NULL OR last_contacted_at < NOW() - INTERVAL cadence_days DAY) ORDER BY strength DESC, last_contacted_at LIMIT 1"),
            DB::one("SELECT a.* FROM asks a WHERE a.status = 'open' AND NOT EXISTS (SELECT 1 FROM ask_contacts ac WHERE ac.ask_id = a.id) ORDER BY a.needed_by IS NULL, a.needed_by LIMIT 1"));
    }
}
