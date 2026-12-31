<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    public const MAX_BODY_BYTES = 1048576;
    /** @var array<string, mixed> */
    private array $data = [];
    private ?int $bodyError = null;

    public function __construct()
    {
        $length = $_SERVER['CONTENT_LENGTH'] ?? '0';
        if (is_numeric($length) && (float) $length > self::MAX_BODY_BYTES) {
            $this->bodyError = 413;
            return;
        }

        $this->data = $_POST;
        $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));
        if ($type === 'application/json') {
            $json = file_get_contents('php://input', false, null, 0, self::MAX_BODY_BYTES + 1);
            if ($json === false) {
                $this->bodyError = 400;
                return;
            }
            if (strlen($json) > self::MAX_BODY_BYTES) {
                $this->bodyError = 413;
                return;
            }
            try {
                $this->data = self::decodeJsonObject($json);
            } catch (\JsonException | \InvalidArgumentException) {
                $this->bodyError = 400;
            }
        }
    }

    /** @return array<string, mixed> */
    public static function decodeJsonObject(string $json): array
    {
        if (!str_starts_with(ltrim($json), '{')) {
            throw new \InvalidArgumentException('Expected a JSON object.');
        }
        $decoded = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            throw new \InvalidArgumentException('Expected a JSON object.');
        }
        $object = [];
        foreach ($decoded as $name => $value) {
            if (!is_string($name)) {
                throw new \InvalidArgumentException('Expected named JSON object fields.');
            }
            $object[$name] = $value;
        }
        return $object;
    }

    public function bodyError(): ?int
    {
        return $this->bodyError;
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
