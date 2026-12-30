<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Models\Device;
use App\Models\Vehicle;

use App\Services\AuditService;

final class DeviceController
{
    private function guard(bool $write = false): ?Response
    {
        if (!Auth::check()) return Response::redirect('/login');

        if ($write && !in_array(Auth::role(), ['admin', 'manager'], true)) {
            return Response::html('403 Forbidden', 403);
        }

        return null;
    }

    /**
 * @param array<string, mixed> $params
 */
public function index(Request $request, array $params): Response
    {
        if ($r = $this->guard()) return $r;

        return Response::html(View::render('devices/index', [
            'devices' => Device::all()
        ]));
    }

    /**
 * @param array<string, mixed> $params
 */
public function createForm(Request $request, array $params): Response
    {
        if ($r = $this->guard(true)) return $r;

        return Response::html(View::render('devices/create', [
            'vehicles' => Vehicle::all(),
            'errors' => [],
            'old' => [],
        ]));
    }

    /**
 * @param array<string, mixed> $params
 */
public function store(Request $request, array $params): Response
    {
        if ($r = $this->guard(true)) return $r;

        if (!Csrf::verify($request->input('_csrf'))) {
            return Response::html('403 CSRF validation failed', 403);
        }

        $imei = trim((string) $request->input('imei'));
        $vehicleId = $request->input('vehicle_id')
            ? (int) $request->input('vehicle_id')
            : null;

        $v = (new Validator())
            ->required('imei', $imei)
            ->max('imei', $imei, 30)
            ->unique('imei', $imei, 'devices', 'imei');

        if ($v->fails()) {
            return Response::html(View::render('devices/create', [
                'vehicles' => Vehicle::all(),
                'errors' => $v->errors(),
                'old' => ['imei' => $imei],
            ]), 422);
        }

        $pdo = Database::connect();
        $created = AuditService::transaction($pdo, static function () use ($pdo, $request, $imei, $vehicleId): array {
            $created = Device::create($imei, $vehicleId);
            AuditService::record($pdo, (int) Auth::userId(), 'create', 'device', (int) $created['id'], $request->ip());
            return $created;
        });

        return Response::html(View::render('devices/show-key', [
            'device' => Device::find($created['id']),
            'apiKey' => $created['api_key'],
        ]));
    }

    /**
 * @param array<string, mixed> $params
 */
public function show(Request $request, array $params): Response
    {
        if ($r = $this->guard()) return $r;

        $device = Device::find((int) $params['id']);

        if (!$device) {
            return Response::html('404 Not Found', 404);
        }

        return Response::html(View::render('devices/show-key', [
            'device' => $device,
            'apiKey' => null,
        ]));
    }

    /**
 * @param array<string, mixed> $params
 */
public function assign(Request $request, array $params): Response
    {
        if ($r = $this->guard(true)) return $r;

        if (!Csrf::verify($request->input('_csrf'))) {
            return Response::html('403 CSRF validation failed', 403);
        }

        $id = (int) $params['id'];

        if (!Device::find($id)) {
            return Response::html('404 Not Found', 404);
        }

        $vehicleId = $request->input('vehicle_id')
            ? (int) $request->input('vehicle_id')
            : null;

        $pdo = Database::connect();
        AuditService::transaction($pdo, static function () use ($pdo, $request, $id, $vehicleId): void {
            Device::setVehicle($id, $vehicleId);
            AuditService::record($pdo, (int) Auth::userId(), 'assign', 'device', $id, $request->ip());
        });

        return Response::redirect('/devices');
    }

    /**
 * @param array<string, mixed> $params
 */
public function rotateKey(Request $request, array $params): Response
    {
        if ($r = $this->guard(true)) return $r;

        if (!Csrf::verify($request->input('_csrf'))) {
            return Response::html('403 CSRF validation failed', 403);
        }

        $id = (int) $params['id'];

        $device = Device::find($id);

        if (!$device) {
            return Response::html('404 Not Found', 404);
        }

        if ((int) $device['is_active'] !== 1) {
            return Response::html('Cannot rotate key for inactive device', 409);
        }

        $pdo = Database::connect();
        $rotated = AuditService::transaction($pdo, static function () use ($pdo, $request, $id): ?array {
            $rotated = Device::rotateApiKey($id);
            if ($rotated !== null) {
                AuditService::record($pdo, (int) Auth::userId(), 'rotate_key', 'device', $id, $request->ip());
            }
            return $rotated;
        });

        if (!$rotated) {
            return Response::html('Device key rotation failed', 500);
        }

        return Response::html(View::render('devices/show-key', [
            'device' => Device::find($id),
            'apiKey' => $rotated['api_key'],
        ]));
    }
}
