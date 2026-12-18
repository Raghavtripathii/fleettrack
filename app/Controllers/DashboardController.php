<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;

final class DashboardController
{
    public function index(Request $request, array $params = []): Response
    {
        return Response::html(
            View::render(
                'dashboard/index',
                [
                    'appName' => Config::get('APP_NAME', 'FleetTrack')
                ]
            )
        );
    }
}
