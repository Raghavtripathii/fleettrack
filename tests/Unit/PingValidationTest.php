<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\PingService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class PingValidationTest extends TestCase
{
    private function validPayload(): array
    {
        return [
            'imei' => '860123456789012',
            'ts' => gmdate('c'),
            'lat' => 28.5921,
            'lng' => 77.4012,
            'speed' => 42.5,
            'heading' => 180,
            'ignition' => true,
        ];
    }

    public function testValidPingIsNormalized(): void
    {
        $result = (new PingService())->validate($this->validPayload());
        self::assertSame('860123456789012', $result['imei']);
        self::assertIsFloat($result['lat']);
        self::assertIsBool($result['ignition']);
    }

    public function testLatitudeOutsideRangeIsRejected(): void
    {
        $payload = $this->validPayload();
        $payload['lat'] = 91;
        $this->expectException(RuntimeException::class);
        (new PingService())->validate($payload);
    }

    public function testFutureTimestampBeyondFiveMinutesIsRejected(): void
    {
        $payload = $this->validPayload();
        $payload['ts'] = gmdate('c', time() + 600);
        $this->expectException(RuntimeException::class);
        (new PingService())->validate($payload);
    }

    public function testMissingFieldIsRejected(): void
    {
        $payload = $this->validPayload();
        unset($payload['heading']);
        $this->expectException(RuntimeException::class);
        (new PingService())->validate($payload);
    }

    public function testExplicitUtcTimestampIsNormalizedInIndiaTimezone(): void
    {
        $old = date_default_timezone_get();
        try {
            date_default_timezone_set('Asia/Kolkata');
            $payload = $this->validPayload();
            $payload['ts'] = '2025-01-01T10:00:00Z';
            self::assertSame('2025-01-01 10:00:00', (new PingService())->validate($payload)['ts']);
        } finally {
            date_default_timezone_set($old);
        }
    }
}
