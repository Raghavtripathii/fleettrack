<?php
declare(strict_types=1);

namespace App\Core;

final class SessionPolicy
{
    public const IDLE_SECONDS = 1800;
    public const ABSOLUTE_SECONDS = 28800;

    public static function valid(mixed $started, mixed $lastSeen, int $now): bool
    {
        return is_int($started) && is_int($lastSeen)
            && $started > 0 && $started <= $lastSeen && $lastSeen <= $now
            && $now - $lastSeen < self::IDLE_SECONDS
            && $now - $started < self::ABSOLUTE_SECONDS;
    }
}
