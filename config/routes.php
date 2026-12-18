<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\UserController;
use App\Core\Response;
use App\Core\Router;

return static function (Router $router): void {
    $auth = new AuthController();
    $dashboard = new DashboardController();
    $users = new UserController();

    $router->get('/', [$dashboard, 'index']);

    $router->get('/login', [$auth, 'showLogin']);
    $router->post('/login', [$auth, 'login']);
    $router->post('/logout', [$auth, 'logout']);

    $router->get('/users/create', [$users, 'createForm']);
    $router->post('/users/create', [$users, 'store']);

    $router->get('/health', static fn ($request, $params) =>
        Response::json([
            'status' => 'ok',
            'app' => 'FleetTrack'
        ])
    );
};
