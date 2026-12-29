<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\RedisCache;

require dirname(__DIR__) . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable(dirname(__DIR__))->safeLoad();
date_default_timezone_set('UTC');

try {
    $pdo = Database::connect();
    $pdo->query('SELECT 1')->fetchColumn();
    echo "Database connection: OK\n";
    echo 'Database session timezone: ' . $pdo->query('SELECT @@session.time_zone')->fetchColumn() . PHP_EOL;

    $files = glob(dirname(__DIR__) . '/database/migrations/*.sql');
    if ($files === false) {
        throw new RuntimeException('Cannot enumerate migrations.');
    }
    $applied = $pdo->query('SELECT name FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
    $missing = array_diff(array_map('basename', $files), $applied);
    if ($missing !== []) {
        echo 'Missing migrations: ' . implode(', ', $missing) . PHP_EOL;
        exit(1);
    }
    echo 'Required migrations recorded: ' . count($files) . PHP_EOL;

    // Unique temporary key; never touch real fleet cache data.
    $cache = new RedisCache();
    $key = 'fleettrack:deployment-check:' . bin2hex(random_bytes(16));
    $ok = $cache->setJson($key, ['ok' => true], 15)
        && $cache->getJson($key) === ['ok' => true];
    $cache->delete($key);
    echo 'Redis round trip: ' . ($ok ? 'OK' : 'FAILED (optional cache)') . PHP_EOL;
    exit($ok ? 0 : 2);
} catch (Throwable $e) {
    // Avoid printing secrets or endpoint connection details.
    fwrite(STDERR, "Deployment check failed; inspect local secure logs and environment configuration.\n");
    exit(1);
}
