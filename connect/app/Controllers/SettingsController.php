<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{DB, View, Auth};
use App\Services\{ImportExport, Demo};

final class SettingsController
{
    public function index(): void
    {
        View::render('settings/index', ['title' => 'Settings', 'user' => Auth::user(),
            'demo' => (int) DB::val('SELECT COUNT(*) FROM contacts WHERE is_demo = 1'),
            'counts' => ['people' => (int) DB::val('SELECT COUNT(*) FROM contacts'), 'conversations' => (int) DB::val('SELECT COUNT(*) FROM interactions'), 'opportunities' => (int) DB::val('SELECT COUNT(*) FROM opportunities')]]);
    }

    public function profile(): void
    {
        $u = Auth::user();
        $row = DB::one('SELECT * FROM users WHERE id = ?', [$u['id']]);
        if (!password_verify((string)($_POST['current'] ?? ''), $row['password_hash'])) { flash('Current password is wrong.', 'error'); redirect('/settings'); }
        $upd = ['name' => trim((string) input('name')) ?: $row['name']];
        $email = strtolower(trim((string) input('email')));
        if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) $upd['email'] = $email;
        $new = (string)($_POST['new_password'] ?? '');
        if ($new !== '') {
            if (strlen($new) < 10) { flash('New password must be at least 10 characters.', 'error'); redirect('/settings'); }
            $upd['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
        }
        DB::update('users', (int)$u['id'], $upd);
        session_regenerate_id(true);
        flash('Profile updated.'); redirect('/settings');
    }

    public function import(): void
    {
        $f = $_FILES['csv'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 5 * 1024 * 1024) { flash('Choose a CSV file under 5 MB.', 'error'); redirect('/settings#import'); }
        $res = ImportExport::import((string) file_get_contents($f['tmp_name']), trim((string) input('tag')));
        flash("Imported {$res['created']} of {$res['total']} contacts ({$res['skipped']} duplicates/invalid skipped).");
        redirect('/people');
    }

    public function export(string $fmt): void
    {
        $stamp = date('Y-m-d');
        if ($fmt === 'csv') { header('Content-Type: text/csv; charset=utf-8'); header("Content-Disposition: attachment; filename=\"tfl-contacts-$stamp.csv\""); echo "\xEF\xBB\xBF" . ImportExport::csv(); return; }
        if ($fmt === 'vcf') { header('Content-Type: text/vcard; charset=utf-8'); header("Content-Disposition: attachment; filename=\"tfl-contacts-$stamp.vcf\""); echo ImportExport::vcard(); return; }
        if ($fmt === 'json') { header('Content-Type: application/json'); header("Content-Disposition: attachment; filename=\"tfl-backup-$stamp.json\""); echo json_encode(ImportExport::backup(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE); return; }
        http_response_code(404);
    }

    public function demo(): void
    {
        if (input('action') === 'clear') { Demo::clear(); flash('Demo data removed. Your own data is untouched.'); redirect('/settings'); }
        if ((int) DB::val('SELECT COUNT(*) FROM contacts WHERE is_demo = 1') === 0) Demo::load();
        flash('Demo data loaded — explore away. Remove it any time from Settings.');
        redirect('/');
    }
}
