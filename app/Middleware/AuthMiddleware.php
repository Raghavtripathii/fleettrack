<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Response;

final class AuthMiddleware
{
    public static function handle(): ?Response
    {
        if (!Auth::check()) {
            return Response::redirect('/login');
        }

        return null;
    }
}
