<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\TripService;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class TripServiceTest extends TestCase
{
    public function testInvalidIdleTimeoutIsRejectedBeforeDatabaseAccess(): void
    {
        $_ENV['TRIP_IDLE_TIMEOUT_MINUTES'] = '0';
        $this->expectException(RuntimeException::class);
        (new TripService())->process(new PDO('sqlite::memory:'), 1, 1, 28.5, 77.3, 10, true, gmdate('Y-m-d H:i:s'));
    }

    public function testInvalidTimestampIsRejectedBeforeDatabaseAccess(): void
    {
        $_ENV['TRIP_IDLE_TIMEOUT_MINUTES'] = '5';
        $this->expectException(RuntimeException::class);
        (new TripService())->process(new PDO('sqlite::memory:'), 1, 1, 28.5, 77.3, 10, true, 'not-a-date');
    }
}
