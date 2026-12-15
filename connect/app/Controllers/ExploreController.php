<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{DB, View};
use App\Services\{Matcher, Warmth, Alerts, Graph, Hubs};

/** Match, network graph, calendar, search, guide, JSON APIs. */
final class ExploreController
{
    public function match(): void
    {
        $q = (string) input('q', ''); $pillar = int_or_null(input('pillar'));
        View::render('explore/match', ['title' => 'Who can help?', 'q' => $q, 'pillar' => $pillar, 'results' => ($q !== '' || $pillar) ? Matcher::match($q, $pillar, 24) : []]);
    }

    public function network(): void { View::render('explore/network', ['title' => 'Network map']); }

    /** Pre-laid-out subset of the materialised graph (CR-0003). ?pillar=ID&limit=150 | all=1 */
    public function networkData(): void
    {
        $pillar = (int) input('pillar', 0);
        $limit = input('all') === '1' ? 0 : max(10, min(400, (int) input('limit', 150)));
        $etag = '"' . md5(Graph::signature() . "|$pillar|$limit") . '"';
        header('ETag: ' . $etag); header('Cache-Control: private, max-age=60');
        if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) { http_response_code(304); exit; }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(Graph::view($pillar ? Hubs::ids($pillar) : null, $limit), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function networkNode(string $id): void
    {
        $g = Graph::load();
        if (!isset($g['nodes'][$id])) json_out(['error' => 'Unknown node'], 404);
        $n = $g['nodes'][$id]; $detail = [];
        if ($n['g'] === 'person') {
            $c = DB::one('SELECT c.role, c.city, c.how_they_help, o.name org FROM contacts c LEFT JOIN organisations o ON o.id = c.org_id WHERE c.id = ?', [(int) substr($id, 1)]);
            $detail = ['role' => $c['role'] ?? '', 'org' => $c['org'] ?? '', 'city' => $c['city'] ?? '', 'help' => excerpt((string)($c['how_they_help'] ?? ''), 160), 'warmth' => $n['warmth']];
        }
        json_out(['node' => $n, 'detail' => $detail] + Graph::neighbours($id));
    }

    public function networkFind(): void { json_out(['results' => Graph::find((string) input('q', ''))]); }

    public function networkRebuild(): void { $g = Graph::rebuild(); json_out(['ok' => true, 'nodes' => count($g['nodes']), 'edges' => count($g['edges'])]); }

    public function calendar(): void
    {
        $ym = preg_match('/^\d{4}-\d{2}$/', (string) input('m', '')) ? input('m') : date('Y-m');
        $first = new \DateTime($ym . '-01');
        $start = (clone $first)->modify('monday this week');
        $end = (clone $first)->modify('last day of this month')->modify('sunday this week');
        $events = [];
        $add = function ($date, $ev) use (&$events) { $events[substr($date, 0, 10)][] = $ev; };
        foreach (DB::all('SELECT f.*, c.first_name, c.last_name FROM followups f JOIN contacts c ON c.id = f.contact_id WHERE f.scheduled_at BETWEEN ? AND ?', [$start->format('Y-m-d'), $end->format('Y-m-d 23:59:59')]) as $f)
            $add($f['scheduled_at'], ['t' => date('g:ia', strtotime($f['scheduled_at'])) . ' ' . $f['title'] . ' · ' . $f['first_name'], 'k' => $f['status'] === 'scheduled' ? $f['kind'] : 'done', 'u' => '/followups/' . $f['id']]);
        foreach (DB::all("SELECT m.*, c.first_name FROM commitments m JOIN contacts c ON c.id = m.contact_id WHERE m.status = 'open' AND m.due_date BETWEEN ? AND ?", [$start->format('Y-m-d'), $end->format('Y-m-d')]) as $m)
            $add($m['due_date'], ['t' => ($m['owner'] === 'me' ? 'On me: ' : 'On ' . $m['first_name'] . ': ') . $m['title'], 'k' => 'c-' . $m['owner'], 'u' => '/people/' . $m['contact_id']]);
        foreach (DB::all("SELECT * FROM opportunities WHERE next_step_date BETWEEN ? AND ? AND stage NOT IN ('won','lost','parked')", [$start->format('Y-m-d'), $end->format('Y-m-d')]) as $o)
            $add($o['next_step_date'], ['t' => '◎ ' . $o['title'], 'k' => 'opp', 'u' => '/opportunities/' . $o['id']]);
        foreach (DB::all('SELECT id, first_name, last_name, birthday FROM contacts WHERE birthday IS NOT NULL AND archived = 0') as $c) {
            for ($d = clone $start; $d <= $end; $d->modify('+1 day')) if ($d->format('m-d') === substr($c['birthday'], 5)) $add($d->format('Y-m-d'), ['t' => '🎂 ' . full_name($c), 'k' => 'bday', 'u' => '/people/' . $c['id']]);
        }
        View::render('explore/calendar', ['title' => 'Calendar', 'first' => $first, 'start' => $start, 'end' => $end, 'events' => $events]);
    }

    public function search(): void
    {
        $q = trim((string) input('q', ''));
        View::render('explore/search', ['title' => 'Search', 'q' => $q, 'r' => $q === '' ? [] : $this->runSearch($q, 25)]);
    }

    public function searchApi(): void
    {
        $q = trim((string) input('q', ''));
        if (mb_strlen($q) < 1) json_out(['results' => []]);
        $out = [];
        foreach ($this->runSearch($q, 6) as $group => $items) foreach ($items as $it) $out[] = $it + ['group' => $group];
        json_out(['results' => $out]);
    }

    private function runSearch(string $q, int $lim): array
    {
        $like = '%' . $q . '%';
        $r = [];
        $r['People'] = array_map(fn($c) => ['label' => full_name($c), 'sub' => trim(($c['role'] ?? '') . ' ' . ($c['org_name'] ? '@ ' . $c['org_name'] : '')), 'url' => '/people/' . $c['id'], 'avatar' => avatar($c, 'sm')],
            DB::all("SELECT c.*, o.name org_name FROM contacts c LEFT JOIN organisations o ON o.id = c.org_id WHERE CONCAT_WS(' ', c.first_name, c.last_name, c.role, c.expertise, c.how_they_help, c.what_they_do, c.city, o.name, c.email) LIKE ? ORDER BY c.strength DESC LIMIT $lim", [$like]));
        $r['Opportunities'] = array_map(fn($o) => ['label' => $o['title'], 'sub' => (opp_stages()[$o['stage']][0] ?? '') . ' · ' . money($o['value']), 'url' => '/opportunities/' . $o['id'], 'icon' => 'target'],
            DB::all("SELECT * FROM opportunities WHERE CONCAT_WS(' ', title, notes, next_step) LIKE ? LIMIT $lim", [$like]));
        $r['Conversations'] = array_map(fn($i) => ['label' => excerpt($i['summary'], 70), 'sub' => full_name($i) . ' · ' . fmt_date($i['occurred_at']), 'url' => '/people/' . $i['contact_id'] . '#timeline', 'icon' => 'message-square'],
            DB::all("SELECT i.*, c.first_name, c.last_name FROM interactions i JOIN contacts c ON c.id = i.contact_id WHERE CONCAT_WS(' ', i.summary, i.outcome) LIKE ? ORDER BY i.occurred_at DESC LIMIT $lim", [$like]));
        $r['Organisations'] = array_map(fn($o) => ['label' => $o['name'], 'sub' => $o['industry'] ?? 'Organisation', 'url' => '/orgs/' . $o['id'], 'icon' => 'building-2'],
            DB::all("SELECT * FROM organisations WHERE name LIKE ? LIMIT $lim", [$like]));
        $r['Asks'] = array_map(fn($a) => ['label' => $a['title'], 'sub' => 'Ask · ' . $a['status'], 'url' => '/asks/' . $a['id'], 'icon' => 'megaphone'],
            DB::all("SELECT * FROM asks WHERE CONCAT_WS(' ', title, details, keywords) LIKE ? LIMIT $lim", [$like]));
        $r['Projects'] = array_map(fn($p) => ['label' => $p['title'], 'sub' => 'Project · ' . $p['status'], 'url' => '/projects/' . $p['id'], 'icon' => 'folder-kanban'],
            DB::all("SELECT * FROM projects WHERE CONCAT_WS(' ', title, description) LIKE ? LIMIT $lim", [$like]));
        return array_filter($r);
    }

    public function guide(): void { View::render('explore/guide', ['title' => 'How it works']); }

    public function alerts(): void
    {
        $a = Alerts::all();
        json_out(['count' => count(array_filter($a, fn($x) => $x['severity'] !== 'nudge')), 'total' => count($a), 'alerts' => $a]);
    }

    public function alertAction(): void
    {
        $key = (string) input('key');
        if (!preg_match('/^[a-z]+:[0-9:\-]+$/', $key)) json_out(['error' => 'bad key'], 422);
        Alerts::setState($key, input('action') === 'dismiss' ? 'dismiss' : 'snooze', (int) input('days', 1));
        json_out(['ok' => true]);
    }
}
