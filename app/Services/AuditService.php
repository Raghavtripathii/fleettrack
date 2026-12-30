<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class AuditService
{
    /**
     * Run a business mutation and its audit insert on the same connection.
     *
     * @template T
     * @param callable(): T $operation
     * @return T
     */
    public static function transaction(PDO $pdo, callable $operation): mixed
    {
        if (!$pdo->beginTransaction()) {
            throw new RuntimeException('Could not start audit transaction.');
        }
        try {
            $result = $operation();
            if (!$pdo->commit()) {
                throw new RuntimeException('Could not commit audit transaction.');
            }
            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Intentionally accepts only identifiers, fixed event labels and the
     * observed connection address. Never pass request bodies or credentials.
     */
    public static function record(
        PDO $pdo,
        int $actorId,
        string $action,
        string $entity,
        int $entityId,
        string $ip
    ): void {
        $allowed = [
            'user' => ['create', 'login', 'logout'],
            'vehicle' => ['create', 'update'],
            'driver' => ['create', 'update'],
            'device' => ['create', 'assign', 'rotate_key'],
            'geofence' => ['create', 'update', 'delete'],
            'alert' => ['acknowledge'],
        ];
        if ($actorId < 1 || $entityId < 1 || !in_array($action, $allowed[$entity] ?? [], true)) {
            throw new InvalidArgumentException('Invalid audit event.');
        }

        $observedIp = filter_var($ip, FILTER_VALIDATE_IP) === false ? null : $ip;
        $statement = $pdo->prepare(
            'INSERT INTO audit_logs (user_id, action, entity, entity_id, ip, created_at)
             VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP())'
        );
        if (!$statement->execute([$actorId, $action, $entity, $entityId, $observedIp])) {
            throw new RuntimeException('Could not record audit event.');
        }
    }

    /**
     * Session authentication cannot share the database transaction boundary.
     * Failure is logged without sensitive details; users may still sign out.
     */
    public static function recordSession(Request $request, string $action): void
    {
        try {
            $id = Auth::userId();
            if ($id !== null) {
                self::record(Database::connect(), $id, $action, 'user', $id, $request->ip());
            }
        } catch (Throwable $e) {
            error_log('FleetTrack session audit event could not be recorded.');
        }
    }
}
