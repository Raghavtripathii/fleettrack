<?php

declare(strict_types=1);

use App\Core\Database;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__, 2));
$dotenv->safeLoad();

$pdo = Database::connect();

$pdo->beginTransaction();

try {
    $email = 'admin@fleettrack.local';

    $check = $pdo->prepare(
        'SELECT id FROM users WHERE email = :email'
    );

    $check->execute(['email' => $email]);

    if (!$check->fetch()) {
        $password = (string) \App\Core\Config::get('SEED_ADMIN_PASSWORD', '');

        if (strlen($password) < 12) {
            throw new RuntimeException(
                'Set SEED_ADMIN_PASSWORD in .env to at least 12 characters.'
            );
        }

        $stmt = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role)
             VALUES (:name, :email, :password_hash, :role)'
        );

        $stmt->execute([
            'name' => 'FleetTrack Admin',
            'email' => $email,
            'password_hash' => password_hash(
                $password,
                PASSWORD_DEFAULT
            ),
            'role' => 'admin'
        ]);

        echo "Admin user created." . PHP_EOL;
    }

    $drivers = [
        ['Demo Driver One', '9876543210', 'DL-DEMO-001'],
        ['Demo Driver Two', '9876543211', 'DL-DEMO-002'],
        ['Demo Driver Three', '9876543212', 'DL-DEMO-003']
    ];

    foreach ($drivers as [$name, $phone, $license]) {
        $stmt = $pdo->prepare(
            'INSERT INTO drivers (name, phone, license_no)
             VALUES (:name, :phone, :license)
             ON DUPLICATE KEY UPDATE name = VALUES(name)'
        );

        $stmt->execute([
            'name' => $name,
            'phone' => $phone,
            'license' => $license
        ]);
    }

    $driverIds = $pdo->query(
        'SELECT id FROM drivers ORDER BY id LIMIT 3'
    )->fetchAll(PDO::FETCH_COLUMN);

    $vehicles = [
        ['UP16-DEMO-001', 'Demo Truck One', 'truck'],
        ['UP16-DEMO-002', 'Demo Van Two', 'van'],
        ['UP16-DEMO-003', 'Demo Car Three', 'car']
    ];

    foreach ($vehicles as $index => [$regNo, $name, $type]) {
        $stmt = $pdo->prepare(
            'INSERT INTO vehicles
                (reg_no, name, type, driver_id, speed_limit_kmh)
             VALUES
                (:reg_no, :name, :type, :driver_id, :speed_limit)
             ON DUPLICATE KEY UPDATE name = VALUES(name)'
        );

        $stmt->execute([
            'reg_no' => $regNo,
            'name' => $name,
            'type' => $type,
            'driver_id' => $driverIds[$index] ?? null,
            'speed_limit' => 80
        ]);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO geofences
            (name, center_lat, center_lng, radius_m)
         SELECT
            :name, :lat, :lng, :radius
         WHERE NOT EXISTS (
            SELECT 1 FROM geofences WHERE name = :existing_name
         )'
    );

    $stmt->execute([
        'name' => 'Noida Demo Zone',
        'lat' => 28.5921,
        'lng' => 77.4012,
        'radius' => 1000,
        'existing_name' => 'Noida Demo Zone'
    ]);

    $pdo->commit();

    echo "Demo drivers, vehicles and geofence seeded." . PHP_EOL;
    echo "Admin email: admin@fleettrack.local" . PHP_EOL;

} catch (Throwable $exception) {
    $pdo->rollBack();

    fwrite(
        STDERR,
        'Seeding failed: ' . $exception->getMessage() . PHP_EOL
    );

    exit(1);
}
