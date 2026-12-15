<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{DB, View};

final class OrgController
{
    public function index(): void
    {
        $orgs = DB::all('SELECT o.*, (SELECT COUNT(*) FROM contacts c WHERE c.org_id = o.id) people,
            (SELECT COALESCE(SUM(value),0) FROM opportunities op WHERE op.org_id = o.id AND op.stage NOT IN ("lost","parked")) pipeline
            FROM organisations o ORDER BY people DESC, o.name');
        View::render('orgs/index', ['title' => 'Organisations', 'orgs' => $orgs]);
    }

    public function show(string $id): void
    {
        $o = DB::one('SELECT * FROM organisations WHERE id = ?', [(int)$id]);
        if (!$o) { http_response_code(404); View::render('errors/404', ['title' => 'Not found']); return; }
        View::render('orgs/show', ['title' => $o['name'], 'o' => $o,
            'people' => DB::all('SELECT * FROM contacts WHERE org_id = ? ORDER BY strength DESC', [$o['id']]),
            'opps' => DB::all('SELECT * FROM opportunities WHERE org_id = ? ORDER BY updated_at DESC', [$o['id']])]);
    }

    public function store(): void
    {
        $name = trim((string) input('name'));
        if ($name === '') { flash('Name is required.', 'error'); back('/orgs'); }
        $id = DB::insert('organisations', ['name' => $name, 'industry' => nullable(input('industry')), 'website' => nullable(input('website')), 'city' => nullable(input('city')), 'notes' => nullable(input('notes'))]);
        flash('Organisation added.'); redirect('/orgs/' . $id);
    }

    public function update(string $id): void
    {
        DB::update('organisations', (int)$id, ['name' => trim((string) input('name')) ?: 'Untitled', 'industry' => nullable(input('industry')), 'website' => nullable(input('website')), 'city' => nullable(input('city')), 'notes' => nullable(input('notes'))]);
        flash('Saved.'); redirect('/orgs/' . (int)$id);
    }

    public function destroy(string $id): void { DB::delete('organisations', (int)$id); flash('Organisation deleted.'); redirect('/orgs'); }
}
