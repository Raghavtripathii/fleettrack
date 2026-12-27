<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Small Redis RESP2 client for GET, SETEX and DEL.
 * Redis is an optional acceleration layer: any connection/command failure
 * returns a cache miss so the database remains the source of truth.
 */
final class RedisCache
{
    public function __construct(
        private string $host = '',
        private int $port = 6379,
        private float $timeout = 0.35
    ) {
        $this->host = $this->host !== '' ? $this->host : (string) Config::get('REDIS_HOST', 'redis');
        $this->port = $this->port > 0 ? $this->port : (int) Config::get('REDIS_PORT', '6379');
    }

    public static function liveFleetKey(): string
    {
        return 'fleettrack:api:fleet:live:v1';
    }

    /** @return array<string, mixed>|null */
    public function getJson(string $key): ?array
    {
        try {
            $value = $this->command(['GET', $key]);
            if (!is_string($value) || $value === '') {
                return null;
            }
            $decoded = json_decode($value, true);
            return is_array($decoded) ? $decoded : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param array<string, mixed> $value
     */
    public function setJson(string $key, array $value, int $ttlSeconds): bool
    {
        if ($ttlSeconds < 1) {
            return false;
        }
        try {
            $encoded = json_encode($value, JSON_THROW_ON_ERROR);
            return $this->command(['SETEX', $key, (string) $ttlSeconds, $encoded]) === 'OK';
        } catch (\Throwable) {
            return false;
        }
    }

    public function delete(string $key): bool
    {
        try {
            $this->command(['DEL', $key]);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /** @param list<string> $parts */
    private function command(array $parts): mixed
    {
        $socket = @stream_socket_client(
            'tcp://' . $this->host . ':' . $this->port,
            $errno,
            $error,
            $this->timeout,
            STREAM_CLIENT_CONNECT
        );
        if (!is_resource($socket)) {
            throw new \RuntimeException('Redis connection failed: ' . $error, $errno);
        }

        try {
            stream_set_timeout($socket, (int) $this->timeout, (int) (($this->timeout - (int) $this->timeout) * 1_000_000));
            $request = '*' . count($parts) . "\r\n";
            foreach ($parts as $part) {
                $request .= '$' . strlen($part) . "\r\n" . $part . "\r\n";
            }
            if (fwrite($socket, $request) !== strlen($request)) {
                throw new \RuntimeException('Redis command write failed.');
            }
            return $this->readReply($socket);
        } finally {
            fclose($socket);
        }
    }

    /** @param resource $socket */
    private function readReply($socket): mixed
    {
        $line = fgets($socket);
        if ($line === false || strlen($line) < 3) {
            throw new \RuntimeException('Redis returned an empty response.');
        }
        $type = $line[0];
        $payload = substr($line, 1, -2);

        if ($type === '+') {
            return $payload;
        }
        if ($type === '-') {
            throw new \RuntimeException('Redis error: ' . $payload);
        }
        if ($type === ':') {
            return (int) $payload;
        }
        if ($type === '$') {
            $length = (int) $payload;
            if ($length === -1) {
                return null;
            }
            $data = '';
            while (strlen($data) < $length + 2) {
                $chunk = fread($socket, $length + 2 - strlen($data));
                if ($chunk === false || $chunk === '') {
                    throw new \RuntimeException('Redis bulk response was truncated.');
                }
                $data .= $chunk;
            }
            return substr($data, 0, $length);
        }
        throw new \RuntimeException('Unsupported Redis response type.');
    }
}
