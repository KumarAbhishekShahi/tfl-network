<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{DB, View};

final class CommitmentController
{
    public function index(): void
    {
        $show = input('show', 'open') === 'all' ? '' : "AND m.status = 'open'";
        $q = fn($owner) => DB::all("SELECT m.*, c.first_name, c.last_name, c.photo FROM commitments m JOIN contacts c ON c.id = m.contact_id
            WHERE m.owner = ? $show ORDER BY m.status = 'open' DESC, m.due_date IS NULL, m.due_date", [$owner]);
        $shares = DB::all("SELECT s.*, c.first_name, c.last_name, c.photo FROM share_items s JOIN contacts c ON c.id = s.contact_id ORDER BY s.status = 'pending' DESC, s.created_at DESC LIMIT 200");
        View::render('commitments/index', ['title' => 'Commitments & shares', 'me' => $q('me'), 'them' => $q('them'), 'shares' => $shares, 'show' => input('show', 'open')]);
    }

    public function store(): void
    {
        $cid = (int) input('contact_id'); $t = trim((string) input('title'));
        if (!$cid || $t === '') { flash('Person and what was promised are required.', 'error'); back('/commitments'); }
        DB::insert('commitments', ['contact_id' => $cid, 'owner' => input('owner') === 'them' ? 'them' : 'me', 'title' => mb_substr($t, 0, 255), 'due_date' => nullable(input('due_date'))]);
        flash('Commitment added.'); back('/commitments');
    }

    public function toggle(string $id): void
    {
        DB::q("UPDATE commitments SET status = IF(status = 'open', 'done', 'open'), done_at = IF(status = 'done', NOW(), NULL) WHERE id = ?", [(int)$id]);
        if (is_ajax() || input('ajax')) json_out(['ok' => true, 'status' => DB::val('SELECT status FROM commitments WHERE id = ?', [(int)$id])]);
        back('/commitments');
    }

    public function destroy(string $id): void { DB::delete('commitments', (int)$id); flash('Removed.'); back('/commitments'); }

    public function shareStore(): void
    {
        $cid = (int) input('contact_id'); $t = trim((string) input('title'));
        if (!$cid || $t === '') { flash('Person and item are required.', 'error'); back('/commitments'); }
        $url = nullable(input('url'));
        if ($url && !preg_match('#^https?://#i', $url)) $url = 'https://' . $url;
        DB::insert('share_items', ['contact_id' => $cid, 'direction' => input('direction') === 'from_them' ? 'from_them' : 'to_them', 'title' => mb_substr($t, 0, 255), 'url' => $url, 'notes' => nullable(input('notes'))]);
        flash('Added to share queue.'); back('/commitments#shares');
    }

    public function shareToggle(string $id): void
    {
        DB::q("UPDATE share_items SET status = IF(status = 'pending', 'done', 'pending') WHERE id = ?", [(int)$id]);
        if (is_ajax() || input('ajax')) json_out(['ok' => true]);
        back('/commitments#shares');
    }

    public function shareDestroy(string $id): void { DB::delete('share_items', (int)$id); back('/commitments#shares'); }
}
