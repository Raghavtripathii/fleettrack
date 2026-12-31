<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Middleware\AuthMiddleware;

use App\Services\AuditService;

final class AlertController
{
    /**
 * @param array<string, mixed> $params
 */
public function index(Request $request, array $params): Response
    {
        if ($guard = AuthMiddleware::handle()) return $guard;
        $type = trim((string)$request->query('type', ''));
        $status = (string)$request->query('status', 'unacknowledged');
        $allowedTypes = ['overspeed', 'geofence_enter', 'geofence_exit', 'idle', 'offline'];
        $where = [];
        $values = [];
        if (in_array($type, $allowedTypes, true)) { $where[] = 'a.type = ?'; $values[] = $type; }
        if ($status === 'unacknowledged') $where[] = 'a.acknowledged_at IS NULL';
        elseif ($status === 'acknowledged') $where[] = 'a.acknowledged_at IS NOT NULL';
        $sql = 'SELECT a.*, v.reg_no, v.name AS vehicle_name, u.name AS acknowledged_name FROM alerts a JOIN vehicles v ON v.id = a.vehicle_id LEFT JOIN users u ON u.id = a.acknowledged_by';
        if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= ' ORDER BY a.occurred_at DESC LIMIT 250';
        $q = Database::connect()->prepare($sql);
        $q->execute($values);
        $alerts = $q->fetchAll();
        $unread = (int)Database::connect()->query('SELECT COUNT(*) FROM alerts WHERE acknowledged_at IS NULL')->fetchColumn();
        return Response::html(View::render('alerts/index', ['alerts' => $alerts, 'type' => $type, 'status' => $status, 'csrf' => Csrf::token(), 'unread' => $unread]));
    }

    /**
 * @param array<string, mixed> $params
 */
public function acknowledge(Request $request, array $params): Response
    {
        if ($guard = AuthMiddleware::handle()) return Response::json(['error' => 'Unauthenticated'], 401);
        if (!in_array(Auth::role(), ['admin', 'manager'], true)) return Response::json(['error' => 'Forbidden'], 403);
        if (!Csrf::verify($request->input('_csrf_token'))) return Response::json(['error' => 'CSRF validation failed'], 403);
        $id = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) return Response::json(['error' => 'Invalid alert ID'], 422);
        $pdo = Database::connect();
        $acknowledged = AuditService::transaction($pdo, static function () use ($pdo, $request, $id): bool {
            $q = $pdo->prepare('UPDATE alerts SET acknowledged_by = ?, acknowledged_at = UTC_TIMESTAMP() WHERE id = ? AND acknowledged_at IS NULL');
            $q->execute([Auth::userId(), $id]);
            if ($q->rowCount() !== 1) {
                return false;
            }
            AuditService::record($pdo, (int) Auth::userId(), 'acknowledge', 'alert', $id, $request->ip());
            return true;
        });
        $count = (int)$pdo->query('SELECT COUNT(*) FROM alerts WHERE acknowledged_at IS NULL')->fetchColumn();
        return Response::json(['ok' => true, 'acknowledged' => $acknowledged, 'unread' => $count]);
    }
}
