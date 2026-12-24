<?php
declare(strict_types=1);

namespace App\Core;

final class RateLimiter
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW_MINUTES = 10;

    public static function isBlocked(string $email, string $ip): bool
    {
        $pdo = Database::connect();

        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE email = ? AND ip = ?
             AND attempted_at >= DATE_SUB(NOW(), INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE)'
        );

        $stmt->execute([$email, $ip]);

        return (int) $stmt->fetchColumn() >= self::MAX_ATTEMPTS;
    }

    public static function recordFailure(string $email, string $ip): void
    {
        $stmt = Database::connect()->prepare(
            'INSERT INTO login_attempts (email, ip)
             VALUES (?, ?)'
        );

        $stmt->execute([$email, $ip]);
    }

    public static function clear(string $email, string $ip): void
    {
        $stmt = Database::connect()->prepare(
            'DELETE FROM login_attempts WHERE email = ? AND ip = ?'
        );

        $stmt->execute([$email, $ip]);
    }

    public static function cleanup(): void
    {
        Database::connect()->exec(
            'DELETE FROM login_attempts
             WHERE attempted_at < DATE_SUB(NOW(), INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE)'
        );
    }
}
