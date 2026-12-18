<?php
declare(strict_types=1);

use App\Core\ErrorHandler;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;

require dirname(__DIR__) . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'Asia/Kolkata');

ErrorHandler::register();

Session::start();

$router = new Router();

$routes = require dirname(__DIR__) . '/config/routes.php';
$routes($router);

$request = new Request();
$response = $router->dispatch($request);
$response->send();
