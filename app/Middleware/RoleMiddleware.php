<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Response;

final class RoleMiddleware
{
    /**
 * @param array<string, mixed> $roles
 */
/** @param list<string> $roles */
public static function allow(array $roles): ?Response
    {
        if (!Auth::check()) {
            return Response::redirect('/login');
        }

        if (!in_array(Auth::role(), $roles, true)) {
            return Response::html(
                '<h1>403 - Forbidden</h1><p>You do not have permission to access this page.</p>',
                403
            );
        }

        return null;
    }
}
