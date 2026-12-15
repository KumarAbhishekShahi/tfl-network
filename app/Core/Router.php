<?php
declare(strict_types=1);
namespace App\Core;

final class Router
{
    private array $routes = [];

    public function get(string $path, $handler, bool $public = false): void { $this->add('GET', $path, $handler, $public); }
    public function post(string $path, $handler, bool $public = false): void { $this->add('POST', $path, $handler, $public); }

    private function add(string $method, string $path, $handler, bool $public): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', rtrim($path, '/') ?: '/') . '$#';
        $this->routes[] = compact('method', 'regex', 'handler', 'public');
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $path = rtrim($path, '/') ?: '/';
        $allowed = false;
        foreach ($this->routes as $r) {
            if (!preg_match($r['regex'], $path, $m)) continue;
            if ($r['method'] !== $method) { $allowed = true; continue; }
            if (!$r['public']) Auth::requireLogin();
            if ($method === 'POST') Csrf::check();
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            [$class, $fn] = $r['handler'];
            (new $class())->$fn(...array_values($params));
            return;
        }
        http_response_code($allowed ? 405 : 404);
        View::render('errors/404', ['title' => 'Not found']);
    }
}
