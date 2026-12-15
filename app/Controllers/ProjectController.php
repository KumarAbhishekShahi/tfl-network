<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{DB, View};
use App\Services\Contacts;

final class ProjectController
{
    public function index(): void
    {
        $rows = DB::all('SELECT p.* FROM projects p ORDER BY FIELD(p.status, "active", "idea", "on_hold", "done"), p.created_at DESC');
        foreach ($rows as &$r) $r['members'] = DB::all('SELECT c.id, c.first_name, c.last_name, c.photo, pc.role FROM project_contacts pc JOIN contacts c ON c.id = pc.contact_id WHERE pc.project_id = ?', [$r['id']]);
        unset($r);
        View::render('projects/index', ['title' => 'Projects', 'rows' => $rows]);
    }

    public function show(string $id): void
    {
        $p = DB::one('SELECT * FROM projects WHERE id = ?', [(int)$id]);
        if (!$p) { http_response_code(404); View::render('errors/404', ['title' => 'Not found']); return; }
        View::render('projects/show', ['title' => $p['title'], 'p' => $p, 'contacts' => Contacts::options(),
            'members' => DB::all('SELECT c.*, pc.role pc_role FROM project_contacts pc JOIN contacts c ON c.id = pc.contact_id WHERE pc.project_id = ?', [(int)$id])]);
    }

    public function store(): void
    {
        if (trim((string) input('title')) === '') { flash('Title required.', 'error'); back('/projects'); }
        $id = DB::insert('projects', $this->data());
        flash('Project created.'); redirect('/projects/' . $id);
    }

    public function update(string $id): void { DB::update('projects', (int)$id, $this->data()); flash('Saved.'); redirect('/projects/' . (int)$id); }

    public function addMember(string $id): void
    {
        if ($cid = (int) input('contact_id')) DB::q('INSERT INTO project_contacts (project_id, contact_id, role) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE role = VALUES(role)', [(int)$id, $cid, nullable(input('role'))]);
        redirect('/projects/' . (int)$id);
    }

    public function removeMember(string $id, string $cid): void
    {
        DB::q('DELETE FROM project_contacts WHERE project_id = ? AND contact_id = ?', [(int)$id, (int)$cid]);
        redirect('/projects/' . (int)$id);
    }

    public function destroy(string $id): void { DB::delete('projects', (int)$id); flash('Removed.'); redirect('/projects'); }

    private function data(): array
    {
        return ['title' => mb_substr(trim((string) input('title')), 0, 190), 'pillar_id' => int_or_null(input('pillar_id')),
            'status' => in_array(input('status'), ['idea', 'active', 'on_hold', 'done'], true) ? input('status') : 'idea',
            'description' => nullable(input('description')), 'start_date' => nullable(input('start_date')), 'end_date' => nullable(input('end_date'))];
    }
}
