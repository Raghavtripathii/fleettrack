<?php
declare(strict_types=1);

namespace App\Core;

final class Config
{
    public static function get(string $key, mixed $default = null): mixed
    {
        $envValue = getenv($key);

        return $_ENV[$key]
            ?? $_SERVER[$key]
            ?? ($envValue !== false ? $envValue : $default);
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key);

        if ($value === null) {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}