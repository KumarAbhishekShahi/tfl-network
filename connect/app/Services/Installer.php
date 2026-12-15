<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\DB;

/** Shared by the web installer (connect/install.php) and the CLI (tools/install-cli.php). */
final class Installer
{
    public static function run(array $db, string $name, string $email, string $password, string $baseUrl, bool $writeConfig = true): void
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new \InvalidArgumentException('Enter a valid email.');
        if (strlen($password) < 10) throw new \InvalidArgumentException('Password must be at least 10 characters.');
        if (trim($name) === '') throw new \InvalidArgumentException('Enter your name.');
        $pdo = DB::connect($db);
        self::migrate($pdo);
        if ((int) DB::val('SELECT COUNT(*) FROM users') === 0) {
            DB::insert('users', ['name' => trim($name), 'email' => $email, 'password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        }
        if ($writeConfig) self::writeConfig($db, $baseUrl);
    }

    /** Idempotent: schema uses CREATE TABLE IF NOT EXISTS, seed uses INSERT IGNORE, then numbered migrations. */
    public static function migrate(\PDO $pdo): void
    {
        $files = ['schema.sql', 'seed.sql'];
        foreach (glob(APP_ROOT . '/database/migrations/*.sql') ?: [] as $m) $files[] = 'migrations/' . basename($m);
        foreach ($files as $f) {
            $sql = (string) file_get_contents(APP_ROOT . '/database/' . $f);
            foreach (preg_split('/;\s*\n/', $sql) as $stmt) {
                $stmt = trim(preg_replace('/^\s*--.*$/m', '', $stmt));
                if ($stmt !== '') $pdo->exec($stmt);
            }
        }
    }

    public static function writeConfig(array $db, string $baseUrl): void
    {
        $cfg = "<?php\nreturn " . var_export([
            'app_name' => 'TFL Connect', 'base_url' => rtrim($baseUrl, '/') ?: 'https://connect.thefinalleap.top',
            'timezone' => 'Asia/Kolkata', 'currency' => '₹', 'db' => $db, 'debug' => (getenv('APP_DEBUG') === '1'),
        ], true) . ";\n";
        if (@file_put_contents(CONFIG_FILE, $cfg) === false) {
            throw new \RuntimeException('Could not write config/config.php — make the config folder writable (755) and retry.');
        }
        @chmod(CONFIG_FILE, 0640);
    }
}
