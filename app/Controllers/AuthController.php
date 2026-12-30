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

        $email = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');
        $ip = $request->ip();

        $validator = new Validator();
        $validator->required('email', $email)->email('email', $email);
        $validator->required('password', $password);

        if ($validator->fails()) {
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

        if (!$user || !password_verify($password, $user['password_hash'])) {
            RateLimiter::recordFailure($email, $ip);

            return Response::html(View::render('auth/login', [
                'error' => 'Invalid email or password.',
                'email' => $email,
            ]), 401);
        }

        RateLimiter::clear($email, $ip);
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
