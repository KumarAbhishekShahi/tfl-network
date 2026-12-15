<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\DB;

final class Contacts
{
    public const FIELDS = ['first_name','last_name','role','city','phone','whatsapp','email','linkedin','website','how_met',
        'what_they_do','expertise','how_they_help','how_i_help','notes'];

    public static function save(array $in, ?int $id = null): int
    {
        $data = [];
        foreach (self::FIELDS as $f) $data[$f] = nullable(trim((string)($in[$f] ?? '')));
        $data['first_name'] = $data['first_name'] ?? '';
        if ($data['first_name'] === '') throw new \InvalidArgumentException('First name is required.');
        if ($data['email'] && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) throw new \InvalidArgumentException('Email looks invalid.');
        foreach (['linkedin', 'website'] as $u) {
            if ($data[$u] && !preg_match('#^https?://#i', $data[$u])) $data[$u] = 'https://' . $data[$u];
        }
        $data['strength'] = max(1, min(5, (int)($in['strength'] ?? 3)));
        $data['cadence_days'] = max(1, min(730, (int)($in['cadence_days'] ?? 30)));
        $data['birthday'] = nullable($in['birthday'] ?? null);
        $ref = int_or_null($in['referred_by_id'] ?? null);
        $data['referred_by_id'] = ($ref && $ref !== $id) ? $ref : null;
        if (isset($in['email_optout_present'])) $data['email_optout'] = empty($in['email_optout']) ? 0 : 1; // only the full edit form sends this
        $data['org_id'] = self::orgId((string)($in['org_name'] ?? ''));

        return DB::tx(function () use ($data, $id, $in) {
            if ($id) { DB::update('contacts', $id, $data); } else { $id = DB::insert('contacts', $data); }
            self::syncTags($id, (string)($in['tags'] ?? ''));
            self::syncPillars($id, (array)($in['pillars'] ?? []));
            return $id;
        });
    }

    public static function orgId(string $name): ?int
    {
        $name = trim($name);
        if ($name === '') return null;
        $id = DB::val('SELECT id FROM organisations WHERE name = ?', [$name]);
        return $id ? (int)$id : DB::insert('organisations', ['name' => $name]);
    }

    public static function syncTags(int $cid, string $csv): void
    {
        DB::q('DELETE FROM contact_tags WHERE contact_id = ?', [$cid]);
        $names = array_unique(array_filter(array_map(fn($t) => mb_strtolower(trim($t)), explode(',', $csv))));
        foreach ($names as $n) {
            $n = mb_substr($n, 0, 60);
            DB::q('INSERT IGNORE INTO tags (name) VALUES (?)', [$n]);
            $tid = (int) DB::val('SELECT id FROM tags WHERE name = ?', [$n]);
            DB::q('INSERT IGNORE INTO contact_tags (contact_id, tag_id) VALUES (?, ?)', [$cid, $tid]);
        }
        DB::q('DELETE t FROM tags t LEFT JOIN contact_tags ct ON ct.tag_id = t.id WHERE ct.tag_id IS NULL');
    }

    public static function syncPillars(int $cid, array $ids): void
    {
        DB::q('DELETE FROM contact_pillars WHERE contact_id = ?', [$cid]);
        foreach (array_unique(array_map('intval', $ids)) as $pid) {
            if ($pid > 0) DB::q('INSERT IGNORE INTO contact_pillars (contact_id, pillar_id) VALUES (?, ?)', [$cid, $pid]);
        }
    }

    public static function tags(int $cid): array
    {
        return array_column(DB::all('SELECT t.name FROM tags t JOIN contact_tags ct ON ct.tag_id = t.id WHERE ct.contact_id = ? ORDER BY t.name', [$cid]), 'name');
    }

    public static function pillarIds(int $cid): array
    {
        return array_map('intval', array_column(DB::all('SELECT pillar_id FROM contact_pillars WHERE contact_id = ?', [$cid]), 'pillar_id'));
    }

    public static function find(int $id): ?array
    {
        return DB::one('SELECT c.*, o.name org_name, r.first_name ref_first, r.last_name ref_last
            FROM contacts c LEFT JOIN organisations o ON o.id = c.org_id LEFT JOIN contacts r ON r.id = c.referred_by_id WHERE c.id = ?', [$id]);
    }

    public static function options(): array
    {
        return DB::all("SELECT id, first_name, last_name, photo FROM contacts WHERE archived = 0 ORDER BY first_name, last_name");
    }

    public static function touch(int $cid, string $when): void
    {
        DB::q('UPDATE contacts SET last_contacted_at = GREATEST(COALESCE(last_contacted_at, ?), ?) WHERE id = ?', [$when, $when, $cid]);
    }
}
