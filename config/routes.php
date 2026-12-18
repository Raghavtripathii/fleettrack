<?php

declare(strict_types=1);

use App\Controllers\DashboardController;
use App\Core\Router;

return static function (Router $router): void {
    $dashboard = new DashboardController();

    $router->get(
        '/',
        [$dashboard, 'index']
    );

    $router->get(
        '/health',
        static fn ($request, $params) => \App\Core\Response::json([
            'status' => 'ok',
            'app' => 'FleetTrack'
        ])
    );
};
