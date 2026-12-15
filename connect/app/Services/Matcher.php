<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\DB;

final class Matcher
{
    private const STOP = ['a','an','the','and','or','for','to','of','in','on','with','who','can','help','me','my','need','someone','is','are','be','at','by','we','our','i'];

    public static function tokens(string $q): array
    {
        $q = mb_strtolower($q);
        $parts = preg_split('/[^\p{L}\p{N}\+#\.-]+/u', $q) ?: [];
        $out = [];
        foreach ($parts as $p) {
            $p = trim($p, '.-');
            if (mb_strlen($p) < 2 || in_array($p, self::STOP, true)) continue;
            $out[$p] = true;
        }
        return array_keys($out);
    }

    /** Score one contact profile (pure, unit-tested). $fields: expertise, how_they_help, what_they_do, tags, role, org, city, notes; $pillarIds: ids */
    public static function scoreProfile(array $tokens, array $fields, array $pillarIds, ?int $pillarId): float
    {
        $weights = ['expertise' => 3, 'how_they_help' => 3, 'what_they_do' => 2, 'tags' => 2, 'role' => 1, 'org' => 1, 'city' => 1, 'notes' => 0.5];
        $score = 0.0;
        foreach ($tokens as $t) {
            foreach ($weights as $f => $w) {
                $hay = mb_strtolower((string)($fields[$f] ?? ''));
                if ($hay !== '' && str_contains($hay, $t)) $score += $w;
            }
        }
        if ($pillarId && in_array($pillarId, $pillarIds, true)) $score += 4;
        return $score;
    }

    public static function match(string $query, ?int $pillarId = null, int $limit = 12): array
    {
        $tokens = self::tokens($query);
        if (!$tokens && !$pillarId) return [];
        $rows = DB::all("SELECT c.*, o.name org_name,
                (SELECT GROUP_CONCAT(t.name SEPARATOR ' ') FROM contact_tags ct JOIN tags t ON t.id = ct.tag_id WHERE ct.contact_id = c.id) tag_names,
                (SELECT GROUP_CONCAT(cp.pillar_id) FROM contact_pillars cp WHERE cp.contact_id = c.id) pillar_ids
            FROM contacts c LEFT JOIN organisations o ON o.id = c.org_id WHERE c.archived = 0");
        $out = [];
        $hubIds = $pillarId ? Hubs::ids($pillarId) : [];
        foreach ($rows as $c) {
            $pids = array_map('intval', array_filter(explode(',', (string)$c['pillar_ids'])));
            if ($pillarId && array_intersect($hubIds, $pids)) $pids[] = $pillarId; // sub-hub membership counts for the parent hub
            $raw = self::scoreProfile($tokens, [
                'expertise' => $c['expertise'], 'how_they_help' => $c['how_they_help'], 'what_they_do' => $c['what_they_do'],
                'tags' => $c['tag_names'], 'role' => $c['role'], 'org' => $c['org_name'], 'city' => $c['city'], 'notes' => $c['notes'],
            ], $pids, $pillarId);
            if ($raw <= 0) continue;
            $warm = Warmth::score($c);
            $final = $raw * (0.5 + 0.5 * $warm / 100) * (0.8 + 0.1 * (int)$c['strength']);
            $c['match_score'] = round($final, 1);
            $c['warmth'] = $warm;
            $c['matched_on'] = self::why($tokens, $c);
            $out[] = $c;
        }
        usort($out, fn($a, $b) => $b['match_score'] <=> $a['match_score']);
        return array_slice($out, 0, $limit);
    }

    private static function why(array $tokens, array $c): array
    {
        $why = [];
        foreach (['expertise' => 'expertise', 'how_they_help' => 'can help', 'what_they_do' => 'work', 'tag_names' => 'tags', 'role' => 'role'] as $f => $label) {
            foreach ($tokens as $t) {
                if (str_contains(mb_strtolower((string)($c[$f] ?? '')), $t)) { $why[] = $t; }
            }
        }
        return array_values(array_unique($why));
    }
}
