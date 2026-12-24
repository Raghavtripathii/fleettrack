<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testRequiredRejectsBlankValue(): void
    {
        self::assertTrue((new Validator())->required('name', ' ')->fails());
    }

    public function testEmailRejectsMalformedAddress(): void
    {
        self::assertTrue((new Validator())->email('email', 'not-an-email')->fails());
    }

    public function testNumericRangeRejectsOutOfRangeValue(): void
    {
        self::assertTrue((new Validator())->numericRange('speed', 301, 0, 300)->fails());
    }

    public function testValidInputPassesBasicRules(): void
    {
        $validator = (new Validator())
            ->required('name', 'FleetTrack')
            ->email('email', 'fleet@example.test')
            ->numericRange('speed', 60, 0, 300);
        self::assertFalse($validator->fails());
    }
}
