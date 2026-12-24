<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    public function testDispatchMatchesRouteParameter(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/test/42';
        $router = new Router();
        $router->get('/test/{id}', static fn ($request, $params) => Response::html('id=' . (int)$params['id']));
        $response = $router->dispatch(new Request());
        self::assertSame(200, $response->statusCode());
        self::assertSame(200, $response->statusCode());
    }

    public function testUnknownRouteReturns404(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/not-found';
        $response = (new Router())->dispatch(new Request());
        self::assertSame(404, $response->statusCode());
    }
}
