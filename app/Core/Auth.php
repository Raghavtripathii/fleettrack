<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    public static function check(): bool
    {
        $id = Session::get('user_id');
        if (!is_int($id) || $id < 1) {
            return false;
        }

        $now = time();
        if (!in_array(Session::get('user_role'), ['admin', 'manager', 'viewer'], true)
            || !SessionPolicy::valid(Session::get('authenticated_at'), Session::get('last_seen_at'), $now)) {
            // Expired and pre-upgrade sessions must authenticate again.
            Session::reset();
            return false;
        }

        Session::put('last_seen_at', $now);
        return true;
    }

    public static function userId(): ?int
    {
        return self::check() ? (int) Session::get('user_id') : null;
    }

    /** @return array<string, mixed>|null */
    public static function user(): ?array
    {
        $id = self::userId();
        return $id === null ? null : \App\Models\User::findById($id);
    }

    public static function role(): ?string
    {
        return self::check() ? (string) Session::get('user_role') : null;
    }

    /** @param array<string, mixed> $user */
    public static function login(array $user): void
    {
        // Regenerate the session ID and discard the pre-login CSRF token.
        Session::reset();
        $now = time();
        Session::put('user_id', (int) $user['id']);
        Session::put('user_name', $user['name']);
        Session::put('user_email', $user['email']);
        Session::put('user_role', $user['role']);
        Session::put('authenticated_at', $now);
        Session::put('last_seen_at', $now);
    }

    public static function logout(): void
    {
        Session::destroy();
    }
}
