<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{DB, View};
use App\Services\{Warmth, Matcher, Hubs};

final class PillarController
{
    public function index(): void
    {
        $cards = [];
        foreach (pillars() as $p) {
            if ($p['depth'] > 0) continue;
            $kids = array_values(array_filter(pillars(), fn($k) => (int)$k['parent_id'] === (int)$p['id']));
            $cards[] = $p + $this->stats((int)$p['id']) + ['kids' => $kids];
        }
        View::render('pillars/index', ['title' => 'Pillars', 'cards' => $cards, 'archived' => DB::all('SELECT * FROM pillars WHERE archived = 1 ORDER BY name')]);
    }

    public function show(string $slug): void
    {
        $p = DB::one('SELECT * FROM pillars WHERE slug = ?', [$slug]);
        if (!$p) { http_response_code(404); View::render('errors/404', ['title' => 'Not found']); return; }
        $pid = (int)$p['id'];
        $ids = Hubs::ids($pid); $in = implode(',', array_map('intval', $ids)); // ints from DB only
        $helpers = DB::all("SELECT c.*, o.name org_name FROM contacts c LEFT JOIN organisations o ON o.id = c.org_id
            WHERE c.archived = 0 AND c.id IN (SELECT contact_id FROM contact_pillars WHERE pillar_id IN ($in))");
        foreach ($helpers as &$h) $h['warmth'] = Warmth::score($h);
        unset($h);
        usort($helpers, fn($a, $b) => $b['warmth'] <=> $a['warmth']);
        $asks = DB::all("SELECT * FROM asks WHERE pillar_id IN ($in) ORDER BY status = 'open' DESC, needed_by IS NULL, needed_by");
        foreach ($asks as &$a) $a['matches'] = $a['status'] === 'open' ? array_slice(Matcher::match(($a['keywords'] ?? '') . ' ' . $a['title'], (int)$a['pillar_id'], 4), 0, 4) : [];
        unset($a);
        $parent = $p['parent_id'] ? pillar_by_id($p['parent_id']) : null;
        $kids = array_values(array_filter(pillars(), fn($k) => (int)$k['parent_id'] === $pid));
        View::render('pillars/show', ['title' => $p['name'], 'p' => $p, 'parent' => $parent, 'kids' => $kids, 'stats' => $this->stats($pid), 'helpers' => $helpers, 'asks' => $asks,
            'opps' => DB::all("SELECT o.*, c.first_name, c.last_name, c.photo FROM opportunities o LEFT JOIN contacts c ON c.id = o.source_contact_id WHERE o.pillar_id IN ($in) ORDER BY FIELD(o.stage,'proposal','discussing','contacted','identified','won','parked','lost')"),
            'projects' => DB::all("SELECT * FROM projects WHERE pillar_id IN ($in)"),
            'recent' => DB::all("SELECT i.*, c.first_name, c.last_name, c.photo FROM interactions i JOIN contacts c ON c.id = i.contact_id WHERE i.pillar_id IN ($in) ORDER BY occurred_at DESC LIMIT 6"),
            'parents' => DB::all('SELECT id, name FROM pillars WHERE parent_id IS NULL AND archived = 0 AND id <> ? ORDER BY sort_order, id', [$pid])]);
    }

    public function store(): void
    {
        try {
            $row = Hubs::validate($_POST, null, DB::all('SELECT id, slug, parent_id FROM pillars'));
        } catch (\InvalidArgumentException $e) { flash($e->getMessage(), 'error'); redirect('/pillars'); }
        $row['sort_order'] = (int) DB::val('SELECT COALESCE(MAX(sort_order),0) + 1 FROM pillars');
        DB::insert('pillars', $row);
        flash('Hub "' . $row['name'] . '" added.'); redirect('/pillars/' . rawurlencode($row['slug']));
    }

    public function update(string $slug): void
    {
        $cur = DB::one('SELECT * FROM pillars WHERE slug = ?', [$slug]);
        if (!$cur) { http_response_code(404); View::render('errors/404', ['title' => 'Not found']); return; }
        try {
            $row = Hubs::validate($_POST, $cur, DB::all('SELECT id, slug, parent_id FROM pillars'));
        } catch (\InvalidArgumentException $e) { flash($e->getMessage(), 'error'); redirect('/pillars/' . rawurlencode($slug)); }
        unset($row['slug']);
        DB::update('pillars', (int)$cur['id'], $row);
        flash('Hub updated.'); redirect('/pillars/' . rawurlencode($slug));
    }

    public function archive(string $slug): void
    {
        $cur = DB::one('SELECT * FROM pillars WHERE slug = ?', [$slug]);
        if (!$cur) { http_response_code(404); View::render('errors/404', ['title' => 'Not found']); return; }
        $to = $cur['archived'] ? 0 : 1;
        DB::update('pillars', (int)$cur['id'], ['archived' => $to]);
        flash($to ? 'Hub archived. Its history is kept; it no longer appears in pickers.' : 'Hub restored.'); redirect($to ? '/pillars' : '/pillars/' . rawurlencode($slug));
    }

    public function destroy(string $slug): void
    {
        $cur = DB::one('SELECT * FROM pillars WHERE slug = ?', [$slug]);
        if (!$cur) { http_response_code(404); View::render('errors/404', ['title' => 'Not found']); return; }
        if (Hubs::isEmpty((int)$cur['id'])) { DB::q('DELETE FROM pillars WHERE id = ?', [$cur['id']]); flash('Hub deleted.'); redirect('/pillars'); }
        DB::update('pillars', (int)$cur['id'], ['archived' => 1]);
        flash('This hub has people, deals or history attached, so it was archived instead of deleted.'); redirect('/pillars');
    }

    private function stats(int $pid): array
    {
        $in = implode(',', array_map('intval', Hubs::ids($pid)));
        $helpers = (int) DB::val("SELECT COUNT(DISTINCT contact_id) FROM contact_pillars WHERE pillar_id IN ($in)");
        $open = (int) DB::val("SELECT COUNT(*) FROM opportunities WHERE pillar_id IN ($in) AND stage NOT IN ('won','lost','parked')");
        $value = (float) DB::val("SELECT COALESCE(SUM(value),0) FROM opportunities WHERE pillar_id IN ($in) AND stage NOT IN ('won','lost','parked')");
        $won = (int) DB::val("SELECT COUNT(*) FROM opportunities WHERE pillar_id IN ($in) AND stage = 'won'");
        $asks = (int) DB::val("SELECT COUNT(*) FROM asks WHERE pillar_id IN ($in) AND status = 'open'");
        $touch = (int) DB::val("SELECT COUNT(*) FROM interactions WHERE pillar_id IN ($in) AND occurred_at > NOW() - INTERVAL 30 DAY");
        $health = (int) round(100 * (0.3 * min(1, $helpers / 5) + 0.3 * min(1, $open / 3) + 0.25 * min(1, $touch / 4) + 0.15 * min(1, $won / 1)));
        return compact('helpers', 'open', 'value', 'won', 'asks', 'touch', 'health');
    }
}
