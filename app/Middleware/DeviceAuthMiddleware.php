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

        if ($apiKey === '' || strlen($apiKey) !== 64) {
            return Response::json(['error' => 'Invalid device API key.'], 401);
        }

        $prefix = substr($apiKey, 0, 10);

        $stmt = Database::connect()->prepare(
            'SELECT id, imei, vehicle_id, key_hash, is_active
             FROM devices
             WHERE key_prefix = ?
             LIMIT 1'
        );

        $stmt->execute([$prefix]);
        $device = $stmt->fetch();

        if (!$device || !hash_equals($device['key_hash'], hash('sha256', $apiKey))) {
            return Response::json(['error' => 'Invalid device API key.'], 401);
        }

        if (!(bool) $device['is_active']) {
            return Response::json(['error' => 'Device is disabled.'], 403);
        }

        if (empty($device['vehicle_id'])) {
            return Response::json(['error' => 'Device is not assigned to a vehicle.'], 403);
        }

        return $device;
    }
}
