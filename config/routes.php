<?php
declare(strict_types=1);

use App\Controllers\Api\PingController;
use App\Controllers\Api\OfflineJobController;
use App\Controllers\Api\LiveTrackingController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\LiveTrackingPageController;
use App\Controllers\UserController;
use App\Controllers\VehicleController;
use App\Controllers\DriverController;
use App\Controllers\DeviceController;
use App\Controllers\TripsController;
use App\Controllers\GeofenceController;
use App\Controllers\AlertController;
use App\Controllers\ReportController;
use App\Core\Response;
use App\Core\Database;
use App\Core\Router;

return static function (Router $router): void {
    $auth = new AuthController();
    $dashboard = new DashboardController();
    $users = new UserController();
    $vehicles = new VehicleController();
    $drivers = new DriverController();
    $devices = new DeviceController();
    $ping = new PingController();
    $liveTracking = new LiveTrackingController();
    $trackingPage = new LiveTrackingPageController();
    $tripsController = new TripsController();
    $geofences = new GeofenceController();
    $alerts = new AlertController();

    // Dashboard
    $router->get('/', [$dashboard, 'index']);

    // Live Tracking Page
    $router->get('/tracking', [$trackingPage, 'index']);

    // Authentication
    $router->get('/login', [$auth, 'showLogin']);
    $router->post('/login', [$auth, 'login']);
    $router->post('/logout', [$auth, 'logout']);

    // Users
    $router->get('/users/create', [$users, 'createForm']);
    $router->post('/users/create', [$users, 'store']);

    // Vehicles
    $router->get('/vehicles', [$vehicles, 'index']);
    $router->get('/vehicles/create', [$vehicles, 'createForm']);
    $router->post('/vehicles/create', [$vehicles, 'store']);
    $router->get('/vehicles/{id}/edit', [$vehicles, 'editForm']);
    $router->post('/vehicles/{id}/edit', [$vehicles, 'update']);
    $router->get('/vehicles/{id}', [$vehicles, 'show']);

    // Drivers
    $router->get('/drivers', [$drivers, 'index']);
    $router->get('/drivers/create', [$drivers, 'createForm']);
    $router->post('/drivers/create', [$drivers, 'store']);
    $router->get('/drivers/{id}/edit', [$drivers, 'editForm']);
    $router->post('/drivers/{id}/edit', [$drivers, 'update']);

    // GPS Devices
    $router->get('/devices', [$devices, 'index']);
    $router->get('/devices/create', [$devices, 'createForm']);
    $router->post('/devices/create', [$devices, 'store']);
    $router->get('/devices/{id}', [$devices, 'show']);
    $router->post('/devices/{id}/assign', [$devices, 'assign']);
    $router->post('/devices/{id}/rotate-key', [$devices, 'rotateKey']);

    // GPS Ingestion API - Phase 3
    $router->post('/api/v1/ping', [$ping, 'single']);
    $router->post('/api/v1/ping/batch', [$ping, 'batch']);
    $router->get('/api/v1/fleet/live', [$liveTracking, 'index']);

    // Authenticated cloud scheduler, independent of browser sessions.
    $router->post('/api/v1/jobs/check-offline', [new OfflineJobController(), 'run']);

    // Trips 
    $router->get('/trips', [$tripsController, 'index']);
    $router->get('/trips/{id}', [$tripsController, 'show']);

    // Phase 6: Geofences and alerts
    $router->get('/geofences', [$geofences, 'index']);
    $router->post('/geofences/create', [$geofences, 'store']);
    $router->post('/geofences/{id}/update', [$geofences, 'update']);
    $router->post('/geofences/{id}/delete', [$geofences, 'delete']);
    $router->get('/alerts', [$alerts, 'index']);
    $router->post('/api/v1/alerts/{id}/ack', [$alerts, 'acknowledge']);

    // Phase 7: reports, analytics and CSV exports
    $reports = new ReportController();
    $router->get('/reports', [$reports, 'index']);
    $router->get('/reports/export/trips', [$reports, 'exportTrips']);
    $router->get('/reports/export/alerts', [$reports, 'exportAlerts']);

    // Health Check
    $router->get('/health', static fn ($request, $params) =>
        Response::json([
            'status' => 'ok',
            'app' => 'FleetTrack'
        ])
    );
    // Readiness checks the required database, but not optional Redis.
    $router->get('/ready', static function ($request, $params): Response {
        try {
            Database::connect()->query('SELECT 1')->fetchColumn();
            return Response::json(['status' => 'ready']);
        } catch (\Throwable $e) {
            error_log('FleetTrack database readiness check failed.');
            return Response::json(['status' => 'not_ready'], 503);
        }
    });

};
