<?php
// Unit tests for pure logic. Run: php tests/run.php
declare(strict_types=1);
require __DIR__ . '/../connect/app/bootstrap.php';
use App\Services\{Warmth, Matcher, ImportExport};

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

echo PHP_EOL . "$pass passed, $fail failed" . PHP_EOL;
exit($fail ? 1 : 0);
