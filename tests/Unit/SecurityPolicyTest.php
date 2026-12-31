<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\CsvCell;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\SessionPolicy;
use App\Services\PingService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SecurityPolicyTest extends TestCase
{
    public function testSessionTimeoutBoundaries(): void
    {
        $now = 100000;
        self::assertTrue(SessionPolicy::valid($now - 100, $now - 99, $now));
        self::assertTrue(SessionPolicy::valid($now - 28799, $now - 1799, $now));
        self::assertFalse(SessionPolicy::valid($now - 1800, $now - 1800, $now));
        self::assertFalse(SessionPolicy::valid($now - 28800, $now - 1, $now));
        self::assertFalse(SessionPolicy::valid(null, $now, $now));
        self::assertFalse(SessionPolicy::valid($now + 1, $now + 1, $now));
        self::assertFalse(SessionPolicy::valid($now, $now - 1, $now));
    }

    #[DataProvider('csvCells')]
    public function testCsvFormulaLikeTextIsNeutralized(mixed $value, mixed $expected): void
    {
        self::assertSame($expected, CsvCell::safe($value));
    }

    public static function csvCells(): array
    {
        return [
            ['=1+1', "'=1+1"], ['+SUM(1,2)', "'+SUM(1,2)"],
            ['-SUM(1,2)', "'-SUM(1,2)"], ['@SUM(1,2)', "'@SUM(1,2)"],
            ['   =1+1', "'   =1+1"], ["\tplain", "'\tplain"],
            ["\rplain", "'\rplain"], ["\nplain", "'\nplain"],
            ['＝1+1', "'＝1+1"], ['＠value', "'＠value"],
            ["\u{FEFF}=1+1", "'\u{FEFF}=1+1"],
            ['FT-TEST-001', 'FT-TEST-001'], ['-28.5921', '-28.5921'],
            [42.5, 42.5], [null, null], ['0031', '0031'],
        ];
    }

    public function testJsonObjectAccepted(): void
    {
        self::assertSame(['pings' => [['imei' => 'a']]], Request::decodeJsonObject('{"pings":[{"imei":"a"}]}'));
        self::assertSame([], Request::decodeJsonObject('{}'));
    }

    public function testMalformedJsonRejected(): void
    {
        $this->expectException(\JsonException::class);
        Request::decodeJsonObject('{"broken":');
    }

    public function testJsonArrayIsNotAnObject(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Request::decodeJsonObject('[1,2]');
    }

    public function testOversizedRequestNeverDispatches(): void
    {
        $old = $_SERVER;
        try {
            $_SERVER['CONTENT_LENGTH'] = (string) (Request::MAX_BODY_BYTES + 1);
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $_SERVER['REQUEST_URI'] = '/test';
            $router = new Router();
            $router->post('/test', static function (): Response {
                self::fail('Oversized body must not reach the controller.');
            });
            self::assertSame(413, $router->dispatch(new Request())->statusCode());
        } finally {
            $_SERVER = $old;
        }
    }

    public function testSecurityHeadersAcrossEnvironments(): void
    {
        $old = $_ENV;
        try {
            $_ENV['APP_ENV'] = 'production';
            $headers = Response::securityHeaders();
            self::assertStringContainsString('no-store', $headers['Cache-Control']);
            self::assertSame('max-age=31536000', $headers['Strict-Transport-Security']);
            self::assertSame('DENY', $headers['X-Frame-Options']);
            $_ENV['APP_ENV'] = 'local';
            self::assertArrayNotHasKey('Strict-Transport-Security', Response::securityHeaders());
        } finally {
            $_ENV = $old;
        }
    }

    #[DataProvider('invalidGpsFields')]
    public function testInvalidPingTypesAreRejected(string $key, mixed $value): void
    {
        $ping = [
            'imei' => '999000000000001', 'ts' => gmdate('c'),
            'lat' => 28.5921, 'lng' => 77.4012, 'speed' => 42.5,
            'heading' => 180, 'ignition' => true,
        ];
        $ping[$key] = $value;
        $this->expectException(\RuntimeException::class);
        (new PingService())->validate($ping);
    }

    public static function invalidGpsFields(): array
    {
        return [
            ['ts', ['2026-01-01']], ['ts', 'now'], ['ts', '2026-02-30T10:00:00Z'], ['imei', 42], ['lat', true],
            ['lng', null], ['speed', []], ['heading', INF],
            ['ignition', null], ['ignition', 'not-a-boolean'],
        ];
    }
}
