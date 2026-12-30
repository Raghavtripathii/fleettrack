<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Config;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\OfflineAlertService;
use Closure;
use Throwable;

final class OfflineJobController
{
    /** @var Closure(): int */
    private Closure $run;

    /** @param (Closure(): int)|null $run */
    public function __construct(?Closure $run = null)
    {
        $this->run = $run ?? static fn (): int => (new OfflineAlertService())->run(
            Database::connect(),
            OfflineAlertService::threshold()
        );
    }

    /** @param array<string, mixed> $params */
    public function run(Request $request, array $params): Response
    {
        $secret = (string) Config::get('OFFLINE_JOB_TOKEN', '');
        if (preg_match('/^[a-f0-9]{64}$/D', $secret) !== 1) {
            return Response::json(['status' => 'disabled'], 503);
        }

        $supplied = $request->header('X-FleetTrack-Job-Key') ?? '';
        if (strlen($supplied) !== 64 || !hash_equals($secret, $supplied)) {
            return Response::json(['status' => 'unauthorized'], 401);
        }

        try {
            $count = ($this->run)();
            return Response::json(['status' => 'ok', 'newly_offline' => $count]);
        } catch (Throwable) {
            error_log('FleetTrack offline check failed.');
            return Response::json(['status' => 'error'], 500);
        }
    }
}
