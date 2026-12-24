<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\GeoService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class GeoServiceTest extends TestCase
{
    public function testSamePointHasZeroDistance(): void
    {
        self::assertEqualsWithDelta(0.0, (new GeoService())->distanceKm(28.6, 77.4, 28.6, 77.4), 0.000001);
    }

    public function testNoidaToDelhiDistanceIsReasonable(): void
    {
        $distance = (new GeoService())->distanceKm(28.5921, 77.4012, 28.6139, 77.2090);
        self::assertGreaterThan(10.0, $distance);
        self::assertLessThan(30.0, $distance);
    }

    public function testBearingIsNormalized(): void
    {
        $bearing = (new GeoService())->bearing(28.0, 77.0, 29.0, 78.0);
        self::assertGreaterThanOrEqual(0.0, $bearing);
        self::assertLessThan(360.0, $bearing);
    }

    public function testInvalidLatitudeThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new GeoService())->distanceKm(91, 77, 28, 77);
    }
}
