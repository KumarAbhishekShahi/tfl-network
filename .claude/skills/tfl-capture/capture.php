<?php
declare(strict_types=1);
/**
 * TFL Connect — capture.php: insert structured JSON into the DB (dev/ops tool, never deployed).
 * Usage:  php capture.php [--dry] < payload.json     (payload = one object or an array of objects)
 *         php capture.php --find "name"               (list matching contacts: id | name | org | city)
 * DB from env: DB_HOST DB_PORT DB_NAME DB_USER DB_PASS  (defaults match docker-compose).
 * Idempotent: commitments / shares / followups / referrals are skipped if an identical open row exists.
 */
$e = fn($k, $d) => getenv($k) !== false && getenv($k) !== '' ? getenv($k) : $d;
$pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $e('DB_HOST', 'db'), (int)$e('DB_PORT', 3306), $e('DB_NAME', 'tfl_network')),
    $e('DB_USER', 'tfl'), $e('DB_PASS', 'tflpass'),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

function q(PDO $p, string $sql, array $a = []): PDOStatement { $s = $p->prepare($sql); $s->execute($a); return $s; }
function nul($v) { $v = is_string($v) ? trim($v) : $v; return $v === '' || $v === null ? null : $v; }
function pick($v, array $allowed, string $def, string $what): string {
    $v = strtolower((string)($v ?? $def));
    if (!in_array($v, $allowed, true)) throw new RuntimeException("$what '$v' invalid; allowed: " . implode('|', $allowed));
    return $v;
}
function dt($v, bool $time) { $v = nul($v); if ($v === null) return null; $t = strtotime((string)$v);
    if ($t === false) throw new RuntimeException("bad date '$v'"); return date($time ? 'Y-m-d H:i:s' : 'Y-m-d', $t); }

if (($argv[1] ?? '') === '--find') {
    $n = '%' . trim((string)($argv[2] ?? '')) . '%';
    foreach (q($pdo, "SELECT c.id, CONCAT_WS(' ',c.first_name,c.last_name) n, o.name org, c.city FROM contacts c LEFT JOIN organisations o ON o.id=c.org_id
        WHERE c.archived=0 AND (CONCAT_WS(' ',c.first_name,c.last_name) LIKE ? OR c.email LIKE ? OR c.phone LIKE ?) ORDER BY c.is_demo, n LIMIT 15", [$n, $n, $n]) as $r)
        echo implode(' | ', [$r['id'], $r['n'], $r['org'] ?? '-', $r['city'] ?? '-']), "\n";
    exit(0);
}
$dry = in_array('--dry', $argv, true);
$data = json_decode((string)stream_get_contents(STDIN), true);
if (!is_array($data)) { fwrite(STDERR, "ERROR: stdin is not valid JSON\n"); exit(2); }
if (array_key_exists('contact', $data) || array_key_exists('opportunity', $data) || array_key_exists('ask', $data)) $data = [$data];

const CF = ['role','city','phone','whatsapp','email','linkedin','website','how_met','what_they_do','expertise','how_they_help','how_i_help','notes'];

function pillarId(PDO $p, $name): ?int {
    if (nul($name) === null) return null;
    $r = q($p, 'SELECT id FROM pillars WHERE LOWER(name)=LOWER(?)', [trim((string)$name)])->fetchColumn();
    if (!$r) throw new RuntimeException("unknown pillar '$name'");
    return (int)$r;
}
function orgId(PDO $p, $name): ?int {
    if (nul($name) === null) return null;
    $r = q($p, 'SELECT id FROM organisations WHERE LOWER(name)=LOWER(?)', [trim((string)$name)])->fetchColumn();
    if ($r) return (int)$r;
    q($p, 'INSERT INTO organisations (name) VALUES (?)', [trim((string)$name)]);
    return (int)$p->lastInsertId();
}
function contactId(PDO $p, $c, array &$log): ?int {
    if ($c === null) return null;
    $m = is_array($c) ? ($c['match'] ?? $c['id'] ?? $c['name'] ?? null) : $c;
    $new = is_array($c) ? ($c['create'] ?? null) : null;
    if (is_array($c) && isset($c['name']) && !isset($c['match']) && !isset($c['id'])) $new = $new ?? $c; // inline new contact
    if (is_int($m) || (is_string($m) && ctype_digit($m))) {
        if (!q($p, 'SELECT 1 FROM contacts WHERE id=?', [(int)$m])->fetchColumn()) throw new RuntimeException("no contact id $m");
        return (int)$m;
    }
    if (is_string($m) && $m !== '') {
        $rows = q($p, "SELECT id, CONCAT_WS(' ',first_name,last_name) n FROM contacts WHERE archived=0 AND LOWER(CONCAT_WS(' ',first_name,last_name))=LOWER(?) ORDER BY is_demo", [trim($m)])->fetchAll();
        if (count($rows) === 1) return (int)$rows[0]['id'];
        if (!$rows) $rows = q($p, "SELECT id, CONCAT_WS(' ',first_name,last_name) n FROM contacts WHERE archived=0 AND CONCAT_WS(' ',first_name,last_name) LIKE ? LIMIT 8", ['%' . trim($m) . '%'])->fetchAll();
        if (count($rows) === 1 && !$new) return (int)$rows[0]['id'];
        if ($rows && !$new) throw new RuntimeException("ambiguous contact '$m': " . implode('; ', array_map(fn($r) => "{$r['id']}={$r['n']}", $rows)) . " — pass the id");
        if ($rows && $new && count($rows) >= 1 && empty($new['force'])) throw new RuntimeException("contact '$m' may already exist: " . implode('; ', array_map(fn($r) => "{$r['id']}={$r['n']}", $rows)) . " — use the id, or set create.force=true");
    }
    if (!$new) throw new RuntimeException('contact not found and no "create" given');
    $name = trim((string)($new['name'] ?? $m ?? ''));
    $first = $new['first_name'] ?? (explode(' ', $name, 2)[0] ?? ''); $last = $new['last_name'] ?? (explode(' ', $name, 2)[1] ?? null);
    if ($first === '') throw new RuntimeException('create needs a name');
    $cols = ['first_name' => $first, 'last_name' => nul($last)];
    foreach (CF as $f) if (nul($new[$f] ?? null) !== null) $cols[$f] = trim((string)$new[$f]);
    if (isset($new['org'])) $cols['org_id'] = orgId($p, $new['org']);
    if (isset($new['strength'])) $cols['strength'] = max(1, min(5, (int)$new['strength']));
    if (isset($new['cadence_days'])) $cols['cadence_days'] = max(1, (int)$new['cadence_days']);
    if (isset($new['birthday'])) $cols['birthday'] = dt($new['birthday'], false);
    q($p, 'INSERT INTO contacts (' . implode(',', array_keys($cols)) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($cols));
    $id = (int)$p->lastInsertId(); $log[] = "contact+ #$id $first " . ($last ?? '');
    return $id;
}

$out = [];
$pdo->beginTransaction();
try {
    foreach ($data as $i => $b) {
        $log = [];
        $cid = contactId($pdo, $b['contact'] ?? null, $log);
        if ($cid) {
            $set = []; $args = [];
            foreach (($b['update'] ?? []) as $k => $v) {
                if (in_array($k, CF, true)) { $set[] = "$k=?"; $args[] = nul($v); }
                elseif ($k === 'org') { $set[] = 'org_id=?'; $args[] = orgId($pdo, $v); }
                elseif ($k === 'strength') { $set[] = 'strength=?'; $args[] = max(1, min(5, (int)$v)); }
                elseif ($k === 'cadence_days') { $set[] = 'cadence_days=?'; $args[] = max(1, (int)$v); }
                elseif ($k === 'birthday') { $set[] = 'birthday=?'; $args[] = dt($v, false); }
                else throw new RuntimeException("cannot update field '$k'");
            }
            if (nul($b['notes_append'] ?? null) !== null) { $set[] = "notes=CONCAT_WS('\n', notes, ?)"; $args[] = '[' . date('Y-m-d') . '] ' . trim($b['notes_append']); }
            if ($set) { q($pdo, 'UPDATE contacts SET ' . implode(',', $set) . ' WHERE id=?', [...$args, $cid]); $log[] = 'updated ' . count($set) . ' field(s)'; }
            foreach (($b['pillars'] ?? []) as $pn) { q($pdo, 'INSERT IGNORE INTO contact_pillars (contact_id,pillar_id) VALUES (?,?)', [$cid, pillarId($pdo, $pn)]); }
            if (!empty($b['pillars'])) $log[] = 'pillars ' . implode(',', $b['pillars']);
            if (isset($b['interaction'])) {
                $x = $b['interaction']; $when = dt($x['when'] ?? null, true) ?? date('Y-m-d H:i:s');
                q($pdo, 'INSERT INTO interactions (contact_id,type,occurred_at,summary,outcome,sentiment,pillar_id) VALUES (?,?,?,?,?,?,?)',
                    [$cid, pick($x['type'] ?? null, ['call','meeting','whatsapp','email','linkedin','event','other'], 'call', 'interaction type'), $when,
                     trim((string)($x['summary'] ?? '')) ?: throw new RuntimeException('interaction needs summary'), nul($x['outcome'] ?? null),
                     max(-1, min(1, (int)($x['sentiment'] ?? 0))), pillarId($pdo, $x['pillar'] ?? null)]);
                q($pdo, 'UPDATE contacts SET last_contacted_at=GREATEST(COALESCE(last_contacted_at,?),?) WHERE id=?', [$when, $when, $cid]);
                $log[] = 'interaction+';
            }
            foreach (($b['commitments'] ?? []) as $x) {
                $t = trim((string)($x['title'] ?? '')); if ($t === '') throw new RuntimeException('commitment needs title');
                $o = pick($x['owner'] ?? null, ['me','them'], 'me', 'commitment owner');
                if (q($pdo, "SELECT 1 FROM commitments WHERE contact_id=? AND owner=? AND title=? AND status='open'", [$cid, $o, $t])->fetchColumn()) { $log[] = "commitment skip(dup) $t"; continue; }
                q($pdo, 'INSERT INTO commitments (contact_id,owner,title,due_date) VALUES (?,?,?,?)', [$cid, $o, $t, dt($x['due'] ?? null, false)]); $log[] = "commitment+ [$o] $t";
            }
            foreach (($b['followups'] ?? []) as $x) {
                $t = trim((string)($x['title'] ?? '')); $w = dt($x['when'] ?? null, true);
                if ($t === '' || !$w) throw new RuntimeException('followup needs title and when');
                if (q($pdo, "SELECT 1 FROM followups WHERE contact_id=? AND title=? AND scheduled_at=? AND status='scheduled'", [$cid, $t, $w])->fetchColumn()) { $log[] = "followup skip(dup) $t"; continue; }
                q($pdo, 'INSERT INTO followups (contact_id,kind,title,scheduled_at,duration_min,location,agenda) VALUES (?,?,?,?,?,?,?)',
                    [$cid, pick($x['kind'] ?? null, ['meeting','call','followup'], 'followup', 'followup kind'), $t, $w, max(5, (int)($x['duration_min'] ?? 30)), nul($x['location'] ?? null), nul($x['agenda'] ?? null)]); $log[] = "followup+ $t";
            }
            foreach (($b['shares'] ?? []) as $x) {
                $t = trim((string)($x['title'] ?? '')); if ($t === '') throw new RuntimeException('share needs title');
                $d = pick($x['direction'] ?? null, ['to_them','from_them'], 'to_them', 'share direction');
                if (q($pdo, "SELECT 1 FROM share_items WHERE contact_id=? AND direction=? AND title=? AND status='pending'", [$cid, $d, $t])->fetchColumn()) { $log[] = "share skip(dup) $t"; continue; }
                q($pdo, 'INSERT INTO share_items (contact_id,direction,title,url,notes) VALUES (?,?,?,?,?)', [$cid, $d, $t, nul($x['url'] ?? null), nul($x['notes'] ?? null)]); $log[] = "share+ $t";
            }
            foreach (($b['referrals'] ?? []) as $x) {   // this contact is the referrer
                $rid = isset($x['referred']) ? contactId($pdo, $x['referred'], $log) : null; $nm = nul($x['referred_name'] ?? null);
                if (!$rid && !$nm) throw new RuntimeException('referral needs referred or referred_name');
                q($pdo, 'INSERT INTO referrals (referrer_id,referred_id,referred_name,purpose,pillar_id,status,notes) VALUES (?,?,?,?,?,?,?)',
                    [$cid, $rid, $rid ? null : $nm, nul($x['purpose'] ?? null), pillarId($pdo, $x['pillar'] ?? null),
                     pick($x['status'] ?? null, ['requested','made','met','converted','stalled'], 'requested', 'referral status'), nul($x['notes'] ?? null)]); $log[] = 'referral+';
            }
        }
        if (isset($b['opportunity'])) {
            $x = $b['opportunity']; $t = trim((string)($x['title'] ?? '')); if ($t === '') throw new RuntimeException('opportunity needs title');
            if (q($pdo, 'SELECT 1 FROM opportunities WHERE title=? AND COALESCE(source_contact_id,0)=?', [$t, $cid ?? 0])->fetchColumn()) $log[] = "opportunity skip(dup) $t";
            else { q($pdo, 'INSERT INTO opportunities (title,type,pillar_id,source_contact_id,org_id,value,probability,stage,next_step,next_step_date,notes) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                [$t, pick($x['type'] ?? null, ['project','consulting','training','partnership','speaking','faculty','hiring','investment','other'], 'project', 'opportunity type'),
                 pillarId($pdo, $x['pillar'] ?? null), $cid, orgId($pdo, $x['org'] ?? null), max(0, (float)($x['value'] ?? 0)), max(0, min(100, (int)($x['probability'] ?? 20))),
                 pick($x['stage'] ?? null, ['identified','contacted','discussing','proposal','won','lost','parked'], 'identified', 'opportunity stage'),
                 nul($x['next_step'] ?? null), dt($x['next_step_date'] ?? null, false), nul($x['notes'] ?? null)]); $log[] = "opportunity+ $t"; }
        }
        if (isset($b['ask'])) {
            $x = $b['ask']; $t = trim((string)($x['title'] ?? '')); if ($t === '') throw new RuntimeException('ask needs title');
            q($pdo, 'INSERT INTO asks (pillar_id,title,details,keywords,needed_by) VALUES (?,?,?,?,?)', [pillarId($pdo, $x['pillar'] ?? null), $t, nul($x['details'] ?? null), nul($x['keywords'] ?? null), dt($x['needed_by'] ?? null, false)]);
            $aid = (int)$pdo->lastInsertId(); $log[] = "ask+ #$aid $t";
            if ($cid) { q($pdo, 'INSERT IGNORE INTO ask_contacts (ask_id,contact_id) VALUES (?,?)', [$aid, $cid]); $log[] = 'shortlisted contact'; }
        }
        $out[] = '#' . ($i + 1) . ($cid ? " c$cid" : '') . ': ' . implode('; ', $log);
    }
    if ($dry) { $pdo->rollBack(); echo "DRY RUN — validated, nothing saved\n"; }
    else $pdo->commit();
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, 'ERROR (nothing saved): ' . $ex->getMessage() . "\n"); exit(1);
}
echo implode("\n", $out), "\n";
