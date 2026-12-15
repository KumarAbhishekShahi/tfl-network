<?php
declare(strict_types=1);

// connect/ is both the app root and the web root (subdomain document root).
// Internal folders (app, config, database, tools) are blocked by .htaccess.
define('APP_ROOT', dirname(__DIR__));
define('PUBLIC_ROOT', APP_ROOT);
define('CONFIG_FILE', getenv('TFL_CONFIG') ?: APP_ROOT . '/config/config.php'); // TFL_CONFIG lets tests use a throwaway config

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) return;
    $path = APP_ROOT . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($path)) require $path;
});

require APP_ROOT . '/app/Core/helpers.php';

function config(?string $key = null, $default = null) {
    static $cfg = null;
    if ($cfg === null) {
        $cfg = is_file(CONFIG_FILE) ? require CONFIG_FILE : [];
    }
    if ($key === null) return $cfg;
    $val = $cfg;
    foreach (explode('.', $key) as $part) {
        if (!is_array($val) || !array_key_exists($part, $val)) return $default;
        $val = $val[$part];
    }
    return $val;
}

date_default_timezone_set((string) config('timezone', 'Asia/Kolkata'));

$debug = (bool) config('debug', false);
ini_set('display_errors', $debug ? '1' : '0');
error_reporting(E_ALL);

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('tflconnect');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'secure' => $secure,
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}
