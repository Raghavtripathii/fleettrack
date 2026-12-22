<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Database;

require dirname(__DIR__) . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable(dirname(__DIR__))->safeLoad();

$threshold = (int)Config::get('OFFLINE_THRESHOLD_MINUTES', 5);
if ($threshold < 1 || $threshold > 1440) {
    fwrite(STDERR, "OFFLINE_THRESHOLD_MINUTES must be 1–1440.\n");
    exit(2);
}

$pdo = Database::connect();
$pdo->beginTransaction();

try {
    $q = $pdo->prepare(
        "SELECT vs.vehicle_id, vs.lat, vs.lng, vs.last_ping_at, v.reg_no
         FROM vehicle_state vs JOIN vehicles v ON v.id = vs.vehicle_id
         WHERE v.is_active = 1 AND vs.status <> 'offline'
           AND vs.last_ping_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL ? MINUTE)
         FOR UPDATE"
    );
    $q->execute([$threshold]);
    $stale = $q->fetchAll(PDO::FETCH_ASSOC);

    $update = $pdo->prepare("UPDATE vehicle_state SET status = 'offline', speed_kmh = 0 WHERE vehicle_id = ? AND status <> 'offline'");
    $alert = $pdo->prepare("INSERT INTO alerts (vehicle_id, type, message, lat, lng, occurred_at, meta) VALUES (?, 'offline', ?, ?, ?, UTC_TIMESTAMP(), ?)");
    foreach ($stale as $row) {
        $update->execute([(int)$row['vehicle_id']]);
        if ($update->rowCount() > 0) {
            $alert->execute([
                (int)$row['vehicle_id'],
                sprintf('Vehicle %s has been offline for more than %d minutes.', $row['reg_no'], $threshold),
                $row['lat'], $row['lng'],
                json_encode(['last_ping_at' => $row['last_ping_at'], 'threshold_minutes' => $threshold], JSON_THROW_ON_ERROR)
            ]);
            echo "[OFFLINE] {$row['reg_no']} (last ping {$row['last_ping_at']})\n";
        }
    }
    $pdo->commit();
    printf("Offline check complete. Newly offline vehicles: %d\n", count($stale));
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, 'Offline check failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
