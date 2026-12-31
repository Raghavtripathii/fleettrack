<?php
declare(strict_types=1);

namespace App\Core;

final class RateLimiter
{
    private const MAX_ATTEMPTS = 5;
    private const MAX_ACCOUNT_ATTEMPTS = 10;
    private const WINDOW_MINUTES = 10;

    public static function isBlocked(string $email, string $ip): bool
    {
        $pdo = Database::connect();

        // Existing composite index begins with email. The account-wide
        // total complements the narrower email/IP threshold.
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) AS account_attempts,
                    COALESCE(SUM(CASE WHEN ip = ? THEN 1 ELSE 0 END), 0) AS pair_attempts
             FROM login_attempts
             WHERE email = ?
             AND attempted_at >= DATE_SUB(NOW(), INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE)'
        );
        $stmt->execute([$ip, $email]);
        $counts = $stmt->fetch();
        if (!is_array($counts)) {
            throw new \RuntimeException('Login rate limit check failed.');
        }
        return (int) $counts['pair_attempts'] >= self::MAX_ATTEMPTS
            || (int) $counts['account_attempts'] >= self::MAX_ACCOUNT_ATTEMPTS;
    }

    public static function recordFailure(string $email, string $ip): void
    {
        $stmt = Database::connect()->prepare(
            'INSERT INTO login_attempts (email, ip)
             VALUES (?, ?)'
        );

        $stmt->execute([$email, $ip]);
    }

    public static function clear(string $email): void
    {
        $stmt = Database::connect()->prepare(
            'DELETE FROM login_attempts WHERE email = ?'
        );

        $stmt->execute([$email]);
    }

    public static function cleanup(): void
    {
        Database::connect()->exec(
            'DELETE FROM login_attempts
             WHERE attempted_at < DATE_SUB(NOW(), INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE)'
        );
    }
}
