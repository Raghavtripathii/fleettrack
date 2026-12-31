<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    /**
 * @param array<string, mixed> $headers
 */
public function __construct(
        private string $body = '',
        private int $status = 200,
/** @var array<string, string> */
        private array $headers = []
    ) {
    }

    public static function html(string $body, int $status = 200): self
    {
        return new self(
            $body,
            $status,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
    }

    /**
 * @param array<string, mixed> $data
 */
/** @param array<string, mixed> $data */
public static function json(array $data, int $status = 200): self
    {
        return new self(
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            $status,
            ['Content-Type' => 'application/json; charset=UTF-8']
        );
    }

    public static function redirect(string $url, int $status = 302): self
    {
        return new self('', $status, ['Location' => $url]);
    }

    public function statusCode(): int
    {
        return $this->status;
    }

/** @return array<string, mixed> */
    public function bodyArray(): array
    {
        $decoded = json_decode($this->body, true);
        return is_array($decoded) ? $decoded : [];
    }

    /** @return array<string, string> */
    public static function securityHeaders(): array
    {
        $headers = [
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        ];
        if (Config::get('APP_ENV') === 'production') {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }
        return $headers;
    }

    public function send(): void
    {
        http_response_code($this->status);
        header_remove('X-Powered-By');

        foreach (array_merge($this->headers, self::securityHeaders()) as $name => $value) {
            header($name . ': ' . $value);
        }

        echo $this->body;
    }
}
