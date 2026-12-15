<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{DB, View};
use App\Services\{Matcher, Warmth, Alerts};

/** Match, network graph, calendar, search, guide, JSON APIs. */
final class ExploreController
{
    public function match(): void
    {
        $q = (string) input('q', ''); $pillar = int_or_null(input('pillar'));
        View::render('explore/match', ['title' => 'Who can help?', 'q' => $q, 'pillar' => $pillar, 'results' => ($q !== '' || $pillar) ? Matcher::match($q, $pillar, 24) : []]);
    }

    public function network(): void { View::render('explore/network', ['title' => 'Network map']); }

    public function networkData(): void
    {
        $nodes = []; $edges = [];
        $pillarFilter = (int) input('pillar', 0);
        foreach (pillars() as $p) {
            if ($pillarFilter && (int)$p['id'] !== $pillarFilter) continue;
            $nodes[] = ['id' => 'p' . $p['id'], 'label' => $p['name'], 'group' => 'pillar', 'color' => $p['color'], 'url' => '/pillars/' . $p['slug']];
        }
        $nodes[] = ['id' => 'me', 'label' => 'You', 'group' => 'me', 'url' => '/'];
        $contacts = DB::all('SELECT c.*, o.name org_name FROM contacts c LEFT JOIN organisations o ON o.id = c.org_id WHERE c.archived = 0');
        $links = DB::all('SELECT * FROM contact_pillars');
        $keep = [];
        foreach ($links as $l) if (!$pillarFilter || (int)$l['pillar_id'] === $pillarFilter) $keep[(int)$l['contact_id']][] = (int)$l['pillar_id'];
        foreach ($contacts as $c) {
            $cid = (int)$c['id'];
            if ($pillarFilter && !isset($keep[$cid])) continue;
            $w = Warmth::score($c);
            $nodes[] = ['id' => 'c' . $cid, 'label' => full_name($c), 'group' => 'person', 'image' => avatar_url_data($c), 'size' => 14 + (int)$c['strength'] * 3,
                'title' => full_name($c) . ($c['role'] ? ' — ' . $c['role'] : '') . ($c['org_name'] ? ' @ ' . $c['org_name'] : '') . "\nWarmth: $w/100", 'url' => '/people/' . $cid, 'warmth' => $w];
            if (!$c['referred_by_id']) $edges[] = ['from' => 'me', 'to' => 'c' . $cid, 'kind' => 'direct', 'width' => max(1, (int)$c['strength'] - 1)];
            foreach ($keep[$cid] ?? [] as $pid) $edges[] = ['from' => 'c' . $cid, 'to' => 'p' . $pid, 'kind' => 'helps'];
            if ($c['referred_by_id']) $edges[] = ['from' => 'c' . $c['referred_by_id'], 'to' => 'c' . $cid, 'kind' => 'referral'];
        }
        $ids = array_flip(array_column($nodes, 'id'));
        $edges = array_values(array_filter($edges, fn($e) => isset($ids[$e['from']], $ids[$e['to']])));
        json_out(['nodes' => $nodes, 'edges' => $edges]);
    }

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
