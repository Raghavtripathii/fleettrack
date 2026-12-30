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
use App\Models\Driver;
use App\Models\Vehicle;

use App\Services\AuditService;

final class VehicleController
{
    private function guard(bool $write = false): ?Response
    {
        if (!Auth::check()) {
            return Response::redirect('/login');
        }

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

        $search = trim((string) $request->query('search', ''));
        $page = max(1, (int) $request->query('page', 1));

        return Response::html(View::render('vehicles/index', [
            'result' => Vehicle::paginate($search, $page),
            'search' => $search,
        ]));
    }

    /**
 * @param array<string, mixed> $params
 */
public function createForm(Request $request, array $params): Response
    {
        if ($r = $this->guard(true)) return $r;

        return Response::html(View::render('vehicles/create', [
            'drivers' => Driver::all(),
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
        if (!Csrf::verify($request->input('_csrf'))) return Response::html('403 CSRF validation failed', 403);

        $data = [
            'reg_no' => strtoupper(trim((string) $request->input('reg_no'))),
            'name' => trim((string) $request->input('name')),
            'type' => trim((string) $request->input('type')),
            'driver_id' => $request->input('driver_id') ?: null,
            'speed_limit_kmh' => $request->input('speed_limit_kmh', 80),
            'is_active' => $request->input('is_active') ? 1 : 0,
        ];

        $v = (new Validator())
            ->required('reg_no', $data['reg_no'])->max('reg_no', $data['reg_no'], 30)
            ->required('name', $data['name'])->max('name', $data['name'], 100)
            ->required('type', $data['type'])->max('type', $data['type'], 50)
            ->numericRange('speed_limit_kmh', $data['speed_limit_kmh'], 1, 300)
            ->unique('reg_no', $data['reg_no'], 'vehicles', 'reg_no');

        if ($v->fails()) {
            return Response::html(View::render('vehicles/create', [
                'drivers' => Driver::all(), 'errors' => $v->errors(), 'old' => $data,
            ]), 422);
        }

        $pdo = Database::connect();
        AuditService::transaction($pdo, static function () use ($pdo, $request, $data): void {
            $id = Vehicle::create($data);
            AuditService::record($pdo, (int) Auth::userId(), 'create', 'vehicle', $id, $request->ip());
        });
        return Response::redirect('/vehicles');
    }

    /**
 * @param array<string, mixed> $params
 */
public function editForm(Request $request, array $params): Response
    {
        if ($r = $this->guard(true)) return $r;
        $vehicle = Vehicle::find((int) $params['id']);
        if (!$vehicle) return Response::html('404 Not Found', 404);

        return Response::html(View::render('vehicles/edit', [
            'vehicle' => $vehicle, 'drivers' => Driver::all(), 'errors' => [],
        ]));
    }

    /**
 * @param array<string, mixed> $params
 */
public function update(Request $request, array $params): Response
    {
        if ($r = $this->guard(true)) return $r;
        if (!Csrf::verify($request->input('_csrf'))) return Response::html('403 CSRF validation failed', 403);

        $id = (int) $params['id'];
        $current = Vehicle::find($id);
        if (!$current) return Response::html('404 Not Found', 404);

        $data = [
            'reg_no' => strtoupper(trim((string) $request->input('reg_no'))),
            'name' => trim((string) $request->input('name')),
            'type' => trim((string) $request->input('type')),
            'driver_id' => $request->input('driver_id') ?: null,
            'speed_limit_kmh' => $request->input('speed_limit_kmh', 80),
            'is_active' => $request->input('is_active') ? 1 : 0,
        ];

        $v = (new Validator())
            ->required('reg_no', $data['reg_no'])->max('reg_no', $data['reg_no'], 30)
            ->required('name', $data['name'])->max('name', $data['name'], 100)
            ->required('type', $data['type'])->max('type', $data['type'], 50)
            ->numericRange('speed_limit_kmh', $data['speed_limit_kmh'], 1, 300);

        if ($data['reg_no'] !== $current['reg_no']) {
            $v->unique('reg_no', $data['reg_no'], 'vehicles', 'reg_no');
        }

        if ($v->fails()) {
            return Response::html(View::render('vehicles/edit', [
                'vehicle' => array_merge($current, $data),
                'drivers' => Driver::all(), 'errors' => $v->errors(),
            ]), 422);
        }

        $pdo = Database::connect();
        AuditService::transaction($pdo, static function () use ($pdo, $request, $id, $data): void {
            Vehicle::update($id, $data);
            AuditService::record($pdo, (int) Auth::userId(), 'update', 'vehicle', $id, $request->ip());
        });
        return Response::redirect('/vehicles/' . $id);
    }

    /**
 * @param array<string, mixed> $params
 */
public function show(Request $request, array $params): Response
    {
        if ($r = $this->guard()) return $r;
        $vehicle = Vehicle::find((int) $params['id']);
        if (!$vehicle) return Response::html('404 Not Found', 404);

        return Response::html(View::render('vehicles/show', ['vehicle' => $vehicle]));
    }
}
