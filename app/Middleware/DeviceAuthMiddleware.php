<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

final class DeviceAuthMiddleware
{
    /** @return array<string, mixed>|Response */
    public function authenticate(Request $request): array|Response
    {
        $apiKey = trim((string) $request->header('X-Device-Key'));

        if (preg_match('/^[a-f0-9]{64}$/D', $apiKey) !== 1) {
            return Response::json(['error' => 'Invalid device API key.'], 401);
        }

        $prefix = substr($apiKey, 0, 10);
        $hash = hash('sha256', $apiKey);

        $stmt = Database::connect()->prepare(
            'SELECT d.id, d.imei, d.vehicle_id, d.key_hash, d.is_active, v.is_active AS vehicle_active
             FROM devices d LEFT JOIN vehicles v ON v.id = d.vehicle_id
             WHERE d.key_prefix = ? AND d.key_hash = ?
             LIMIT 1'
        );

        $stmt->execute([$prefix, $hash]);
        $device = $stmt->fetch();

        if (!$device || !hash_equals($device['key_hash'], $hash)) {
            return Response::json(['error' => 'Invalid device API key.'], 401);
        }

        if (!(bool) $device['is_active']) {
            return Response::json(['error' => 'Device is disabled.'], 403);
        }

        if (empty($device['vehicle_id'])) {
            return Response::json(['error' => 'Device is not assigned to a vehicle.'], 403);
        }

        if (!(bool) $device['vehicle_active']) {
            return Response::json(['error' => 'Assigned vehicle is inactive.'], 403);
        }

        unset($device['key_hash'], $device['vehicle_active']);
        return $device;
    }
}
