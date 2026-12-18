<?php

declare(strict_types=1);

use App\Core\Database;

require dirname(__DIR__) . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

try {
    $pdo = Database::connect();

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS migrations (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL UNIQUE,
            ran_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB
    ");

    $migrationDirectory = __DIR__ . '/migrations';

    $files = glob($migrationDirectory . '/*.sql');

    if ($files === false) {
        throw new RuntimeException('Could not read migrations directory.');
    }

    sort($files, SORT_STRING);

    foreach ($files as $file) {
        $name = basename($file);

        $check = $pdo->prepare(
            'SELECT id FROM migrations WHERE name = :name'
        );

        $check->execute(['name' => $name]);

        if ($check->fetch()) {
            echo "[SKIP] {$name}" . PHP_EOL;
            continue;
        }

        $sql = file_get_contents($file);

        if ($sql === false) {
            throw new RuntimeException("Could not read {$name}");
        }

        echo "[RUN] {$name}" . PHP_EOL;

        $pdo->exec($sql);

        $record = $pdo->prepare(
            'INSERT INTO migrations (name) VALUES (:name)'
        );

        $record->execute(['name' => $name]);

        echo "[OK] {$name}" . PHP_EOL;
    }

    echo PHP_EOL;
    echo "All migrations completed successfully." . PHP_EOL;

} catch (Throwable $exception) {
    fwrite(
        STDERR,
        'Migration failed: ' . $exception->getMessage() . PHP_EOL
    );

    exit(1);
}
