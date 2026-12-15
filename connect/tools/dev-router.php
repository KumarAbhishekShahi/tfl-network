<?php
// Local dev only (php -S ignores .htaccess, so mirror its rules here):
//   php -S 127.0.0.1:8070 -t connect connect/tools/dev-router.php
$root = dirname(__DIR__);
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (preg_match('#^/(app|config|database|tools)(/|$)|/\.|\.(sql|md|sh|log|ini|dist)$#i', $path)) { http_response_code(403); echo 'Forbidden'; return true; }
if (str_starts_with($path, '/uploads/') && !preg_match('#\.(jpe?g|png|webp|gif)$#i', $path)) { http_response_code(403); echo 'Forbidden'; return true; }
if ($path === '/install.php') { require $root . '/install.php'; return true; }
if ($path !== '/' && is_file($root . $path) && !str_ends_with($path, '.php')) return false;
require $root . '/index.php';
