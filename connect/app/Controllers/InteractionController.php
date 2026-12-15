<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{DB, View};
use App\Services\Contacts;

final class InteractionController
{
    public function index(): void
    {
        $type = (string) input('type', ''); $pillar = (int) input('pillar', 0);
        $where = ['1=1']; $params = [];
        if ($type !== '') { $where[] = 'i.type = ?'; $params[] = $type; }
        if ($pillar) { $where[] = 'i.pillar_id IN (' . implode(',', array_map('intval', \App\Services\Hubs::ids($pillar))) . ')'; }
        $rows = DB::all('SELECT i.*, c.first_name, c.last_name, c.photo FROM interactions i JOIN contacts c ON c.id = i.contact_id
            WHERE ' . implode(' AND ', $where) . ' ORDER BY i.occurred_at DESC LIMIT 300', $params);
        $byType = DB::all('SELECT type, COUNT(*) n FROM interactions WHERE occurred_at > NOW() - INTERVAL 90 DAY GROUP BY type');
        View::render('interactions/index', ['title' => 'Conversations', 'rows' => $rows, 'byType' => $byType, 'f' => compact('type', 'pillar')]);
    }

    /** Quick log: one form creates interaction + commitments (me/them) + shares + next follow-up. */
    public function store(): void
    {
        $cid = (int) input('contact_id');
        if (!$cid || !DB::val('SELECT id FROM contacts WHERE id = ?', [$cid])) { flash('Pick a person.', 'error'); back('/interactions'); }
        $summary = trim((string) input('summary'));
        if ($summary === '') { flash('Add a short summary of the conversation.', 'error'); back('/people/' . $cid); }
        $when = input('occurred_at') ? date('Y-m-d H:i:s', strtotime((string) input('occurred_at'))) : date('Y-m-d H:i:s');
        $created = DB::tx(function () use ($cid, $summary, $when) {
            $n = ['commitments' => 0, 'shares' => 0, 'followup' => 0];
            $iid = DB::insert('interactions', [
                'contact_id' => $cid, 'type' => array_key_exists((string)input('type'), interaction_types()) ? input('type') : 'other',
                'occurred_at' => $when, 'summary' => $summary, 'outcome' => nullable(input('outcome')),
                'sentiment' => max(-1, min(1, (int) input('sentiment', 0))), 'pillar_id' => int_or_null(input('pillar_id')), 'opportunity_id' => int_or_null(input('opportunity_id')),
            ]);
            foreach (['me', 'them'] as $owner) {
                $titles = (array) ($_POST['c_' . $owner] ?? []); $dues = (array) ($_POST['c_' . $owner . '_due'] ?? []);
                foreach ($titles as $i => $t) {
                    $t = trim((string)$t); if ($t === '') continue;
                    DB::insert('commitments', ['contact_id' => $cid, 'interaction_id' => $iid, 'owner' => $owner, 'title' => mb_substr($t, 0, 255), 'due_date' => nullable($dues[$i] ?? null)]);
                    $n['commitments']++;
                }
            }
            foreach ((array) ($_POST['share'] ?? []) as $t) {
                $t = trim((string)$t); if ($t === '') continue;
                DB::insert('share_items', ['contact_id' => $cid, 'direction' => 'to_them', 'title' => mb_substr($t, 0, 255)]); $n['shares']++;
            }
            foreach ((array) ($_POST['received'] ?? []) as $t) {
                $t = trim((string)$t); if ($t === '') continue;
                DB::insert('share_items', ['contact_id' => $cid, 'direction' => 'from_them', 'title' => mb_substr($t, 0, 255), 'status' => 'done']); $n['shares']++;
            }
            if (input('next_at')) {
                DB::insert('followups', ['contact_id' => $cid, 'kind' => in_array(input('next_kind'), ['meeting', 'call', 'followup'], true) ? input('next_kind') : 'followup',
                    'title' => trim((string) input('next_title')) ?: 'Follow up', 'scheduled_at' => date('Y-m-d H:i:s', strtotime((string) input('next_at'))),
                    'agenda' => nullable(input('next_agenda'))]);
                $n['followup'] = 1;
            }
            if ($fid = int_or_null(input('complete_followup_id'))) DB::q("UPDATE followups SET status = 'done', outcome = ? WHERE id = ? AND contact_id = ?", [$summary, $fid, $cid]);
            Contacts::touch($cid, $when);
            return $n;
        });
        $extra = array_filter([$created['commitments'] ? $created['commitments'] . ' commitment(s)' : '', $created['shares'] ? $created['shares'] . ' share item(s)' : '', $created['followup'] ? 'next follow-up' : '']);
        flash('Conversation logged' . ($extra ? ' with ' . implode(', ', $extra) : '') . '.');
        back('/people/' . $cid);
    }

    public function destroy(string $id): void { DB::delete('interactions', (int)$id); flash('Conversation removed.'); back('/interactions'); }
}
