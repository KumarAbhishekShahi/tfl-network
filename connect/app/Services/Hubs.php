<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\DB;

/** Hub (pillar) tree helpers and validation. Pure functions are unit-tested. */
final class Hubs
{
    /** Order rows as tree and annotate depth + label. Orphans (missing/archived parent) are treated as top level. */
    public static function flat(array $rows): array
    {
        $byParent = []; $ids = array_column($rows, 'id');
        foreach ($rows as $r) {
            $pid = $r['parent_id'] ?? null;
            $byParent[($pid && in_array($pid, $ids, false)) ? (int)$pid : 0][] = $r;
        }
        $out = [];
        $walk = function (int $parent, int $depth, string $prefix) use (&$walk, &$out, $byParent) {
            foreach ($byParent[$parent] ?? [] as $r) {
                $out[] = $r + ['depth' => $depth, 'label' => $prefix . $r['name']];
                $walk((int)$r['id'], $depth + 1, $prefix . $r['name'] . ' › ');
            }
        };
        $walk(0, 0, '');
        return $out;
    }

    /** $id plus all descendant ids (cycle-safe). */
    public static function descendantIds(array $rows, int $id): array
    {
        $out = [$id]; $queue = [$id];
        while ($queue) {
            $cur = array_shift($queue);
            foreach ($rows as $r) {
                $rid = (int)$r['id'];
                if ((int)($r['parent_id'] ?? 0) === $cur && !in_array($rid, $out, true)) { $out[] = $rid; $queue[] = $rid; }
            }
        }
        return $out;
    }

    public static function ids(int $id): array
    {
        return self::descendantIds(DB::all('SELECT id, parent_id FROM pillars'), $id);
    }

    public static function slugify(string $s): string
    {
        $s = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $s) ?? ''));
        return substr(trim($s, '-'), 0, 40);
    }

    /** Validate and normalise a hub form. Throws InvalidArgumentException with a user-facing message. */
    public static function validate(array $in, ?array $existing, array $allRows): array
    {
        $name = trim((string)($in['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 80) throw new \InvalidArgumentException('Give the hub a name (up to 80 characters).');
        $color = (string)($in['color'] ?? '#1F51C6');
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) throw new \InvalidArgumentException('Colour must look like #1F51C6.');
        $icon = (string)($in['icon'] ?? 'sparkles');
        if (!in_array($icon, hub_icons(), true)) throw new \InvalidArgumentException('Pick an icon from the list.');
        $site = preg_replace('#^https?://#i', '', trim((string)($in['subdomain'] ?? '')));
        $site = rtrim((string)$site, '/');
        if ($site !== '' && !preg_match('#^[a-z0-9]([a-z0-9.-]*[a-z0-9])?(/[A-Za-z0-9._~\-/]*)?$#i', $site)) throw new \InvalidArgumentException('Site address looks invalid (example: thefinalleap.top or academy.thefinalleap.top).');
        $parent = int_or_null($in['parent_id'] ?? null);
        if ($parent !== null) {
            $found = false; foreach ($allRows as $r) if ((int)$r['id'] === $parent) $found = true;
            if (!$found) throw new \InvalidArgumentException('Parent hub does not exist.');
            if ($existing && in_array($parent, self::descendantIds($allRows, (int)$existing['id']), true)) throw new \InvalidArgumentException('A hub cannot sit under itself or one of its own sub-hubs.');
            foreach ($allRows as $r) if ((int)$r['id'] === $parent && !empty($r['parent_id'])) throw new \InvalidArgumentException('Hubs can be nested one level only (hub → sub-hub).');
            if ($existing && count(self::descendantIds($allRows, (int)$existing['id'])) > 1) throw new \InvalidArgumentException('This hub has sub-hubs, so it must stay top level.');
        }
        $slug = $existing['slug'] ?? self::slugify((string)($in['slug'] ?? '') ?: $name);
        if ($slug === '') throw new \InvalidArgumentException('Could not make a web-safe short name; use letters or numbers.');
        if (!$existing) foreach ($allRows as $r) if ($r['slug'] === $slug) throw new \InvalidArgumentException("A hub with the short name '$slug' already exists.");
        return ['slug' => $slug, 'name' => $name, 'color' => $color, 'icon' => $icon, 'subdomain' => $site, 'parent_id' => $parent,
                'tagline' => nullable(trim((string)($in['tagline'] ?? ''))), 'goal' => nullable(trim((string)($in['goal'] ?? '')))];
    }

    /** True if nothing references the hub (safe to hard delete). */
    public static function isEmpty(int $id): bool
    {
        foreach (['contact_pillars', 'opportunities', 'asks', 'projects', 'interactions', 'referrals'] as $t)
            if ((int) DB::val("SELECT COUNT(*) FROM $t WHERE pillar_id = ?", [$id]) > 0) return false;
        return (int) DB::val('SELECT COUNT(*) FROM pillars WHERE parent_id = ?', [$id]) === 0;
    }
}
