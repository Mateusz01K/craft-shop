<?php

declare(strict_types=1);

namespace CraftShop\App;

/**
 * Simple router: patterns with parameters in braces, e.g. /product/{slug} or /img/product/{id}.svg.
 */
final class Router
{
    /** @var list<array{method: string, pattern: string, regex: string, handler: array{class-string, string}}> */
    private array $routes = [];

    /** @param array{class-string, string} $handler */
    public function get(string $pattern, array $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    /** @param array{class-string, string} $handler */
    public function post(string $pattern, array $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    /**
     * @return array{handler: array{class-string, string}, params: array<string, string>, pattern: string}|null
     */
    public function match(string $method, string $path): ?array
    {
        $method = $method === 'HEAD' ? 'GET' : $method;
        $path = '/' . trim(rawurldecode($path), '/');

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method || !preg_match($route['regex'], $path, $m)) {
                continue;
            }
            $params = array_filter($m, static fn ($key) => is_string($key), ARRAY_FILTER_USE_KEY);
            return ['handler' => $route['handler'], 'params' => $params, 'pattern' => $route['pattern']];
        }
        return null;
    }

    /** Whether the path has a route for another method (then the answer is 405, not 404). */
    public function hasPath(string $path): bool
    {
        foreach (['GET', 'POST'] as $method) {
            if ($this->match($method, $path) !== null) {
                return true;
            }
        }
        return false;
    }

    /** @param array{class-string, string} $handler */
    private function add(string $method, string $pattern, array $handler): void
    {
        $this->routes[] = [
            'method' => $method,
            'pattern' => $pattern,
            'regex' => self::compile($pattern),
            'handler' => $handler,
        ];
    }

    private static function compile(string $pattern): string
    {
        $parts = preg_split('/(\{\w+\})/', $pattern, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $regex = '';
        foreach ($parts as $part) {
            $regex .= preg_match('/^\{(\w+)\}$/', $part, $m)
                ? '(?P<' . $m[1] . '>[^/]+?)'
                : preg_quote($part, '#');
        }
        return '#^' . ($regex === '' ? '/' : $regex) . '$#u';
    }
}
