<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Models\User;

use App\Services\AuditService;

final class AuthController
{
    // Public, fixed bcrypt hash used only to make an unknown account perform
    // the same password verification operation. It is not an account secret.
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    /**
 * @param array<string, mixed> $params
 */
public function showLogin(Request $request, array $params): Response
    {
        if (Auth::check()) {
            return Response::redirect('/');
        }

        return Response::html(View::render('auth/login', [
            'error' => null,
            'email' => '',
        ]));
    }

    /**
 * @param array<string, mixed> $params
 */
public function login(Request $request, array $params): Response
    {
        if (!Csrf::verify($request->input('_csrf_token'))) {
            return Response::html('403 - Invalid CSRF token', 403);
        }

        $emailInput = $request->input('email');
        $passwordInput = $request->input('password');
        $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
        $password = is_string($passwordInput) ? $passwordInput : '';
        $ip = $request->ip();

        $validator = new Validator();
        $validator->required('email', $email)->email('email', $email)->max('email', $email, 190);
        $validator->required('password', $password);

        if ($validator->fails() || strlen($email) > 190 || strlen($password) > 1024 || str_contains($password, "\0")) {
            return Response::html(View::render('auth/login', [
                'error' => 'Invalid email or password.',
                'email' => $email,
            ]), 422);
        }

        if (RateLimiter::isBlocked($email, $ip)) {
            return Response::html(View::render('auth/login', [
                'error' => 'Too many login attempts. Try again in 10 minutes.',
                'email' => $email,
            ]), 429);
        }

        $user = User::findByEmail($email);

        $verified = password_verify($password, (string) ($user['password_hash'] ?? self::DUMMY_HASH));
        if (!$user || !$verified) {
            RateLimiter::recordFailure($email, $ip);

            return Response::html(View::render('auth/login', [
                'error' => 'Invalid email or password.',
                'email' => $email,
            ]), 401);
        }

        RateLimiter::clear($email);
        Auth::login($user);
        AuditService::recordSession($request, 'login');

        return Response::redirect('/');
    }

    /**
 * @param array<string, mixed> $params
 */
public function logout(Request $request, array $params): Response
    {
        if (!Csrf::verify($request->input('_csrf_token'))) {
            return Response::html('403 - Invalid CSRF token', 403);
        }

        AuditService::recordSession($request, 'logout');
        Auth::logout();

        return Response::redirect('/login');
    }
}
