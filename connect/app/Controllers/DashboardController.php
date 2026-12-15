<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{DB, View, Auth};
use App\Services\{Warmth, Alerts, Today};

final class DashboardController
{
    public function index(): void
    {
        $contacts = DB::all('SELECT * FROM contacts WHERE archived = 0');
        $warm = ['Hot' => 0, 'Warm' => 0, 'Cooling' => 0, 'Cold' => 0];
        $cold = [];
        foreach ($contacts as $c) {
            $s = Warmth::score($c); $warm[Warmth::label($s)[0]]++;
            if (Warmth::isCold($c) && (int)$c['strength'] >= 3) { $c['warmth'] = $s; $cold[] = $c; }
        }
        usort($cold, fn($a, $b) => $b['strength'] <=> $a['strength'] ?: strcmp((string)$a['last_contacted_at'], (string)$b['last_contacted_at']));

        $kpi = [
            'people' => count($contacts),
            'on_me' => (int) DB::val("SELECT COUNT(*) FROM commitments WHERE owner='me' AND status='open'"),
            'on_them' => (int) DB::val("SELECT COUNT(*) FROM commitments WHERE owner='them' AND status='open'"),
            'pipeline' => (float) DB::val("SELECT COALESCE(SUM(value),0) FROM opportunities WHERE stage NOT IN ('won','lost','parked')"),
            'weighted' => (float) DB::val("SELECT COALESCE(SUM(value*probability/100),0) FROM opportunities WHERE stage NOT IN ('won','lost','parked')"),
            'won' => (float) DB::val("SELECT COALESCE(SUM(value),0) FROM opportunities WHERE stage='won'"),
            'convos_30' => (int) DB::val('SELECT COUNT(*) FROM interactions WHERE occurred_at > NOW() - INTERVAL 30 DAY'),
            'intros' => (int) DB::val("SELECT COUNT(*) FROM referrals WHERE status IN ('made','met','converted')"),
        ];
        $agenda = DB::all("SELECT f.*, c.first_name, c.last_name, c.photo FROM followups f JOIN contacts c ON c.id=f.contact_id
            WHERE f.status='scheduled' AND f.scheduled_at < (CURDATE() + INTERVAL 8 DAY) ORDER BY f.scheduled_at LIMIT 8");
        $onMe = DB::all("SELECT m.*, c.first_name, c.last_name, c.photo FROM commitments m JOIN contacts c ON c.id=m.contact_id
            WHERE m.owner='me' AND m.status='open' ORDER BY m.due_date IS NULL, m.due_date LIMIT 6");
        $onThem = DB::all("SELECT m.*, c.first_name, c.last_name, c.photo FROM commitments m JOIN contacts c ON c.id=m.contact_id
            WHERE m.owner='them' AND m.status='open' ORDER BY m.due_date IS NULL, m.due_date LIMIT 6");
        $recent = DB::all("SELECT i.*, c.first_name, c.last_name, c.photo FROM interactions i JOIN contacts c ON c.id=i.contact_id ORDER BY i.occurred_at DESC LIMIT 7");

        $byPillar = [];
        foreach (pillars() as $p) {
            $byPillar[] = [
                'p' => $p,
                'value' => (float) DB::val("SELECT COALESCE(SUM(value),0) FROM opportunities WHERE pillar_id=? AND stage NOT IN ('won','lost','parked')", [$p['id']]),
                'opps' => (int) DB::val("SELECT COUNT(*) FROM opportunities WHERE pillar_id=? AND stage NOT IN ('won','lost','parked')", [$p['id']]),
                'helpers' => (int) DB::val('SELECT COUNT(*) FROM contact_pillars WHERE pillar_id=?', [$p['id']]),
                'asks' => (int) DB::val("SELECT COUNT(*) FROM asks WHERE pillar_id=? AND status='open'", [$p['id']]),
            ];
        }
        $weeks = [];
        for ($i = 11; $i >= 0; $i--) {
            $start = date('Y-m-d', strtotime("monday this week -$i week"));
            $weeks[date('d M', strtotime($start))] = (int) DB::val('SELECT COUNT(*) FROM interactions WHERE occurred_at >= ? AND occurred_at < (? + INTERVAL 7 DAY)', [$start, $start]);
        }
        $stages = [];
        foreach (opp_stages() as $k => [$label, $color]) $stages[$label] = (int) DB::val('SELECT COUNT(*) FROM opportunities WHERE stage=?', [$k]);

        $allAlerts = Alerts::all();
        View::render('dashboard/index', [
            'today' => Today::build($allAlerts, Today::doneToday()), 'hints' => Today::hints(),
            'title' => 'Dashboard', 'user' => Auth::user(), 'kpi' => $kpi, 'warm' => $warm, 'cold' => array_slice($cold, 0, 6),
            'agenda' => $agenda, 'onMe' => $onMe, 'onThem' => $onThem, 'recent' => $recent, 'byPillar' => $byPillar,
            'weeks' => $weeks, 'stages' => $stages, 'alerts' => $allAlerts,
        ]);
    }
}
