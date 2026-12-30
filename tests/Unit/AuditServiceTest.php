<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\AuditService;
use InvalidArgumentException;
use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class AuditServiceTest extends TestCase
{
    public function testRecordUsesOnlyApprovedFields(): void
    {
        $pdo = $this->createMock(PDO::class);
        $statement = $this->createMock(PDOStatement::class);
        $pdo->expects(self::once())->method('prepare')
            ->with(self::stringContains('INSERT INTO audit_logs'))
            ->willReturn($statement);
        $statement->expects(self::once())->method('execute')
            ->with([7, 'rotate_key', 'device', 12, '127.0.0.1'])
            ->willReturn(true);

        AuditService::record($pdo, 7, 'rotate_key', 'device', 12, '127.0.0.1');
    }

    public function testInvalidConnectionAddressIsNotStored(): void
    {
        $pdo = $this->createMock(PDO::class);
        $statement = $this->createMock(PDOStatement::class);
        $pdo->expects(self::once())->method('prepare')->willReturn($statement);
        $statement->expects(self::once())->method('execute')
            ->with([7, 'create', 'vehicle', 12, null])
            ->willReturn(true);

        AuditService::record($pdo, 7, 'create', 'vehicle', 12, 'invalid-ip');
    }

    public function testUnknownEventIsRejectedBeforeSql(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');
        $this->expectException(InvalidArgumentException::class);

        AuditService::record($pdo, 7, 'arbitrary', 'device', 12, '127.0.0.1');
    }

    public function testMissingActorIsRejectedBeforeSql(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');
        $this->expectException(InvalidArgumentException::class);

        AuditService::record($pdo, 0, 'create', 'vehicle', 12, '127.0.0.1');
    }

    public function testTransactionCommitsAndReturnsValue(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('beginTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('commit')->willReturn(true);
        $pdo->expects(self::never())->method('rollBack');

        self::assertSame(12, AuditService::transaction($pdo, static fn(): int => 12));
    }

    public function testAuditFailureRollsBackMutation(): void
    {
        $pdo = $this->createMock(PDO::class);
        $statement = $this->createMock(PDOStatement::class);
        $pdo->expects(self::once())->method('beginTransaction')->willReturn(true);
        $pdo->method('inTransaction')->willReturn(true);
        $pdo->expects(self::never())->method('commit');
        $pdo->expects(self::once())->method('rollBack')->willReturn(true);
        $pdo->expects(self::once())->method('prepare')->willReturn($statement);
        $statement->expects(self::once())->method('execute')->willReturn(false);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Could not record audit event.');
        AuditService::transaction($pdo, static function () use ($pdo): void {
            AuditService::record($pdo, 7, 'create', 'vehicle', 12, '127.0.0.1');
        });
    }
}
