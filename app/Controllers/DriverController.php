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

use App\Services\AuditService;

final class DriverController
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
        return Response::html(View::render('drivers/index', ['drivers' => Driver::all()]));
    }

    /**
 * @param array<string, mixed> $params
 */
public function createForm(Request $request, array $params): Response
    {
        if ($r = $this->guard(true)) return $r;
        return Response::html(View::render('drivers/create', ['errors' => [], 'old' => []]));
    }

    /**
 * @param array<string, mixed> $params
 */
public function store(Request $request, array $params): Response
    {
        if ($r = $this->guard(true)) return $r;
        if (!Csrf::verify($request->input('_csrf'))) return Response::html('403 CSRF validation failed', 403);

        $data = [
            'name' => trim((string) $request->input('name')),
            'phone' => trim((string) $request->input('phone')),
            'license_no' => strtoupper(trim((string) $request->input('license_no'))),
            'is_active' => $request->input('is_active') ? 1 : 0,
        ];

        $v = (new Validator())->required('name', $data['name'])->max('name', $data['name'], 100)
            ->max('phone', $data['phone'], 30)->max('license_no', $data['license_no'], 100)
            ->unique('license_no', $data['license_no'], 'drivers', 'license_no');

        if ($v->fails()) {
            return Response::html(View::render('drivers/create', [
                'errors' => $v->errors(), 'old' => $data,
            ]), 422);
        }

        $pdo = Database::connect();
        AuditService::transaction($pdo, static function () use ($pdo, $request, $data): void {
            $id = Driver::create($data);
            AuditService::record($pdo, (int) Auth::userId(), 'create', 'driver', $id, $request->ip());
        });
        return Response::redirect('/drivers');
    }

    /**
 * @param array<string, mixed> $params
 */
public function editForm(Request $request, array $params): Response
    {
        if ($r = $this->guard(true)) return $r;
        $driver = Driver::find((int) $params['id']);
        if (!$driver) return Response::html('404 Not Found', 404);

        return Response::html(View::render('drivers/edit', ['driver' => $driver, 'errors' => []]));
    }

    /**
 * @param array<string, mixed> $params
 */
public function update(Request $request, array $params): Response
    {
        if ($r = $this->guard(true)) return $r;
        if (!Csrf::verify($request->input('_csrf'))) return Response::html('403 CSRF validation failed', 403);

        $id = (int) $params['id'];
        $driver = Driver::find($id);
        if (!$driver) return Response::html('404 Not Found', 404);

        $data = [
            'name' => trim((string) $request->input('name')),
            'phone' => trim((string) $request->input('phone')),
            'license_no' => strtoupper(trim((string) $request->input('license_no'))),
            'is_active' => $request->input('is_active') ? 1 : 0,
        ];

        $v = (new Validator())->required('name', $data['name'])->max('name', $data['name'], 100)
            ->max('phone', $data['phone'], 30)->max('license_no', $data['license_no'], 100);

        if ($data['license_no'] !== $driver['license_no']) {
            $v->unique('license_no', $data['license_no'], 'drivers', 'license_no');
        }

        if ($v->fails()) {
            return Response::html(View::render('drivers/edit', [
                'driver' => array_merge($driver, $data), 'errors' => $v->errors(),
            ]), 422);
        }

        $pdo = Database::connect();
        AuditService::transaction($pdo, static function () use ($pdo, $request, $id, $data): void {
            Driver::update($id, $data);
            AuditService::record($pdo, (int) Auth::userId(), 'update', 'driver', $id, $request->ip());
        });
        return Response::redirect('/drivers');
    }
}
