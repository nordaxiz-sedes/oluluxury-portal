<?php
declare(strict_types=1);

namespace Olh\Portal;

/**
 * Tiny request router. Matches METHOD + path against a registered list and
 * invokes [Class, 'method']. The path is taken from REQUEST_URI with the
 * portal base prefix stripped.
 */
final class Router
{
    /** @var array<int, array{method:string, path:string, handler:array{0:class-string,1:string}}> */
    private array $routes = [];

    public function get(string $path, array $handler): void {
        $this->routes[] = ['method' => 'GET', 'path' => $path, 'handler' => $handler];
    }

    public function post(string $path, array $handler): void {
        $this->routes[] = ['method' => 'POST', 'path' => $path, 'handler' => $handler];
    }

    public function dispatch(): void {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri    = $_SERVER['REQUEST_URI'] ?? '/';

        // Strip query string
        $qPos = strpos($uri, '?');
        if ($qPos !== false) $uri = substr($uri, 0, $qPos);

        // Strip the portal base path (auto-derived from APP_URL or script dir)
        $base = \olh_base_path();
        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }
        if ($uri === '' || $uri === false) $uri = '/';

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;
            if ($route['path'] !== $uri) continue;

            [$class, $action] = $route['handler'];
            $controller = new $class();
            $controller->$action();
            return;
        }

        http_response_code(404);
        echo '<h1>404 — Not found</h1><p>The page you requested does not exist.</p>';
        echo '<p><a href="' . \e(\url('/')) . '">Back to portal</a></p>';
    }
}
