<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Api\OfflineJobController;
use App\Core\Request;
use App\Services\OfflineAlertService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class OfflineJobControllerTest extends TestCase
{
    private array $previousEnv;
    private array $previousServer;

    protected function setUp(): void
    {
        $this->previousEnv = $_ENV;
        $this->previousServer = $_SERVER;
        $_ENV['OFFLINE_JOB_TOKEN'] = str_repeat('a', 64);
        unset($_SERVER['HTTP_X_FLEETTRACK_JOB_KEY']);
    }

    protected function tearDown(): void
    {
        $_ENV = $this->previousEnv;
        $_SERVER = $this->previousServer;
    }

    public function testMissingConfigurationFailsClosed(): void
    {
        $_ENV['OFFLINE_JOB_TOKEN'] = '';
        $controller = new OfflineJobController(static function (): int {
            self::fail('Disabled job must not execute.');
        });
        self::assertSame(503, $controller->run(new Request(), [])->statusCode());
    }

    public function testMissingTokenCannotExecute(): void
    {
        $controller = new OfflineJobController(static function (): int {
            self::fail('Unauthenticated job must not execute.');
        });
        self::assertSame(401, $controller->run(new Request(), [])->statusCode());
    }

    public function testWrongTokenCannotExecute(): void
    {
        $_SERVER['HTTP_X_FLEETTRACK_JOB_KEY'] = str_repeat('b', 64);
        $controller = new OfflineJobController(static function (): int {
            self::fail('Invalid token must not execute.');
        });
        self::assertSame(401, $controller->run(new Request(), [])->statusCode());
    }

    public function testValidTokenExecutesOnce(): void
    {
        $_SERVER['HTTP_X_FLEETTRACK_JOB_KEY'] = str_repeat('a', 64);
        $calls = 0;
        $controller = new OfflineJobController(static function () use (&$calls): int {
            $calls++;
            return 2;
        });
        $response = $controller->run(new Request(), []);
        self::assertSame(200, $response->statusCode());
        self::assertSame(['status' => 'ok', 'newly_offline' => 2], $response->bodyArray());
        self::assertSame(1, $calls);
    }

    public function testInvalidThresholdRejected(): void
    {
        $_ENV['OFFLINE_THRESHOLD_MINUTES'] = '0';
        $this->expectException(InvalidArgumentException::class);
        OfflineAlertService::threshold();
    }

    public function testValidThresholdAccepted(): void
    {
        $_ENV['OFFLINE_THRESHOLD_MINUTES'] = '5';
        self::assertSame(5, OfflineAlertService::threshold());
    }
}
