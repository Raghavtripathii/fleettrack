<?php
declare(strict_types=1);

namespace App\Controllers\Api;


use App\Core\RedisCache;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Middleware\DeviceAuthMiddleware;
use App\Services\PingService;
use RuntimeException;

final class PingController
{
    private DeviceAuthMiddleware $auth;
    private PingService $service;

    public function __construct()
    {
        $this->auth = new DeviceAuthMiddleware();
        $this->service = new PingService();
    }

    private function rateLimit(int $deviceId): ?Response
    {
        $pdo = Database::connect();

        $pdo->prepare(
            'DELETE FROM device_api_requests
             WHERE requested_at < DATE_SUB(NOW(), INTERVAL 1 MINUTE)'
        )->execute();

        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM device_api_requests
             WHERE device_id = ?
             AND requested_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)'
        );

        $stmt->execute([$deviceId]);

        if ((int) $stmt->fetchColumn() >= 60) {
            return Response::json(
                ['error' => 'Device rate limit exceeded.'],
                429
            );
        }

        $pdo->prepare(
            'INSERT INTO device_api_requests (device_id) VALUES (?)'
        )->execute([$deviceId]);

        return null;
    }

    /**
 * @param array<string, mixed> $device
 * @param array<string, mixed> $data
 */
private function process(array $device, array $data): Response
    {
        if (($data['imei'] ?? null) !== $device['imei']) {
            return Response::json(
                ['error' => 'IMEI does not belong to this device.'],
                403
            );
        }

        try {
            // validate() returns normalized data on success
            // and throws RuntimeException on invalid input.
            $data = $this->service->validate($data);
        } catch (RuntimeException $e) {
            return Response::json([
                'error' => 'Validation failed.',
                'details' => $e->getMessage(),
            ], 422);
        }

        $result = $this->service->ingest($device, $data, true);

        if (!$result['duplicate']) {
            // Best-effort invalidation; Redis outage must not fail GPS ingestion.
            (new RedisCache())->delete(RedisCache::liveFleetKey());
        }

        if ($result['duplicate']) {
            return Response::json([
                'status' => 'duplicate',
                'message' => 'Ping already received.',
            ], 200);
        }

        return Response::json([
            'status' => 'stored',
            'message' => 'Ping accepted.',
            'trip_id' => $result['trip_id'] ?? null,
        ], 201);
    }

    /**
 * @param array<string, mixed> $params
 */
public function single(Request $request, array $params): Response
    {
        $device = $this->auth->authenticate($request);

        if ($device instanceof Response) {
            return $device;
        }

        if ($limited = $this->rateLimit((int) $device['id'])) {
            return $limited;
        }

        return $this->process($device, $request->all());
    }

    /**
 * @param array<string, mixed> $params
 */
public function batch(Request $request, array $params): Response
    {
        $device = $this->auth->authenticate($request);

        if ($device instanceof Response) {
            return $device;
        }

        if ($limited = $this->rateLimit((int) $device['id'])) {
            return $limited;
        }

        $pings = $request->input('pings');

        if (!is_array($pings) || !array_is_list($pings) || count($pings) < 1 || count($pings) > 100) {
            return Response::json([
                'error' => 'Batch must contain between 1 and 100 pings.',
            ], 422);
        }

        $results = [];

        foreach ($pings as $index => $ping) {
            if (!is_array($ping)) {
                $results[] = [
                    'index' => $index,
                    'status' => 422,
                    'error' => 'Ping must be a JSON object.',
                ];
                continue;
            }

            $response = $this->process($device, $ping);

            $results[] = [
                'index' => $index,
                'status' => $response->statusCode(),
                'body' => $response->bodyArray(),
            ];
        }

        return Response::json(['results' => $results], 200);
    }
}
