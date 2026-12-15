<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{DB, View};
use App\Services\{Contacts, Warmth, Upload};

final class PeopleController
{
    public function index(): void
    {
        $q = (string) input('q', ''); $tag = (string) input('tag', ''); $pillar = (int) input('pillar', 0);
        $warmF = (string) input('warmth', ''); $sort = (string) input('sort', 'name'); $archived = input('archived') === '1'; $due = (string) input('due', ''); $page = max(1, (int) input('page', 1)); $per = 60;
        $where = ['c.archived = ?']; $params = [$archived ? 1 : 0];
        if ($q !== '') {
            $where[] = "(CONCAT_WS(' ', c.first_name, c.last_name, c.role, c.city, c.what_they_do, c.expertise, c.how_they_help, o.name) LIKE ?)";
            $params[] = '%' . $q . '%';
        }
        if ($tag !== '') { $where[] = 'EXISTS (SELECT 1 FROM contact_tags ct JOIN tags t ON t.id = ct.tag_id WHERE ct.contact_id = c.id AND t.name = ?)'; $params[] = $tag; }
        if ($pillar) { $hubIds = \App\Services\Hubs::ids($pillar); $where[] = 'EXISTS (SELECT 1 FROM contact_pillars cp WHERE cp.contact_id = c.id AND cp.pillar_id IN (' . implode(',', array_map('intval', $hubIds)) . '))'; }
        if ($due === 'never') $where[] = 'c.last_contacted_at IS NULL';
        if ($due === 'overdue') $where[] = '(c.last_contacted_at IS NULL OR c.last_contacted_at < NOW() - INTERVAL c.cadence_days DAY)';
        $rows = DB::all('SELECT c.*, o.name org_name,
              (SELECT GROUP_CONCAT(cp.pillar_id) FROM contact_pillars cp WHERE cp.contact_id = c.id) pillar_ids,
              (SELECT GROUP_CONCAT(t.name ORDER BY t.name) FROM contact_tags ct JOIN tags t ON t.id = ct.tag_id WHERE ct.contact_id = c.id) tag_names,
              (SELECT COUNT(*) FROM commitments m WHERE m.contact_id = c.id AND m.status = "open") open_items
            FROM contacts c LEFT JOIN organisations o ON o.id = c.org_id WHERE ' . implode(' AND ', $where) . ' ORDER BY c.first_name, c.last_name', $params);
        foreach ($rows as &$r) { $r['warmth'] = Warmth::score($r); } unset($r);
        if ($warmF !== '') $rows = array_values(array_filter($rows, fn($r) => strtolower(Warmth::label($r['warmth'])[0]) === $warmF));
        if ($sort === 'warmth') usort($rows, fn($a, $b) => $b['warmth'] <=> $a['warmth']);
        if ($sort === 'recent') usort($rows, fn($a, $b) => strcmp((string)$b['last_contacted_at'], (string)$a['last_contacted_at']));
        if ($sort === 'strength') usort($rows, fn($a, $b) => $b['strength'] <=> $a['strength']);
        $count = count($rows); $pages = max(1, (int) ceil($count / $per)); $page = min($page, $pages);
        $rows = array_slice($rows, ($page - 1) * $per, $per);
        $tags = DB::all('SELECT t.name, COUNT(*) n FROM tags t JOIN contact_tags ct ON ct.tag_id = t.id GROUP BY t.id ORDER BY n DESC, t.name LIMIT 30');
        View::render('people/index', ['title' => 'People', 'people' => $rows, 'tags' => $tags, 'f' => compact('q', 'tag', 'pillar', 'warmF', 'sort', 'archived', 'due'), 'pager' => ['page' => $page, 'pages' => $pages, 'count' => $count, 'per' => $per], 'view_mode' => input('view', 'grid')]);
    }

    public function create(): void
    {
        $c = ['id' => null, 'strength' => 3, 'cadence_days' => 30, 'referred_by_id' => int_or_null(input('referred_by'))];
        View::render('people/form', ['title' => 'Add person', 'c' => $c, 'tags' => '', 'pillarIds' => [], 'orgs' => $this->orgs(), 'contacts' => Contacts::options()]);
    }

    public function store(): void
    {
        $photo = null;
        try {
            $photo = Upload::photo($_FILES['photo'] ?? []); // validate before saving anything
            $id = Contacts::save($_POST);
            if ($photo) DB::update('contacts', $id, ['photo' => $photo]);
            if ($rid = int_or_null(input('referral_id'))) DB::q("UPDATE referrals SET referred_id = ?, status = IF(status='requested','made',status) WHERE id = ?", [$id, $rid]);
            flash('Added ' . e(input('first_name')) . ' to your network.');
            redirect('/people/' . $id);
        } catch (\Throwable $e) {
            Upload::remove($photo);
            flash($e->getMessage(), 'error'); back('/people/new');
        }
    }

    public function show(string $id): void
    {
        $c = Contacts::find((int)$id) ?? $this->notFound();
        $cid = (int)$c['id'];
        $data = [
            'title' => full_name($c), 'c' => $c, 'tags' => Contacts::tags($cid), 'pillarIds' => Contacts::pillarIds($cid),
            'warmth' => Warmth::score($c),
            'interactions' => DB::all('SELECT i.*, o.title opp_title FROM interactions i LEFT JOIN opportunities o ON o.id = i.opportunity_id WHERE i.contact_id = ? ORDER BY i.occurred_at DESC', [$cid]),
            'commitments' => DB::all("SELECT * FROM commitments WHERE contact_id = ? ORDER BY status = 'open' DESC, due_date IS NULL, due_date", [$cid]),
            'followups' => DB::all("SELECT * FROM followups WHERE contact_id = ? ORDER BY status = 'scheduled' DESC, scheduled_at", [$cid]),
            'shares' => DB::all("SELECT * FROM share_items WHERE contact_id = ? ORDER BY status = 'pending' DESC, created_at DESC", [$cid]),
            'referralsOut' => DB::all('SELECT r.*, c.first_name, c.last_name, c.photo FROM referrals r LEFT JOIN contacts c ON c.id = r.referred_id WHERE r.referrer_id = ? ORDER BY r.created_at DESC', [$cid]),
            'referredBy' => DB::all('SELECT r.*, c.first_name, c.last_name FROM referrals r JOIN contacts c ON c.id = r.referrer_id WHERE r.referred_id = ?', [$cid]),
            'introduced' => DB::all('SELECT id, first_name, last_name, photo FROM contacts WHERE referred_by_id = ?', [$cid]),
            'opps' => DB::all('SELECT * FROM opportunities WHERE source_contact_id = ? ORDER BY updated_at DESC', [$cid]),
            'projects' => DB::all('SELECT p.*, pc.role FROM projects p JOIN project_contacts pc ON pc.project_id = p.id WHERE pc.contact_id = ?', [$cid]),
            'colleagues' => $c['org_id'] ? DB::all('SELECT id, first_name, last_name, photo, role FROM contacts WHERE org_id = ? AND id <> ?', [$c['org_id'], $cid]) : [],
            'freq90' => Warmth::freqMap()[$cid] ?? 0,
        ];
        View::render('people/show', $data);
    }

    public function edit(string $id): void
    {
        $c = Contacts::find((int)$id) ?? $this->notFound();
        View::render('people/form', ['title' => 'Edit ' . full_name($c), 'c' => $c, 'tags' => implode(', ', Contacts::tags((int)$id)),
            'pillarIds' => Contacts::pillarIds((int)$id), 'orgs' => $this->orgs(), 'contacts' => Contacts::options()]);
    }

    public function update(string $id): void
    {
        $id = (int)$id;
        $c = Contacts::find($id) ?? $this->notFound();
        try {
            $photo = Upload::photo($_FILES['photo'] ?? []); // validate before saving anything
            Contacts::save($_POST, $id);
            if (input('remove_photo') === '1') { Upload::remove($c['photo']); DB::update('contacts', $id, ['photo' => null]); }
            if ($photo) { Upload::remove($c['photo']); DB::update('contacts', $id, ['photo' => $photo]); }
            flash('Saved.');
            redirect('/people/' . $id);
        } catch (\Throwable $e) { flash($e->getMessage(), 'error'); back('/people/' . $id . '/edit'); }
    }

    public function archive(string $id): void
    {
        DB::q('UPDATE contacts SET archived = 1 - archived WHERE id = ?', [(int)$id]);
        flash('Archive status updated.'); redirect('/people/' . (int)$id);
    }

    public function destroy(string $id): void
    {
        $c = Contacts::find((int)$id) ?? $this->notFound();
        Upload::remove($c['photo']);
        DB::delete('contacts', (int)$id);
        flash('Deleted ' . full_name($c) . '.'); redirect('/people');
    }

    private function orgs(): array { return array_column(DB::all('SELECT name FROM organisations ORDER BY name'), 'name'); }
    private function notFound(): never { http_response_code(404); View::render('errors/404', ['title' => 'Not found']); exit; }
}
