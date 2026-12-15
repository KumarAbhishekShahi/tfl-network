<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{DB, View};
use App\Services\Matcher;

final class AskController
{
    public function index(): void
    {
        $asks = DB::all("SELECT a.*, (SELECT COUNT(*) FROM ask_contacts ac WHERE ac.ask_id = a.id) shortlisted,
            (SELECT COUNT(*) FROM ask_contacts ac WHERE ac.ask_id = a.id AND ac.status = 'yes') yes_count
            FROM asks a ORDER BY a.status = 'open' DESC, a.needed_by IS NULL, a.needed_by");
        foreach ($asks as &$a) $a['top'] = $a['status'] === 'open' ? Matcher::match(($a['keywords'] ?? '') . ' ' . $a['title'], (int)$a['pillar_id'] ?: null, 3) : [];
        unset($a);
        View::render('asks/index', ['title' => 'Asks & who can help', 'asks' => $asks]);
    }

    public function show(string $id): void
    {
        $a = DB::one('SELECT * FROM asks WHERE id = ?', [(int)$id]);
        if (!$a) { http_response_code(404); View::render('errors/404', ['title' => 'Not found']); return; }
        $short = DB::all('SELECT c.*, ac.status ac_status FROM ask_contacts ac JOIN contacts c ON c.id = ac.contact_id WHERE ac.ask_id = ?', [(int)$id]);
        View::render('asks/show', ['title' => $a['title'], 'a' => $a, 'short' => $short,
            'matches' => Matcher::match(($a['keywords'] ?? '') . ' ' . $a['title'] . ' ' . ($a['details'] ?? ''), (int)$a['pillar_id'] ?: null, 15)]);
    }

    public function store(): void
    {
        if (trim((string) input('title')) === '') { flash('Describe what you need.', 'error'); back('/asks'); }
        $id = DB::insert('asks', $this->data());
        flash('Ask created — here is who can help.'); redirect('/asks/' . $id);
    }

    public function update(string $id): void { DB::update('asks', (int)$id, $this->data()); flash('Saved.'); redirect('/asks/' . (int)$id); }

    public function shortlist(string $id): void
    {
        $cid = (int) input('contact_id');
        $st = in_array(input('status'), ['shortlisted', 'asked', 'yes', 'no'], true) ? input('status') : 'shortlisted';
        if (input('remove') === '1') DB::q('DELETE FROM ask_contacts WHERE ask_id = ? AND contact_id = ?', [(int)$id, $cid]);
        elseif ($cid) DB::q('INSERT INTO ask_contacts (ask_id, contact_id, status) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status)', [(int)$id, $cid, $st]);
        if (is_ajax() || input('ajax')) json_out(['ok' => true]);
        redirect('/asks/' . (int)$id);
    }

    public function destroy(string $id): void { DB::delete('asks', (int)$id); flash('Removed.'); redirect('/asks'); }

    private function data(): array
    {
        return ['title' => mb_substr(trim((string) input('title')), 0, 190), 'pillar_id' => int_or_null(input('pillar_id')), 'details' => nullable(input('details')),
            'keywords' => nullable(input('keywords')), 'needed_by' => nullable(input('needed_by')),
            'status' => in_array(input('status'), ['open', 'fulfilled', 'parked'], true) ? input('status') : 'open'];
    }
}
