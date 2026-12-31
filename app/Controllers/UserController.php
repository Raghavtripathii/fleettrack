<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Models\User;
use App\Middleware\RoleMiddleware;

use App\Services\AuditService;

final class UserController
{
    /**
 * @param array<string, mixed> $params
 * @param \App\Core\Request $request
 */
public function createForm($request, array $params): Response
    {
        $guard = RoleMiddleware::allow(['admin']);

        if ($guard !== null) {
            return $guard;
        }

        return Response::html(View::render('users/create', [
            'errors' => [],
            'old' => [],
            'success' => null,
        ]));
    }

    /**
 * @param array<string, mixed> $params
 * @param \App\Core\Request $request
 */
public function store($request, array $params): Response
    {
        $guard = RoleMiddleware::allow(['admin']);

        if ($guard !== null) {
            return $guard;
        }

        if (!Csrf::verify($request->input('_csrf_token'))) {
            return Response::html('403 - Invalid CSRF token', 403);
        }

        $nameInput = $request->input('name');
        $emailInput = $request->input('email');
        $name = is_string($nameInput) ? trim($nameInput) : '';
        $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
        $passwordInput = $request->input('password');
        $password = is_string($passwordInput) ? $passwordInput : '';
        $roleInput = $request->input('role', 'viewer');
        $role = is_string($roleInput) ? $roleInput : '';

        $validator = new Validator();

        $validator->required('name', $name)->min('name', $name, 2)->max('name', $name, 100);
        $validator->required('email', $email)->email('email', $email)->max('email', $email, 190);
        $validator->required('password', $password)->min('password', $password, 12);
        $validator->unique('email', $email, 'users', 'email');

        if (!in_array($role, ['admin', 'manager', 'viewer'], true)) {
            $validator->required('role', '');
        }

        $errors = $validator->errors();
        if (strlen($password) > 72 || str_contains($password, "\0")) {
            $errors['password'][] = 'Password must not exceed 72 bytes or contain null bytes.';
        }

        if ($errors !== []) {
            return Response::html(View::render('users/create', [
                'errors' => $errors,
                'old' => compact('name', 'email', 'role'),
                'success' => null,
            ]), 422);
        }

        try {
            $pdo = Database::connect();
            AuditService::transaction($pdo, static function () use ($pdo, $request, $name, $email, $password, $role): void {
                $id = User::create($name, $email, $password, $role);
                AuditService::record($pdo, (int) Auth::userId(), 'create', 'user', $id, $request->ip());
            });
        } catch (\PDOException $e) {
            return Response::html(View::render('users/create', [
                'errors' => ['general' => ['Unable to create user. Email may already exist.']],
                'old' => compact('name', 'email', 'role'),
                'success' => null,
            ]), 422);
        }

        return Response::html(View::render('users/create', [
            'errors' => [],
            'old' => [],
            'success' => 'User created successfully.',
        ]));
    }
}
