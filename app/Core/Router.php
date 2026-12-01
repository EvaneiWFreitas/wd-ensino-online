<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{method:string,pattern:string,handler:callable,middleware:array}> */
    private array $routes = [];

    public function get(string $uri, callable $handler, array $middleware = []): void
    {
        $this->add('GET', $uri, $handler, $middleware);
    }

    public function post(string $uri, callable $handler, array $middleware = []): void
    {
        $this->add('POST', $uri, $handler, $middleware);
    }

    public function any(string $uri, callable $handler, array $middleware = []): void
    {
        $this->add('GET|POST|PUT|PATCH|DELETE', $uri, $handler, $middleware);
    }

    private function add(string $method, string $uri, callable $handler, array $middleware): void
    {
        $pattern = preg_replace_callback('/\{([a-zA-Z_]+)\}/', static fn($m) => '(?P<' . $m[1] . '>[^/]+)', preg_quote($uri, '~'));
        $this->routes[] = [
            'method' => $method,
            'pattern' => '~^' . $pattern . '$~',
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        foreach ($this->routes as $route) {
            if (!in_array($method, explode('|', $route['method']), true)) {
                continue;
            }
            if (!preg_match($route['pattern'], $uri, $matches)) {
                continue;
            }

            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = urldecode($value);
                }
            }

            $this->runMiddleware($route['middleware'], static fn() => call_user_func($route['handler'], $params));
            return;
        }

        http_response_code(404);
        View::render('errors/404', ['title' => 'Página não encontrada'], 'dashboard');
    }

    private function runMiddleware(array $middlewares, callable $next): void
    {
        $pipeline = $next;
        foreach (array_reverse($middlewares) as $middleware) {
            $pipeline = static function () use ($middleware, $pipeline): void {
                $instance = is_string($middleware) ? new $middleware() : $middleware;
                $instance->handle($pipeline);
            };
        }
        $pipeline();
    }
}
