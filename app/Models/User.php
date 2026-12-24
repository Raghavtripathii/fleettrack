<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class User
{
/** @return array<string, mixed>|null */
    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::connect()->prepare(
            'SELECT id, name, email, password_hash, role
             FROM users WHERE email = ? LIMIT 1'
        );

        $stmt->execute([$email]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user ?: null;
    }

/** @return array<string, mixed>|null */
    public static function findById(int $id): ?array
    {
        $stmt = Database::connect()->prepare(
            'SELECT id, name, email, role, created_at
             FROM users WHERE id = ? LIMIT 1'
        );

        $stmt->execute([$id]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user ?: null;
    }

    public static function create(
        string $name,
        string $email,
        string $password,
        string $role
    ): int {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = Database::connect()->prepare(
            'INSERT INTO users (name, email, password_hash, role)
             VALUES (?, ?, ?, ?)'
        );

        $stmt->execute([$name, $email, $hash, $role]);

        return (int) Database::connect()->lastInsertId();
    }
}
