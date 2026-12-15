<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\DB;

final class ImportExport
{
    private const MAP = [
        'first_name' => ['first name', 'first_name', 'given name', 'firstname'],
        'last_name'  => ['last name', 'last_name', 'family name', 'surname', 'lastname'],
        'email'      => ['email address', 'email', 'e-mail 1 - value', 'e-mail address', 'email 1'],
        'phone'      => ['phone', 'phone 1 - value', 'mobile phone', 'phone number', 'mobile'],
        'org_name'   => ['company', 'organization 1 - name', 'organisation', 'organization', 'org', 'org_name'],
        'role'       => ['position', 'organization 1 - title', 'title', 'job title', 'role'],
        'city'       => ['city', 'location', 'address 1 - city'],
        'linkedin'   => ['url', 'linkedin', 'profile url', 'linkedin url'],
        'tags'       => ['tags', 'labels', 'group membership'],
        'notes'      => ['notes', 'note'],
        'how_met'    => ['how_met', 'how met', 'connected on'],
    ];

    /** Parses CSV text into normalised rows (pure, unit-tested). */
    public static function parse(string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv);
        $lines = preg_split("/\r\n|\n|\r/", $csv) ?: [];
        // LinkedIn exports prepend notes; find the header row
        $start = 0;
        foreach ($lines as $i => $l) {
            $low = strtolower($l);
            if (str_contains($low, 'first name') || str_contains($low, 'first_name') || str_contains($low, 'given name')) { $start = $i; break; }
        }
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, implode("\n", array_slice($lines, $start)));
        rewind($fh);
        $header = fgetcsv($fh, 0, ',', '"', '\\');
        if (!$header) return [];
        $idx = [];
        foreach ($header as $i => $h) {
            $h = strtolower(trim((string)$h));
            foreach (self::MAP as $field => $aliases) {
                if (in_array($h, $aliases, true) && !isset($idx[$field])) { $idx[$field] = $i; }
            }
        }
        $rows = [];
        while (($r = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
            if (count(array_filter($r, fn($x) => trim((string)$x) !== '')) === 0) continue;
            $row = [];
            foreach ($idx as $f => $i) $row[$f] = trim((string)($r[$i] ?? ''));
            if (($row['how_met'] ?? '') !== '' && isset($idx['how_met']) && strtolower($header[$idx['how_met']]) === 'connected on') {
                $row['how_met'] = 'LinkedIn (connected ' . $row['how_met'] . ')';
            }
            if (!empty($row['tags'])) $row['tags'] = str_replace([' ::: ', ';', '* '], [',', ',', ''], $row['tags']);
            if (($row['first_name'] ?? '') === '' && ($row['last_name'] ?? '') === '') continue;
            if (($row['first_name'] ?? '') === '') { $row['first_name'] = $row['last_name']; $row['last_name'] = ''; }
            $rows[] = $row;
        }
        fclose($fh);
        return $rows;
    }

    public static function import(string $csv, string $extraTag = ''): array
    {
        $rows = self::parse($csv);
        $created = 0; $skipped = 0;
        foreach ($rows as $row) {
            $dupe = null;
            if (!empty($row['email'])) $dupe = DB::val('SELECT id FROM contacts WHERE email = ?', [$row['email']]);
            if (!$dupe && !empty($row['linkedin'])) $dupe = DB::val('SELECT id FROM contacts WHERE linkedin = ?', [$row['linkedin']]);
            if (!$dupe) $dupe = DB::val('SELECT id FROM contacts WHERE first_name = ? AND COALESCE(last_name, "") = ?', [$row['first_name'], $row['last_name'] ?? '']);
            if ($dupe) { $skipped++; continue; }
            if ($extraTag !== '') $row['tags'] = trim(($row['tags'] ?? '') . ',' . $extraTag, ',');
            try { Contacts::save($row + ['strength' => 2, 'cadence_days' => 90]); $created++; }
            catch (\Throwable $e) { $skipped++; }
        }
        return ['total' => count($rows), 'created' => $created, 'skipped' => $skipped];
    }

    public static function contactsForExport(): array
    {
        return DB::all("SELECT c.*, o.name org_name,
            (SELECT GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR ', ') FROM contact_tags ct JOIN tags t ON t.id = ct.tag_id WHERE ct.contact_id = c.id) tag_names,
            (SELECT GROUP_CONCAT(p.name ORDER BY p.sort_order SEPARATOR ', ') FROM contact_pillars cp JOIN pillars p ON p.id = cp.pillar_id WHERE cp.contact_id = c.id) pillar_names
            FROM contacts c LEFT JOIN organisations o ON o.id = c.org_id ORDER BY c.first_name, c.last_name");
    }

    public static function csv(): string
    {
        $cols = ['first_name','last_name','org_name','role','city','phone','whatsapp','email','linkedin','website','how_met','what_they_do',
                 'expertise','how_they_help','how_i_help','strength','cadence_days','birthday','tag_names','pillar_names','last_contacted_at','notes'];
        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, $cols, ',', '"', '\\');
        foreach (self::contactsForExport() as $c) {
            $line = [];
            foreach ($cols as $k) {
                $v = (string)($c[$k] ?? '');
                if ($v !== '' && in_array($v[0], ['=', '+', '-', '@'], true)) $v = "'" . $v; // CSV injection guard
                $line[] = $v;
            }
            fputcsv($fh, $line, ',', '"', '\\');
        }
        rewind($fh);
        return (string) stream_get_contents($fh);
    }

    public static function vcard(): string
    {
        $esc = fn($s) => str_replace(["\\", ";", ",", "\n"], ["\\\\", "\;", "\\,", "\\n"], (string)$s);
        $out = '';
        foreach (self::contactsForExport() as $c) {
            $out .= "BEGIN:VCARD\r\nVERSION:3.0\r\n";
            $out .= 'N:' . $esc($c['last_name']) . ';' . $esc($c['first_name']) . ";;;\r\n";
            $out .= 'FN:' . $esc(full_name($c)) . "\r\n";
            if ($c['org_name']) $out .= 'ORG:' . $esc($c['org_name']) . "\r\n";
            if ($c['role']) $out .= 'TITLE:' . $esc($c['role']) . "\r\n";
            if ($c['email']) $out .= 'EMAIL;TYPE=INTERNET:' . $esc($c['email']) . "\r\n";
            if ($c['phone']) $out .= 'TEL;TYPE=CELL:' . $esc($c['phone']) . "\r\n";
            if ($c['linkedin']) $out .= 'URL:' . $esc($c['linkedin']) . "\r\n";
            if ($c['birthday']) $out .= 'BDAY:' . $c['birthday'] . "\r\n";
            $note = trim(($c['what_they_do'] ?? '') . "\n" . ($c['how_they_help'] ? 'Can help: ' . $c['how_they_help'] : ''));
            if ($note !== '') $out .= 'NOTE:' . $esc($note) . "\r\n";
            $out .= "END:VCARD\r\n";
        }
        return $out;
    }

    public static function backup(): array
    {
        $tables = ['pillars','organisations','contacts','tags','contact_tags','contact_pillars','opportunities','interactions','commitments',
                   'followups','share_items','referrals','projects','project_contacts','asks','ask_contacts','settings'];
        $out = ['app' => 'tfl-connect', 'exported_at' => date('c'), 'tables' => []];
        foreach ($tables as $t) $out['tables'][$t] = DB::all("SELECT * FROM `$t`");
        return $out;
    }
}
