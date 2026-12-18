<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Core\View;
use App\Middleware\AuthMiddleware;

final class DashboardController
{
    public function index($request, array $params): Response
    {
        $guard = AuthMiddleware::handle();

        if ($guard !== null) {
            return $guard;
        }

        return Response::html(View::render('dashboard/index'));
    }
}
