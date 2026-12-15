<?php
// Unit tests for pure logic. Run: php tests/run.php
declare(strict_types=1);
require __DIR__ . '/../connect/app/bootstrap.php';
use App\Services\{Warmth, Matcher, ImportExport, Graph, Hubs, Today};

$pass = 0; $fail = 0;
function t(string $name, bool $ok): void { global $pass, $fail; $ok ? $pass++ : $fail++; echo ($ok ? "  ✓ " : "  ✗ ") . $name . PHP_EOL; }

echo "Warmth\n";
$now = strtotime('2026-12-15 12:00');
t('contacted today, freq 6, strength 5 = 100', Warmth::compute('2026-12-15 12:00', 30, 6, 5, $now) === 100);
t('never contacted, no freq, strength 1 = 5', Warmth::compute(null, 30, 0, 1, $now) === 5);
t('at 1x cadence recency is half', Warmth::compute('2026-11-15 12:00', 30, 0, 1, $now) === 30);
t('beyond 2x cadence recency is zero', Warmth::compute('2026-09-01', 30, 0, 5, $now) === 25);
t('labels', Warmth::label(80)[0] === 'Hot' && Warmth::label(50)[0] === 'Warm' && Warmth::label(30)[0] === 'Cooling' && Warmth::label(5)[0] === 'Cold');

echo "Matcher\n";
t('tokens drop stopwords & dedupe', Matcher::tokens('Who can help me with AI governance and AI in banking?') === ['ai', 'governance', 'banking']);
$f = ['expertise' => 'AI governance, risk', 'how_they_help' => 'sponsor for banking pilots', 'what_they_do' => 'CDO', 'tags' => 'bfsi', 'role' => '', 'org' => 'HDFC', 'city' => 'Mumbai', 'notes' => ''];
t('expertise + help weights', Matcher::scoreProfile(['governance', 'banking'], $f, [], null) === 6.0);
t('pillar bonus +4', Matcher::scoreProfile(['governance'], $f, [5], 5) === 7.0);
t('no hit = 0', Matcher::scoreProfile(['kubernetes'], $f, [], null) === 0.0);

echo "Import\n";
$li = "Notes:\n\"When exporting your connection data...\"\n\nFirst Name,Last Name,URL,Email Address,Company,Position,Connected On\nAsha,Rao,https://www.linkedin.com/in/asha,asha@x.com,Acme,CTO,01 Jan 2025\n,,,,,,\nRavi,,https://www.linkedin.com/in/ravi,,Beta,Founder,02 Feb 2025\n";
$rows = ImportExport::parse($li);
t('LinkedIn: skips preamble & blanks', count($rows) === 2);
t('LinkedIn: maps fields', $rows[0]['org_name'] === 'Acme' && $rows[0]['role'] === 'CTO' && $rows[0]['linkedin'] === 'https://www.linkedin.com/in/asha');
t('LinkedIn: connected-on becomes how_met', str_contains($rows[1]['how_met'], 'LinkedIn'));
$g = "Given Name,Family Name,E-mail 1 - Value,Phone 1 - Value,Organization 1 - Name,Organization 1 - Title,Group Membership\nMeera,Iyer,m@x.com,+91 98,HDFC,CDO,* myContacts ::: bfsi\n";
$r2 = ImportExport::parse($g);
t('Google CSV mapped', $r2[0]['first_name'] === 'Meera' && $r2[0]['phone'] === '+91 98' && $r2[0]['org_name'] === 'HDFC');
t('Google labels to tags', str_contains($r2[0]['tags'], 'bfsi'));
t('Empty CSV', ImportExport::parse('') === []);

echo "Helpers\n";
t('money lakh/crore', money(1800000) === '₹18 L' && money(25000000) === '₹2.5 Cr' && money(5000) === '₹5,000');
t('initials', initials('Kumar Abhishek Shahi') === 'KA' && initials('x') === 'X');
t('escape', e('<b>"x"</b>') === '&lt;b&gt;&quot;x&quot;&lt;/b&gt;');
t('due label overdue', due_label(date('Y-m-d', strtotime('-2 days')))[1] === 'danger');

echo "Hubs (CR-0004)\n";
$rows = [['id'=>1,'slug'=>'academy','name'=>'Academy','parent_id'=>null],['id'=>7,'slug'=>'consulting','name'=>'Consulting','parent_id'=>null],
         ['id'=>5,'slug'=>'aiadoption','name'=>'AI Adoption','parent_id'=>7],['id'=>6,'slug'=>'strategy','name'=>'Strategy Consulting','parent_id'=>7]];
$flat = Hubs::flat($rows);
t('tree order: parent then children', array_column($flat, 'id') === [1, 7, 5, 6]);
t('child label shows path', $flat[2]['label'] === 'Consulting › AI Adoption' && $flat[2]['depth'] === 1);
t('descendants include self + children', Hubs::descendantIds($rows, 7) === [7, 5, 6] && Hubs::descendantIds($rows, 1) === [1]);
t('slugify', Hubs::slugify('  AI & Data / Labs! ') === 'ai-data-labs');
$ok = ['name'=>'Labs','color'=>'#112233','icon'=>'rocket','subdomain'=>'https://labs.thefinalleap.top/','parent_id'=>'7'];
$v = Hubs::validate($ok, null, $rows);
t('validate normalises site + slug', $v['subdomain'] === 'labs.thefinalleap.top' && $v['slug'] === 'labs' && $v['parent_id'] === 7);
$bad = fn(array $over, ?array $ex = null) => (function () use ($ok, $over, $rows, $ex) { try { Hubs::validate($over + $ok, $ex, $rows); return false; } catch (InvalidArgumentException $e) { return true; } })();
t('rejects bad colour / icon / site / empty name', $bad(['color'=>'red']) && $bad(['icon'=>'<script>']) && $bad(['subdomain'=>'bad host!']) && $bad(['name'=>' ']));
t('rejects duplicate slug', $bad(['name'=>'Academy', 'parent_id'=>null]));
t('rejects unknown parent and nesting under a sub-hub', $bad(['parent_id'=>'99']) && $bad(['parent_id'=>'5']));
t('rejects moving a hub under its own child', $bad(['parent_id'=>'5'], $rows[1]));
t('allows editing a hub without changing its slug', Hubs::validate(['name'=>'Consulting & Advisory', 'parent_id'=>null] + $ok, $rows[1], $rows)['slug'] === 'consulting');

echo "Graph (CR-0003)\n";
$lay = Graph::layout([1 => 3, 2 => 400, 0 => 5], [1, 2, 3]);
t('layout places every hub (empty ones too) + unassigned', count($lay['centres']) === 4 && isset($lay['centres'][3], $lay['centres'][0]));
t('ring grows with cluster size', $lay['radius'] > Graph::layout([1 => 3, 2 => 3], [1, 2])['radius']);
t('layout deterministic', Graph::layout([1 => 3, 2 => 400, 0 => 5], [1, 2, 3]) === $lay);
$pts = []; for ($i = 0; $i < 500; $i++) { [$x, $y] = Graph::spiral($i); $pts[round($x) . ',' . round($y)] = 1; }
t('spiral: 500 distinct finite points', count($pts) === 500);
$minD = PHP_FLOAT_MAX; $P = []; for ($i = 0; $i < 200; $i++) $P[] = Graph::spiral($i);
for ($i = 1; $i < 200; $i++) $minD = min($minD, hypot($P[$i][0] - $P[$i-1][0], $P[$i][1] - $P[$i-1][1]));
t('spiral keeps nodes apart (≥ 20px)', $minD > 20);

echo "Today (CR-0005)\n";
$mk = fn($sev, $ts, $type = 'followup', $done = '/x') => ['key' => "k$ts", 'severity' => $sev, 'ts' => $ts, 'type' => $type, 'done_url' => $done];
$al = [$mk('soon', 5), $mk('today', 20), $mk('nudge', 40, 'cold', null), $mk('overdue', 30), $mk('overdue', 10), $mk('nudge', 41, 'birthday', null), $mk('today', 15)];
$tb = Today::build($al, 2);
t('order overdue → today → nudge', array_column($tb['items'], 'ts') === [10, 30, 15, 20, 40]);
t('birthday nudges and "soon" are not listed; soon counted', $tb['soon'] === 1 && count($tb['items']) === 5);
t('progress counts only actionable items', $tb['open'] === 4 && $tb['total'] === 6 && $tb['pct'] === 33 && $tb['overdue'] === 2);
$many = []; for ($i = 0; $i < 12; $i++) $many[] = $mk('nudge', $i, 'cold', null);
t('reconnect nudges capped', count(Today::build($many, 0, 5)['items']) === 5);
t('empty list = 100% and no items', Today::build([], 0)['pct'] === 100 && Today::build([], 0)['items'] === []);
$sg = Today::suggestions(['title' => 'Send deck', 'contact_id' => 4, 'first_name' => 'Asha', 'last_name' => 'Rao', 'days' => 9], ['id' => 7, 'first_name' => 'Ravi', 'last_name' => null, 'strength' => 5], ['id' => 2, 'title' => 'Faculty']);
t('three suggestions with links', count($sg) === 3 && $sg[0]['url'] === '/people/4#commitments' && str_contains($sg[0]['text'], '9 days'));
t('no data → no suggestions', Today::suggestions(null, null, null) === []);

echo PHP_EOL . "$pass passed, $fail failed" . PHP_EOL;
exit($fail ? 1 : 0);
