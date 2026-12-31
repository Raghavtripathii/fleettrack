<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\CsvCell;
use App\Core\Database;
use App\Core\Response;
use App\Core\View;
use App\Middleware\AuthMiddleware;
use PDO;

final class ReportController
{
    private function guard(): ?Response
    {
        return AuthMiddleware::handle();
    }

    /**
 * @param \App\Core\Request $request
 */
/** @return array{0: string, 1: string} */
    private function dates(\App\Core\Request $request): array
    {
        $from = (string)$request->query('from', gmdate('Y-m-d', strtotime('-6 days')));
        $to = (string)$request->query('to', gmdate('Y-m-d'));

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ||
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) ||
            !strtotime($from) || !strtotime($to) || $from > $to) {
            $from = gmdate('Y-m-d', strtotime('-6 days'));
            $to = gmdate('Y-m-d');
        }

        return [$from, $to];
    }

    /**
 * @param array<string, mixed> $params
 * @param \App\Core\Request $request
 */
public function index($request, array $params = []): Response
    {
        if ($guard = $this->guard()) return $guard;

        [$from, $to] = $this->dates($request);
        $pdo = Database::connect();

        // Daily distance and trip counts from trip records.
        $q = $pdo->prepare(
            'SELECT t.vehicle_id, v.reg_no, DATE(t.started_at) AS report_day,
                    COUNT(*) AS trips_count,
                    COALESCE(SUM(t.distance_km),0) AS distance_km
             FROM trips t
             JOIN vehicles v ON v.id = t.vehicle_id
             WHERE t.started_at >= ? AND t.started_at < DATE_ADD(?, INTERVAL 1 DAY)
             GROUP BY t.vehicle_id, v.reg_no, DATE(t.started_at)
             ORDER BY report_day DESC, v.reg_no'
        );
        $q->execute([$from, $to]);
        $daily = $q->fetchAll();

        // Trip utilization: elapsed time less tracked idle seconds.
        $q = $pdo->prepare(
            'SELECT v.id AS vehicle_id, v.reg_no,
                    COUNT(t.id) AS trips_count,
                    COALESCE(SUM(GREATEST(0,
                      TIMESTAMPDIFF(SECOND,t.started_at,COALESCE(t.ended_at,UTC_TIMESTAMP()))
                      - COALESCE(t.idle_seconds,0))),0) AS moving_seconds,
                    COALESCE(SUM(COALESCE(t.idle_seconds,0)),0) AS idle_seconds,
                    COALESCE(SUM(t.distance_km),0) AS distance_km
             FROM vehicles v
             LEFT JOIN trips t ON t.vehicle_id = v.id
               AND t.started_at >= ? AND t.started_at < DATE_ADD(?, INTERVAL 1 DAY)
             GROUP BY v.id,v.reg_no
             ORDER BY v.reg_no'
        );
        $q->execute([$from, $to]);
        $utilization = $q->fetchAll();

        // Overspeed alerts aggregated by vehicle.
        $q = $pdo->prepare(
            'SELECT v.id AS vehicle_id,v.reg_no,v.name,
                    COUNT(a.id) AS overspeed_count,
                    MAX(a.occurred_at) AS last_overspeed
             FROM vehicles v
             JOIN alerts a ON a.vehicle_id=v.id AND a.type="overspeed"
             WHERE a.occurred_at >= ? AND a.occurred_at < DATE_ADD(?, INTERVAL 1 DAY)
             GROUP BY v.id,v.reg_no,v.name
             ORDER BY overspeed_count DESC,last_overspeed DESC
             LIMIT 10'
        );
        $q->execute([$from, $to]);
        $overspeeders = $q->fetchAll();

        // Chart series aggregated by day.
        $q = $pdo->prepare(
            'SELECT DATE(started_at) AS report_day,
                    COUNT(*) AS trips_count,
                    COALESCE(SUM(distance_km),0) AS distance_km
             FROM trips
             WHERE started_at >= ? AND started_at < DATE_ADD(?, INTERVAL 1 DAY)
             GROUP BY DATE(started_at)
             ORDER BY report_day'
        );
        $q->execute([$from, $to]);
        $chartRows = $q->fetchAll();

        $showAudit = Auth::role() === 'admin';
        $auditLogs = [];
        $auditPage = 1;
        $auditPages = 1;
        if ($showAudit) {
            // Recent audit activity, paginated by newest first.
            $auditPage = max(1, min(10000, (int)$request->query('audit_page', 1)));
            $auditOffset = ($auditPage - 1) * 50;
            $q = $pdo->prepare(
                'SELECT l.id,l.action,l.entity,l.entity_id,l.ip,l.meta,l.created_at,u.name AS user_name
                 FROM audit_logs l
                 LEFT JOIN users u ON u.id=l.user_id
                 WHERE l.created_at >= ? AND l.created_at < DATE_ADD(?, INTERVAL 1 DAY)
                 ORDER BY l.created_at DESC,l.id DESC
                 LIMIT 50 OFFSET ' . $auditOffset
            );
            $q->execute([$from, $to]);
            $auditLogs = $q->fetchAll();

            $auditCount = $pdo->prepare(
                'SELECT COUNT(*) FROM audit_logs
                 WHERE created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)'
            );
            $auditCount->execute([$from, $to]);
            $auditPages = max(1, (int)ceil((int)$auditCount->fetchColumn() / 50));
        }

        return Response::html(View::render('reports/index', [
            'from'=>$from, 'to'=>$to, 'daily'=>$daily,
            'utilization'=>$utilization, 'overspeeders'=>$overspeeders,
            'chartRows'=>$chartRows, 'auditLogs'=>$auditLogs,
            'showAudit'=>$showAudit,
            'auditPage'=>$auditPage, 'auditPages'=>$auditPages
        ]));
    }

    /**
 * @param list<array<string, mixed>> $rows
 */
private function csvResponse(array $rows, string $filename): Response
    {
        $fp = fopen('php://temp', 'r+');
        if (!$fp) return Response::html('CSV export failed.', 500);

        if ($rows !== []) {
            fputcsv($fp, array_keys($rows[0]), ',', '"', '');
            foreach ($rows as $row) {
                fputcsv($fp, array_map([CsvCell::class, 'safe'], $row), ',', '"', '');
            }
        } else {
            fputcsv($fp, ['No records'], ',', '"', '');
        }

        rewind($fp);
        $csv = stream_get_contents($fp);
        fclose($fp);

        return new Response((string)$csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'X-Content-Type-Options' => 'nosniff'
        ]);
    }

    /**
 * @param array<string, mixed> $params
 * @param \App\Core\Request $request
 */
public function exportTrips($request, array $params = []): Response
    {
        if ($guard = $this->guard()) return $guard;
        [$from,$to] = $this->dates($request);

        $q = Database::connect()->prepare(
            'SELECT t.id AS trip_id,v.reg_no,t.started_at,t.ended_at,
                    t.distance_km,t.max_speed,t.avg_speed,t.idle_seconds,
                    t.start_lat,t.start_lng,t.end_lat,t.end_lng
             FROM trips t JOIN vehicles v ON v.id=t.vehicle_id
             WHERE t.started_at >= ? AND t.started_at < DATE_ADD(?, INTERVAL 1 DAY)
             ORDER BY t.started_at DESC'
        );
        $q->execute([$from,$to]);
        return $this->csvResponse($q->fetchAll(), 'fleettrack-trips-' . $from . '-to-' . $to . '.csv');
    }

    /**
 * @param array<string, mixed> $params
 * @param \App\Core\Request $request
 */
public function exportAlerts($request, array $params = []): Response
    {
        if ($guard = $this->guard()) return $guard;
        [$from,$to] = $this->dates($request);

        $q = Database::connect()->prepare(
            'SELECT a.id,v.reg_no,a.type,a.message,a.lat,a.lng,a.occurred_at,
                    a.acknowledged_at,u.name AS acknowledged_by,a.meta
             FROM alerts a JOIN vehicles v ON v.id=a.vehicle_id
             LEFT JOIN users u ON u.id=a.acknowledged_by
             WHERE a.occurred_at >= ? AND a.occurred_at < DATE_ADD(?, INTERVAL 1 DAY)
             ORDER BY a.occurred_at DESC'
        );
        $q->execute([$from,$to]);
        return $this->csvResponse($q->fetchAll(), 'fleettrack-alerts-' . $from . '-to-' . $to . '.csv');
    }
}
