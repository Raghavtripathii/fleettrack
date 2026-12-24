<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
/** @var array<string, mixed> */
    private array $data = [];

    public function __construct()
    {
        $this->data = $_POST;

        if (str_contains(
            strtolower($_SERVER['CONTENT_TYPE'] ?? ''),
            'application/json'
        )) {
            $json = file_get_contents('php://input');

            $decoded = json_decode($json ?: '', true);

            if (is_array($decoded)) {
                $this->data = $decoded;
            }
        }
    }

    public function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public function path(): string
    {
        $path = parse_url(
            $_SERVER['REQUEST_URI'] ?? '/',
            PHP_URL_PATH
        );

        $path = is_string($path) ? $path : '/';

        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        return $path;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

/** @return array<string, mixed> */
    public function all(): array
    {
        return $this->data;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(
            str_replace('-', '_', $name)
        );

        return isset($_SERVER[$key])
            ? (string) $_SERVER[$key]
            : null;
    }

    public function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }
}
