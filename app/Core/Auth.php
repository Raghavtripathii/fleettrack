<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    public static function check(): bool
    {
        return Session::get('user_id') !== null;
    }

    public static function userId(): ?int
    {
        $id = Session::get('user_id');

        return $id === null ? null : (int) $id;
    }

/** @return array<string, mixed>|null */
    public static function user(): ?array
    {
        $id = self::userId();

        if ($id === null) {
            return null;
        }

        return \App\Models\User::findById($id);
    }

    public static function role(): ?string
    {
        return Session::get('user_role');
    }

    /**
 * @param array<string, mixed> $user
 */
/** @param array<string, mixed> $user */
public static function login(array $user): void
    {
        Session::regenerate();

        Session::put('user_id', (int) $user['id']);
        Session::put('user_name', $user['name']);
        Session::put('user_email', $user['email']);
        Session::put('user_role', $user['role']);
    }

    public static function logout(): void
    {
        Session::destroy();
    }
}
