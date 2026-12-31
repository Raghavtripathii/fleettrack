<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
/** @var list<array<string, mixed>> */
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    private function add(
        string $method,
        string $path,
        callable $handler
    ): void {
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'handler' => $handler
        ];
    }

    public function dispatch(Request $request): Response
    {
        $bodyError = $request->bodyError();
        if ($bodyError !== null) {
            return Response::json([
                'error' => $bodyError === 413 ? 'Request body too large.' : 'Malformed JSON request.',
            ], $bodyError);
        }
        foreach ($this->routes as $route) {
            if ($route['method'] !== $request->method()) {
                continue;
            }

            $pattern = preg_replace_callback(
                '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
                static function (array $matches): string {
                    return '(?P<' . $matches[1] . '>[^/]+)';
                },
                $route['path']
            );

            if (!is_string($pattern)) {
                continue;
            }

            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $request->path(), $matches)) {
                $params = array_filter(
                    $matches,
                    static fn ($key): bool => is_string($key),
                    ARRAY_FILTER_USE_KEY
                );

                $response = ($route['handler'])(
                    $request,
                    $params
                );

                if (!$response instanceof Response) {
                    throw new \RuntimeException(
                        'Route handler must return a Response.'
                    );
                }

                return $response;
            }
        }

        return Response::html(
            '<h1>404 - Page Not Found</h1>',
            404
        );
    }
}
