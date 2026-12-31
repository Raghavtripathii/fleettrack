<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Database;

require dirname(__DIR__, 2) . '/vendor/autoload.php';
date_default_timezone_set('UTC');

// No .env loading; refuse execution anywhere except the dedicated container.
if (PHP_SAPI !== 'cli' || Config::get('APP_ENV') !== 'test'
    || Config::get('DB_HOST') !== 'mysql'
    || Config::get('DB_DATABASE') !== 'fleettrack_security_test'
    || Config::get('DB_USERNAME') !== 'fleettrack_test'
    || preg_match('/^[a-f0-9]{12}$/D', (string) getenv('FT_E2E_RUN_ID')) !== 1) {
    fwrite(STDERR, "Refusing to run outside the isolated security test container.\n");
    exit(1);
}

try {
    $pdo = Database::connect();
    $mode = $argv[1] ?? 'seed';
    if ($mode === 'verify') {
        $checks = [
            'eight accepted GPS points (duplicates excluded)' => "SELECT COUNT(*) = 8 FROM pings WHERE device_id = 101",
            'trip closed' => "SELECT COUNT(*) = 1 FROM trips WHERE device_id = 101 AND ended_at IS NOT NULL AND distance_km > 0",
            'overspeed alert persisted' => "SELECT COUNT(*) >= 1 FROM alerts WHERE vehicle_id = 201 AND type = 'overspeed'",
            'geofence entered' => "SELECT COUNT(*) >= 1 FROM alerts WHERE vehicle_id = 201 AND type = 'geofence_enter'",
            'geofence exited' => "SELECT COUNT(*) >= 1 FROM alerts WHERE vehicle_id = 201 AND type = 'geofence_exit'",
            'one offline alert only' => "SELECT COUNT(*) = 1 FROM alerts WHERE vehicle_id = 201 AND type = 'offline'",
            'manager acknowledged exactly once' => "SELECT COUNT(*) = 1 FROM audit_logs l JOIN users u ON u.id=l.user_id WHERE l.entity='alert' AND l.action='acknowledge' AND l.entity_id=401 AND u.role='manager'",
            'viewer did not acknowledge' => "SELECT COUNT(*) = 0 FROM audit_logs l JOIN users u ON u.id=l.user_id WHERE l.entity='alert' AND l.action='acknowledge' AND u.role='viewer'",
            'administrator created viewer' => "SELECT COUNT(*) = 1 FROM users WHERE email='new@security.test' AND role='viewer'",
            'manager created vehicle' => "SELECT COUNT(*) = 1 FROM vehicles WHERE reg_no='SEC-MANAGER'",
            'device key rotation recorded' => "SELECT COUNT(*) = 1 FROM audit_logs WHERE entity='device' AND action='rotate_key' AND entity_id=101",
        ];
        foreach ($checks as $label => $sql) {
            if ((int) $pdo->query($sql)->fetchColumn() !== 1) {
                throw new RuntimeException("Database assertion failed: {$label}");
            }
            echo "PASS database: {$label}\n";
        }
        $secret = (string) getenv('FT_E2E_DEVICE_KEY');
        $hash = (string) $pdo->query('SELECT key_hash FROM devices WHERE id=101')->fetchColumn();
        if (strlen($hash) !== 64 || hash_equals(hash('sha256', $secret), $hash)) {
            throw new RuntimeException('Rotated key hash assertion failed.');
        }
        echo "PASS database: key rotation replaced stored hash\n";
        exit(0);
    }

    if ($mode !== 'seed' || (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() !== 0
        || (int) $pdo->query('SELECT COUNT(*) FROM vehicles')->fetchColumn() !== 0) {
        throw new RuntimeException('Expected an empty disposable database.');
    }
    $password = (string) getenv('FT_E2E_USER_PASSWORD');
    $deviceKey = (string) getenv('FT_E2E_DEVICE_KEY');
    if (strlen($password) !== 32 || preg_match('/^[a-f0-9]{64}$/D', $deviceKey) !== 1) {
        throw new RuntimeException('Test credentials are not initialized.');
    }

    $pdo->beginTransaction();
    $q = $pdo->prepare('INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,?)');
    foreach (['admin','manager','viewer','blocked'] as $role) {
        $q->execute(['Security ' . $role, $role . '@security.test', password_hash($password, PASSWORD_DEFAULT), $role === 'blocked' ? 'viewer' : $role]);
    }
    $q = $pdo->prepare('INSERT INTO login_attempts (email,ip) VALUES (?,?)');
    for ($i = 1; $i <= 10; $i++) {
        $q->execute(['blocked@security.test', '192.0.2.' . $i]);
    }

    $q = $pdo->prepare('INSERT INTO vehicles (id,reg_no,name,type,speed_limit_kmh,is_active) VALUES (?,?,?,?,?,?)');
    $q->execute([201, '=1+1', '<b>Security test fleet</b>', 'truck', 80, 1]);
    $q->execute([202, 'SEC-INACTIVE', 'Inactive Test', 'truck', 80, 0]);
    $q = $pdo->prepare('INSERT INTO devices (id,imei,vehicle_id,key_prefix,key_hash,is_active) VALUES (?,?,?,?,?,?)');
    $fixtures = [
        [101, '999000000000001', 201, $deviceKey, 1],
        [102, '999000000000002', 201, hash('sha256', $deviceKey . '-disabled'), 0],
        [103, '999000000000003', null, hash('sha256', $deviceKey . '-unassigned'), 1],
        [104, '999000000000004', 202, hash('sha256', $deviceKey . '-inactive'), 1],
        [105, '999000000000005', 201, hash('sha256', $deviceKey . '-limited'), 1],
    ];
    foreach ($fixtures as [$id,$imei,$vehicle,$key,$active]) {
        $q->execute([$id,$imei,$vehicle,substr($key,0,10),hash('sha256',$key),$active]);
    }
    $q = $pdo->prepare('INSERT INTO device_api_requests (device_id) VALUES (105)');
    for ($i = 0; $i < 60; $i++) $q->execute();
    $pdo->exec("INSERT INTO geofences (id,name,center_lat,center_lng,radius_m,is_active) VALUES (301,'Security zone',28.5,77.4,500,1)");
    $pdo->exec("INSERT INTO vehicle_geofences (vehicle_id,geofence_id,last_inside) VALUES (201,301,0)");
    $pdo->exec("INSERT INTO alerts (id,vehicle_id,type,message,occurred_at) VALUES (401,202,'idle','Security acknowledgement fixture',UTC_TIMESTAMP())");
    $pdo->commit();
    echo "PASS isolated security fixtures seeded\n";
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    // No connection secrets, SQL parameters, or credential-bearing messages.
    fwrite(STDERR, 'Security fixture ' . ($mode ?? 'setup') . ' failed (' . $e::class . ").\n");
    exit(1);
}
