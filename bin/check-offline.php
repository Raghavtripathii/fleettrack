<?php
declare(strict_types=1);

use App\Core\Database;
use App\Services\OfflineAlertService;

require dirname(__DIR__) . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable(dirname(__DIR__))->safeLoad();

try {
    $threshold = OfflineAlertService::threshold();
    $count = (new OfflineAlertService())->run(Database::connect(), $threshold);
    printf("Offline check complete. Newly offline vehicles: %d\n", $count);
} catch (Throwable) {
    fwrite(STDERR, "Offline check failed. Check database and threshold configuration.\n");
    exit(1);
}
