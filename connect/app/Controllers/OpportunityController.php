<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{DB, View};
use App\Services\Contacts;

final class OpportunityController
{
    public function index(): void
    {
        $pillar = (int) input('pillar', 0);
        $where = $pillar ? 'WHERE o.pillar_id IN (' . implode(',', array_map('intval', \App\Services\Hubs::ids($pillar))) . ')' : '';
        $rows = DB::all("SELECT o.*, c.first_name, c.last_name, c.photo, g.name org_name FROM opportunities o
            LEFT JOIN contacts c ON c.id = o.source_contact_id LEFT JOIN organisations g ON g.id = o.org_id $where ORDER BY o.updated_at DESC");
        $cols = [];
        foreach (opp_stages() as $k => $_) $cols[$k] = [];
        foreach ($rows as $r) $cols[$r['stage']][] = $r;
        View::render('opportunities/index', ['title' => 'Opportunities', 'cols' => $cols, 'rows' => $rows, 'pillar' => $pillar]);
    }

    public function show(string $id): void
    {
        $o = DB::one('SELECT o.*, c.first_name, c.last_name, c.photo, g.name org_name FROM opportunities o LEFT JOIN contacts c ON c.id = o.source_contact_id LEFT JOIN organisations g ON g.id = o.org_id WHERE o.id = ?', [(int)$id]);
        if (!$o) { http_response_code(404); View::render('errors/404', ['title' => 'Not found']); return; }
        View::render('opportunities/show', ['title' => $o['title'], 'o' => $o, 'contacts' => Contacts::options(),
            'interactions' => DB::all('SELECT i.*, c.first_name, c.last_name, c.photo FROM interactions i JOIN contacts c ON c.id = i.contact_id WHERE i.opportunity_id = ? ORDER BY occurred_at DESC', [(int)$id])]);
    }

    public function store(): void
    {
        if (trim((string) input('title')) === '') { flash('Give the opportunity a title.', 'error'); back('/opportunities'); }
        $id = DB::insert('opportunities', $this->data());
        flash('Opportunity added to pipeline.'); redirect('/opportunities/' . $id);
    }

    public function update(string $id): void
    {
        DB::update('opportunities', (int)$id, $this->data());
        flash('Saved.'); redirect('/opportunities/' . (int)$id);
    }

    public function stage(string $id): void
    {
        $st = (string) input('stage');
        if (!array_key_exists($st, opp_stages())) json_out(['error' => 'Bad stage'], 422);
        $prob = ['won' => 100, 'lost' => 0][$st] ?? null;
        DB::q('UPDATE opportunities SET stage = ?' . ($prob !== null ? ', probability = ' . $prob : '') . ' WHERE id = ?', [$st, (int)$id]);
        json_out(['ok' => true]);
    }

    public function destroy(string $id): void { DB::delete('opportunities', (int)$id); flash('Removed.'); redirect('/opportunities'); }

    private function data(): array
    {
        return [
            'title' => mb_substr(trim((string) input('title')), 0, 190),
            'type' => array_key_exists((string) input('type'), opp_types()) ? input('type') : 'other',
            'pillar_id' => int_or_null(input('pillar_id')), 'source_contact_id' => int_or_null(input('source_contact_id')),
            'org_id' => Contacts::orgId((string) input('org_name', '')),
            'value' => max(0, (float) str_replace(',', '', (string) input('value', '0'))),
            'probability' => max(0, min(100, (int) input('probability', 20))),
            'stage' => array_key_exists((string) input('stage'), opp_stages()) ? input('stage') : 'identified',
            'next_step' => nullable(input('next_step')), 'next_step_date' => nullable(input('next_step_date')), 'notes' => nullable(input('notes')),
        ];
    }
}
