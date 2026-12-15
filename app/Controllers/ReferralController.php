<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{DB, View};

final class ReferralController
{
    public function index(): void
    {
        $rows = DB::all('SELECT r.*, a.first_name a_first, a.last_name a_last, a.photo a_photo, b.first_name b_first, b.last_name b_last, b.photo b_photo
            FROM referrals r JOIN contacts a ON a.id = r.referrer_id LEFT JOIN contacts b ON b.id = r.referred_id ORDER BY r.updated_at DESC');
        $top = DB::all('SELECT c.id, c.first_name, c.last_name, c.photo, COUNT(r.id) n, SUM(r.status = "converted") conv FROM referrals r JOIN contacts c ON c.id = r.referrer_id GROUP BY c.id ORDER BY n DESC LIMIT 6');
        View::render('referrals/index', ['title' => 'Referrals & intros', 'rows' => $rows, 'top' => $top]);
    }

    public function store(): void
    {
        $a = (int) input('referrer_id');
        $b = int_or_null(input('referred_id'));
        $name = trim((string) input('referred_name'));
        if (!$a || (!$b && $name === '')) { flash('Who referred whom? Pick a referrer and a person (or type a new name).', 'error'); back('/referrals'); }
        $id = DB::insert('referrals', ['referrer_id' => $a, 'referred_id' => $b, 'referred_name' => $b ? null : $name, 'purpose' => nullable(input('purpose')),
            'pillar_id' => int_or_null(input('pillar_id')), 'status' => array_key_exists((string)input('status'), referral_statuses()) ? input('status') : 'requested', 'notes' => nullable(input('notes'))]);
        if ($b) DB::q('UPDATE contacts SET referred_by_id = COALESCE(referred_by_id, ?) WHERE id = ?', [$a, $b]);
        if (!$b && input('create_contact') === '1') {
            $parts = preg_split('/\s+/', $name, 2);
            redirect('/people/new?' . http_build_query(['referred_by' => $a, 'first_name' => $parts[0], 'last_name' => $parts[1] ?? '', 'referral_id' => $id]));
        }
        flash('Referral tracked.'); back('/referrals');
    }

    public function status(string $id): void
    {
        $st = (string) input('status');
        if (array_key_exists($st, referral_statuses())) DB::q('UPDATE referrals SET status = ? WHERE id = ?', [$st, (int)$id]);
        if (is_ajax() || input('ajax')) json_out(['ok' => true]);
        back('/referrals');
    }

    public function destroy(string $id): void { DB::delete('referrals', (int)$id); flash('Removed.'); back('/referrals'); }
}
