<?php
declare(strict_types=1);

use App\Core\ErrorHandler;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;

// STATIC_ASSET_ROUTING_PATCH
$publicRoot = realpath(__DIR__);
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$requestedFile = realpath($publicRoot . DIRECTORY_SEPARATOR . ltrim((string) $requestPath, '/\\'));

if (
    $requestedFile !== false &&
    str_starts_with($requestedFile, $publicRoot . DIRECTORY_SEPARATOR) &&
    is_file($requestedFile)
) {
    return false;
}

require dirname(__DIR__) . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
try {
    $dotenv->safeLoad();
} catch (\Throwable $e) {
    error_log('FleetTrack configuration could not be loaded.');
    http_response_code(500);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'status' => 'error',
        'message' => 'Application configuration invalid.'
    ]);
    exit;
}

// Store and compare all backend timestamps in UTC.
date_default_timezone_set('UTC');

ErrorHandler::register();

// Start browser sessions lazily; GPS ingestion and health checks are stateless.

$router = new Router();

$routes = require dirname(__DIR__) . '/config/routes.php';
$routes($router);

$request = new Request();
$response = $router->dispatch($request);
$response->send();
