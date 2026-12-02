<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{method:string,pattern:string,handler:callable|array|string,middleware:array}> */
    private array $routes = [];

    public function get(string $uri, callable|array|string $handler, array $middleware = []): void
    {
        $this->add('GET', $uri, $handler, $middleware);
    }

    public function post(string $uri, callable|array|string $handler, array $middleware = []): void
    {
        $this->add('POST', $uri, $handler, $middleware);
    }

    public function any(string $uri, callable|array|string $handler, array $middleware = []): void
    {
        $this->add('GET|POST|PUT|PATCH|DELETE', $uri, $handler, $middleware);
    }

    private function add(string $method, string $uri, callable|array|string $handler, array $middleware): void
    {
        $parts = preg_split('/(\{[a-zA-Z_]+\})/', $uri, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$uri];
        $pattern = '';
        foreach ($parts as $part) {
            if (preg_match('/^\{([a-zA-Z_]+)\}$/', $part, $m)) {
                $pattern .= '(?P<' . $m[1] . '>[^/]+)';
            } else {
                $pattern .= preg_quote($part, '~');
            }
        }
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

            $handler = $this->resolveHandler($route['handler']);
            $this->runMiddleware($route['middleware'], static fn() => call_user_func($handler, $params));
            return;
        }

        http_response_code(404);
        View::render('errors/404', ['title' => 'Página não encontrada'], 'none');
    }

    private function resolveHandler(callable|array|string $handler): callable
    {
        if (is_callable($handler)) {
            return $handler;
        }

        if (is_array($handler) && count($handler) === 2 && is_string($handler[0]) && class_exists($handler[0]) && is_string($handler[1])) {
            $instance = new $handler[0]();
            if (method_exists($instance, $handler[1])) {
                return [$instance, $handler[1]];
            }
        }

        throw new \InvalidArgumentException('Handler de rota inválido.');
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
