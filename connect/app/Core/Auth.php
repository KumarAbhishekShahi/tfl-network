<?php
declare(strict_types=1);
namespace App\Core;

final class Auth
{
    private const MAX_ATTEMPTS = 6;
    private const WINDOW_MIN = 15;

    public static function user(): ?array
    {
        if (empty($_SESSION['uid'])) return null;
        static $u = null;
        if ($u === null) $u = DB::one('SELECT id, name, email FROM users WHERE id = ?', [$_SESSION['uid']]);
        return $u;
    }

    public static function check(): bool { return self::user() !== null; }

    public static function requireLogin(): void
    {
        if (self::check()) {
            // idle timeout 12h
            if (isset($_SESSION['last']) && time() - $_SESSION['last'] > 43200) { self::logout(); }
            else { $_SESSION['last'] = time(); return; }
        }
        if (is_ajax()) json_out(['error' => 'Not signed in'], 401);
        $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? '/';
        redirect('/login');
    }

    public static function throttled(string $ip): bool
    {
        $n = (int) DB::val('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > (NOW() - INTERVAL ' . self::WINDOW_MIN . ' MINUTE)', [$ip]);
        return $n >= self::MAX_ATTEMPTS;
    }

    public static function attempt(string $email, string $password, string $ip): bool
    {
        $u = DB::one('SELECT * FROM users WHERE email = ?', [strtolower(trim($email))]);
        if ($u && password_verify($password, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int) $u['id'];
            $_SESSION['last'] = time();
            DB::q('DELETE FROM login_attempts WHERE ip = ?', [$ip]);
            if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                DB::update('users', (int)$u['id'], ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
            }
            return true;
        }
        DB::insert('login_attempts', ['ip' => $ip]);
        return false;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}
