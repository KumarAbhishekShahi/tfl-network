<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\DB;

/**
 * Lightweight graph store (CR-0003, ADR-004).
 *  - Nodes: "me", hubs ("p<id>"), people ("c<id>"). Edges: direct (me→person), helps (person→hub), referral (referrer→person).
 *  - The adjacency list is materialised in `graph_edges`; a pre-computed layout (x,y per node) is cached in `graph_cache`.
 *  - Both are rebuilt automatically when `signature()` changes, so callers never think about staleness.
 *  - Layout is deterministic and server-side: hubs on a ring sized to their clusters, people on a sunflower spiral around
 *    their primary hub. The browser draws final positions — no physics.
 */
final class Graph
{
    /** Bump when layout/payload code changes so cached graphs rebuild on deploy. */
    public const LAYOUT_VERSION = 2;

    private static ?array $mem = null;

    /** Cheap fingerprint of everything that influences the graph. */
    public static function signature(): string
    {
        $a = DB::one('SELECT COUNT(*) n, COALESCE(MAX(updated_at),0) u, COALESCE(SUM(archived),0) a, COALESCE(MAX(last_contacted_at),0) l, COALESCE(SUM(strength),0) s, COUNT(referred_by_id) r FROM contacts');
        $b = DB::one('SELECT COUNT(*) n, COALESCE(SUM(contact_id*pillar_id),0) x FROM contact_pillars');
        $c = DB::one('SELECT COUNT(*) n, COALESCE(SUM(archived),0) a, COALESCE(SUM(COALESCE(parent_id,0)),0) p, COALESCE(MAX(sort_order),0) o, MD5(GROUP_CONCAT(name,color ORDER BY id)) h FROM pillars');
        return md5(json_encode([self::LAYOUT_VERSION, $a, $b, $c, date('Y-m-d')]));
    }

    /** Full cached payload: ['sig','nodes'=>[key=>node],'edges'=>[[from,to,kind,w]],'order'=>[people keys by importance]] */
    public static function load(): array
    {
        $sig = self::signature();
        if (self::$mem && self::$mem['sig'] === $sig) return self::$mem;
        $row = DB::one('SELECT sig, payload FROM graph_cache WHERE k = ?', ['main']);
        if ($row && $row['sig'] === $sig) { $d = json_decode($row['payload'], true); if (is_array($d)) return self::$mem = $d; }
        return self::rebuild();
    }

    public static function rebuild(): array
    {
        $g = self::build();
        $g['sig'] = self::signature();
        DB::pdo()->beginTransaction();
        try {
            DB::q('DELETE FROM graph_edges');
            foreach (array_chunk($g['edges'], 400) as $chunk) {
                $sql = 'INSERT IGNORE INTO graph_edges (from_key,to_key,kind,weight) VALUES ' . implode(',', array_fill(0, count($chunk), '(?,?,?,?)'));
                DB::q($sql, array_merge(...array_map(fn($e) => [$e[0], $e[1], $e[2], $e[3]], $chunk)));
            }
            DB::q('INSERT INTO graph_cache (k,sig,payload) VALUES (?,?,?) ON DUPLICATE KEY UPDATE sig = VALUES(sig), payload = VALUES(payload)', ['main', $g['sig'], json_encode($g, JSON_UNESCAPED_UNICODE)]);
            DB::pdo()->commit();
        } catch (\Throwable $e) { DB::pdo()->rollBack(); throw $e; }
        return self::$mem = $g;
    }

    /** Pure graph construction + layout from DB rows. */
    private static function build(): array
    {
        $hubs = pillars(); // active, tree-ordered
        $hubIds = array_map(fn($h) => (int)$h['id'], $hubs);
        $contacts = DB::all('SELECT c.id, c.first_name, c.last_name, c.role, c.strength, c.cadence_days, c.last_contacted_at, c.referred_by_id, c.photo, o.name org_name
                             FROM contacts c LEFT JOIN organisations o ON o.id = c.org_id WHERE c.archived = 0');
        $tags = [];
        foreach (DB::all('SELECT contact_id, pillar_id FROM contact_pillars') as $r) if (in_array((int)$r['pillar_id'], $hubIds, true)) $tags[(int)$r['contact_id']][] = (int)$r['pillar_id'];
        $people = [];
        foreach ($contacts as $c) {
            $cid = (int)$c['id'];
            $mine = $tags[$cid] ?? [];
            $primary = $mine ? self::primary($mine, $hubIds) : 0;
            $w = Warmth::score($c);
            $people[$cid] = ['id' => $cid, 'name' => full_name($c), 'role' => (string)$c['role'], 'org' => (string)$c['org_name'], 'photo' => (string)$c['photo'],
                'strength' => (int)$c['strength'], 'warmth' => $w, 'hubs' => $mine, 'primary' => $primary, 'ref' => (int)$c['referred_by_id']];
        }
        // importance order: closeness first, then warmth
        $order = array_keys($people);
        usort($order, fn($a, $b) => [$people[$b]['strength'], $people[$b]['warmth'], $a] <=> [$people[$a]['strength'], $people[$a]['warmth'], $b]);

        // clusters = hubs that have people + 0 for unassigned
        $clusters = [];
        foreach ($order as $cid) $clusters[$people[$cid]['primary']][] = $cid;
        $layout = self::layout(array_map('count', $clusters), $hubIds);

        $nodes = ['me' => ['id' => 'me', 'g' => 'me', 'label' => 'You', 'x' => 0, 'y' => 0]];
        foreach ($hubs as $h) {
            $pos = $layout['centres'][(int)$h['id']] ?? ['x' => 0, 'y' => 0];
            $nodes['p' . $h['id']] = ['id' => 'p' . $h['id'], 'g' => 'hub', 'label' => (string)$h['name'], 'color' => $h['color'], 'url' => '/pillars/' . $h['slug'],
                'x' => round($pos['x'], 1), 'y' => round($pos['y'], 1), 'depth' => (int)$h['depth']];
        }
        foreach ($clusters as $hid => $ids) {
            $centre = $layout['centres'][$hid] ?? ['x' => 0, 'y' => 0];
            foreach ($ids as $i => $cid) {
                [$dx, $dy] = self::spiral($i);
                $p = $people[$cid];
                $nodes['c' . $cid] = ['id' => 'c' . $cid, 'g' => 'person', 'label' => $p['name'], 'x' => round($centre['x'] + $dx, 1), 'y' => round($centre['y'] + $dy, 1),
                    'size' => 8 + $p['strength'] * 2, 'warmth' => $p['warmth'], 'photo' => $p['photo'], 'hub' => $hid, 'url' => '/people/' . $cid, 's' => $p['strength']];
            }
        }
        $edges = [];
        foreach ($people as $cid => $p) {
            if ($p['ref'] && isset($people[$p['ref']])) $edges[] = ['c' . $p['ref'], 'c' . $cid, 'referral', 2];
            else $edges[] = ['me', 'c' . $cid, 'direct', max(1, $p['strength'] - 1)];
            foreach ($p['hubs'] as $hid) $edges[] = ['c' . $cid, 'p' . $hid, 'helps', 1];
        }
        foreach ($hubs as $h) if ($h['parent_id'] && in_array((int)$h['parent_id'], $hubIds, true)) $edges[] = ['p' . $h['parent_id'], 'p' . $h['id'], 'sub', 3];
        foreach ($hubs as $h) if (!$h['parent_id']) $edges[] = ['me', 'p' . $h['id'], 'hub', 3];
        return ['nodes' => $nodes, 'edges' => $edges, 'order' => array_map(fn($i) => 'c' . $i, $order)];
    }

    /** Primary hub of a person = the deepest tagged hub with the lowest list position (sub-hubs beat their parent). */
    public static function primary(array $mine, array $hubIdsInOrder): int
    {
        $best = null; $bestPos = PHP_INT_MAX;
        foreach ($mine as $id) { $pos = array_search($id, $hubIdsInOrder, true); if ($pos !== false && $pos < $bestPos) { $best = $id; $bestPos = $pos; } }
        $rows = pillars();
        // prefer a sub-hub over its own parent when both are tagged
        foreach ($rows as $r) if (in_array((int)$r['id'], $mine, true) && $r['parent_id'] && in_array((int)$r['parent_id'], $mine, true)) return (int)$r['id'];
        return (int)$best;
    }

    /** Sunflower spiral offset for the i-th member of a cluster (starts clear of the hub label). */
    public static function spiral(int $i): array
    {
        $r = 115 + 34 * sqrt($i); $a = $i * 2.399963229728653; // golden angle
        return [$r * cos($a), $r * sin($a)];
    }

    /**
     * Pure layout: place cluster centres on a ring sized to the clusters.
     * @param array<int,int> $sizes hubId (0 = unassigned) => member count
     * @param int[] $hubIds all active hub ids (empty hubs still get a slot so they remain visible)
     * @return array{centres:array<int,array{x:float,y:float}>,radius:float}
     */
    public static function layout(array $sizes, array $hubIds): array
    {
        $slots = [];
        foreach ($hubIds as $id) $slots[$id] = $sizes[$id] ?? 0;
        if (!empty($sizes[0])) $slots[0] = $sizes[0];
        $rad = fn(int $n) => 115 + 34 * sqrt($n) + 60;
        $total = 0.0; foreach ($slots as $n) $total += 2 * $rad($n);
        $R = max(340.0, $total / (2 * M_PI));
        $centres = []; $acc = 0.0;
        foreach ($slots as $id => $n) {
            $w = 2 * $rad($n);
            $ang = -M_PI / 2 + (($acc + $w / 2) / max(1.0, $total)) * 2 * M_PI;
            $centres[$id] = ['x' => $R * cos($ang), 'y' => $R * sin($ang)];
            $acc += $w;
        }
        return ['centres' => $centres, 'radius' => $R];
    }

    /**
     * Subset for the browser. $pillarIds filters to those hubs (+ their people); $limit caps people (0 = everyone).
     * @return array{nodes:array,edges:array,total:int,shown:int}
     */
    public static function view(?array $pillarIds, int $limit): array
    {
        $g = self::load();
        $hubKeys = []; foreach ($g['nodes'] as $k => $n) if ($n['g'] === 'hub') $hubKeys[$k] = true;
        $want = null;
        if ($pillarIds) { $want = []; foreach ($pillarIds as $id) $want['p' . $id] = true; }
        $people = [];
        foreach ($g['order'] as $k) {
            $n = $g['nodes'][$k] ?? null; if (!$n) continue;
            $people[] = $k;
        }
        if ($want) {
            $tagged = [];
            foreach ($g['edges'] as $e) if ($e[2] === 'helps' && isset($want[$e[1]])) $tagged[$e[0]] = true;
            $people = array_values(array_filter($people, fn($k) => isset($tagged[$k])));
        }
        $total = count($people);
        if ($limit > 0) $people = array_slice($people, 0, $limit);
        $keep = ['me' => true];
        foreach ($hubKeys as $k => $_) if (!$want || isset($want[$k])) $keep[$k] = true;
        foreach ($people as $k) $keep[$k] = true;
        $nodes = []; foreach ($keep as $k => $_) if (isset($g['nodes'][$k])) $nodes[] = self::wire($g['nodes'][$k]);
        $edges = [];
        foreach ($g['edges'] as $e) {
            if (!isset($keep[$e[0]], $keep[$e[1]])) continue;
            if ($limit === 0 && $e[2] === 'direct') continue; // hide the "everyone ↔ you" spokes in full view
            $edges[] = ['f' => $e[0], 't' => $e[1], 'k' => $e[2], 'w' => $e[3]];
        }
        return ['nodes' => $nodes, 'edges' => $edges, 'total' => $total, 'shown' => count($people)];
    }

    private static function wire(array $n): array
    {
        if ($n['g'] === 'person') $n['img'] = $n['photo'] ? '/uploads/' . $n['photo'] : '';
        unset($n['photo']);
        return $n;
    }

    /** Neighbours of a node via the materialised adjacency list (O(degree)). */
    public static function neighbours(string $key, int $limit = 40): array
    {
        if (!preg_match('/^(me|[pc]\d+)$/', $key)) return ['nodes' => [], 'edges' => []];
        $g = self::load();
        $rows = DB::all('SELECT from_key, to_key, kind, weight FROM graph_edges WHERE from_key = ? OR to_key = ? LIMIT 400', [$key, $key]);
        $nodes = []; $edges = []; $n = 0;
        usort($rows, fn($a, $b) => ($g['nodes'][$b['from_key'] === $key ? $b['to_key'] : $b['from_key']]['s'] ?? 0) <=> ($g['nodes'][$a['from_key'] === $key ? $a['to_key'] : $a['from_key']]['s'] ?? 0));
        foreach ($rows as $r) {
            $other = $r['from_key'] === $key ? $r['to_key'] : $r['from_key'];
            if (!isset($g['nodes'][$other]) || $other === 'me' || ++$n > $limit) continue;
            $nodes[] = self::wire($g['nodes'][$other]);
            $edges[] = ['f' => $r['from_key'], 't' => $r['to_key'], 'k' => $r['kind'], 'w' => (int)$r['weight']];
        }
        return ['nodes' => $nodes, 'edges' => $edges];
    }

    /** People-only connections for a profile: who introduced them, who they introduced, same organisation. */
    public static function connectionsOf(int $cid): array
    {
        $c = DB::one('SELECT id, referred_by_id, org_id FROM contacts WHERE id = ?', [$cid]);
        if (!$c) return [];
        $out = [];
        if ($c['referred_by_id']) foreach (DB::all('SELECT * FROM contacts WHERE id = ? AND archived = 0', [$c['referred_by_id']]) as $r) $out['Introduced by'][] = $r;
        $out['Introduced'] = DB::all('SELECT * FROM contacts WHERE referred_by_id = ? AND archived = 0 ORDER BY strength DESC LIMIT 12', [$cid]);
        if ($c['org_id']) $out['Same organisation'] = DB::all('SELECT * FROM contacts WHERE org_id = ? AND id <> ? AND archived = 0 ORDER BY strength DESC LIMIT 12', [$c['org_id'], $cid]);
        return array_filter($out);
    }

    public static function find(string $q, int $limit = 8): array
    {
        $q = trim($q); if ($q === '') return [];
        $g = self::load(); $out = []; $ql = mb_strtolower($q);
        foreach ($g['order'] as $k) {
            $n = $g['nodes'][$k] ?? null;
            if ($n && str_contains(mb_strtolower($n['label']), $ql)) { $out[] = self::wire($n); if (count($out) >= $limit) break; }
        }
        return $out;
    }
}
