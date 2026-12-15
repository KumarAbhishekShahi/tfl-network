<?php
// Local dev only: php -S localhost:8080 -t public tools/dev-router.php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== '/' && is_file(__DIR__ . '/../public' . $path)) return false;
if ($path === '/install.php') { require __DIR__ . '/../public/install.php'; return true; }
require __DIR__ . '/../public/index.php';
