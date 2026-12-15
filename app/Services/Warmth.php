<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\DB;

final class Warmth
{
    private static ?array $freq = null;

    public static function freqMap(): array
    {
        if (self::$freq === null) {
            self::$freq = [];
            foreach (DB::all('SELECT contact_id, COUNT(*) n FROM interactions WHERE occurred_at > (NOW() - INTERVAL 90 DAY) GROUP BY contact_id') as $r) {
                self::$freq[(int)$r['contact_id']] = (int)$r['n'];
            }
        }
        return self::$freq;
    }

    /** Pure scoring function (unit-tested). */
    public static function compute(?string $lastContacted, int $cadenceDays, int $interactions90d, int $strength, ?int $now = null): int
    {
        $now ??= time();
        $cadence = max(1, $cadenceDays);
        if ($lastContacted) {
            $days = max(0, ($now - strtotime($lastContacted)) / 86400);
            $recency = max(0.0, min(1.0, 1 - $days / (2 * $cadence)));
        } else {
            $recency = 0.0;
        }
        $freq = min(1.0, $interactions90d / 6);
        $str = max(1, min(5, $strength)) / 5;
        return (int) round(100 * (0.5 * $recency + 0.25 * $freq + 0.25 * $str));
    }

    public static function score(array $c): int
    {
        $f = self::freqMap()[(int)$c['id']] ?? 0;
        return self::compute($c['last_contacted_at'] ?? null, (int)($c['cadence_days'] ?? 30), $f, (int)($c['strength'] ?? 3));
    }

    public static function label(int $score): array
    {
        if ($score >= 70) return ['Hot', 'hot', '#E11D48'];
        if ($score >= 45) return ['Warm', 'warm', '#EC8F10'];
        if ($score >= 25) return ['Cooling', 'cool', '#0284C7'];
        return ['Cold', 'cold', '#64748B'];
    }

    public static function isCold(array $c): bool
    {
        if (!$c['last_contacted_at']) return true;
        return (time() - strtotime($c['last_contacted_at'])) / 86400 > (int)$c['cadence_days'];
    }

    public static function badge(array $c): string
    {
        $s = self::score($c);
        [$l, $cls] = self::label($s);
        return '<span class="warmth warmth-' . $cls . '" title="Warmth score ' . $s . '/100"><span class="warmth-dot"></span>' . $l . ' · ' . $s . '</span>';
    }
}
