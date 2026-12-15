<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{DB, View};
use App\Services\{Warmth, Matcher};

final class PillarController
{
    public function index(): void
    {
        $cards = [];
        foreach (pillars() as $p) $cards[] = $p + $this->stats((int)$p['id']);
        View::render('pillars/index', ['title' => 'Pillars', 'cards' => $cards]);
    }

    public function show(string $slug): void
    {
        $p = DB::one('SELECT * FROM pillars WHERE slug = ?', [$slug]);
        if (!$p) { http_response_code(404); View::render('errors/404', ['title' => 'Not found']); return; }
        $pid = (int)$p['id'];
        $helpers = DB::all('SELECT c.*, o.name org_name FROM contacts c JOIN contact_pillars cp ON cp.contact_id = c.id LEFT JOIN organisations o ON o.id = c.org_id WHERE cp.pillar_id = ? AND c.archived = 0', [$pid]);
        foreach ($helpers as &$h) $h['warmth'] = Warmth::score($h);
        unset($h);
        usort($helpers, fn($a, $b) => $b['warmth'] <=> $a['warmth']);
        $asks = DB::all("SELECT * FROM asks WHERE pillar_id = ? ORDER BY status = 'open' DESC, needed_by IS NULL, needed_by", [$pid]);
        foreach ($asks as &$a) $a['matches'] = $a['status'] === 'open' ? array_slice(Matcher::match(($a['keywords'] ?? '') . ' ' . $a['title'], $pid, 4), 0, 4) : [];
        unset($a);
        View::render('pillars/show', ['title' => $p['name'], 'p' => $p, 'stats' => $this->stats($pid), 'helpers' => $helpers, 'asks' => $asks,
            'opps' => DB::all('SELECT o.*, c.first_name, c.last_name, c.photo FROM opportunities o LEFT JOIN contacts c ON c.id = o.source_contact_id WHERE o.pillar_id = ? ORDER BY FIELD(o.stage,"proposal","discussing","contacted","identified","won","parked","lost")', [$pid]),
            'projects' => DB::all('SELECT * FROM projects WHERE pillar_id = ?', [$pid]),
            'recent' => DB::all('SELECT i.*, c.first_name, c.last_name, c.photo FROM interactions i JOIN contacts c ON c.id = i.contact_id WHERE i.pillar_id = ? ORDER BY occurred_at DESC LIMIT 6', [$pid])]);
    }

    public function update(string $slug): void
    {
        $sub = preg_replace('#^https?://#', '', trim((string) input('subdomain')));
        DB::q('UPDATE pillars SET name = ?, subdomain = ?, tagline = ?, goal = ?, color = ? WHERE slug = ?', [
            trim((string) input('name')) ?: $slug, rtrim((string)$sub, '/'), nullable(input('tagline')), nullable(input('goal')),
            preg_match('/^#[0-9a-fA-F]{6}$/', (string) input('color')) ? input('color') : '#1F51C6', $slug]);
        flash('Pillar updated.'); redirect('/pillars/' . rawurlencode($slug));
    }

    private function stats(int $pid): array
    {
        $helpers = (int) DB::val('SELECT COUNT(*) FROM contact_pillars WHERE pillar_id = ?', [$pid]);
        $open = (int) DB::val("SELECT COUNT(*) FROM opportunities WHERE pillar_id = ? AND stage NOT IN ('won','lost','parked')", [$pid]);
        $value = (float) DB::val("SELECT COALESCE(SUM(value),0) FROM opportunities WHERE pillar_id = ? AND stage NOT IN ('won','lost','parked')", [$pid]);
        $won = (int) DB::val("SELECT COUNT(*) FROM opportunities WHERE pillar_id = ? AND stage = 'won'", [$pid]);
        $asks = (int) DB::val("SELECT COUNT(*) FROM asks WHERE pillar_id = ? AND status = 'open'", [$pid]);
        $touch = (int) DB::val('SELECT COUNT(*) FROM interactions WHERE pillar_id = ? AND occurred_at > NOW() - INTERVAL 30 DAY', [$pid]);
        // Health: helpers (≥5), active pipeline (≥3), recent activity (≥4), wins
        $health = (int) round(100 * (0.3 * min(1, $helpers / 5) + 0.3 * min(1, $open / 3) + 0.25 * min(1, $touch / 4) + 0.15 * min(1, $won / 1)));
        return compact('helpers', 'open', 'value', 'won', 'asks', 'touch', 'health');
    }
}
