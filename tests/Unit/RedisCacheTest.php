<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\RedisCache;
use PHPUnit\Framework\TestCase;

final class RedisCacheTest extends TestCase
{
    public function testLiveFleetCacheKeyIsVersionedAndStable(): void
    {
        self::assertSame('fleettrack:api:fleet:live:v1', RedisCache::liveFleetKey());
        self::assertSame(RedisCache::liveFleetKey(), RedisCache::liveFleetKey());
    }
}
