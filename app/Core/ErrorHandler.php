<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class ErrorHandler
{
    public static function register(): void
    {
        set_exception_handler(
            static function (Throwable $exception): void {
                // Exception messages and traces may contain SQL parameters,
                // connection details or secrets. Do not put them in production logs.
                $reference = bin2hex(random_bytes(8));
                error_log('FleetTrack error ' . $reference . ' (' . $exception::class . ')');

                $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
                if (is_string($path) && str_starts_with($path, '/api/')) {
                    Response::json(['error' => 'Internal server error.', 'reference' => $reference], 500)->send();
                    return;
                }

                if (Config::get('APP_ENV') === 'local' && Config::bool('APP_DEBUG', false)) {
                    Response::html('<h1>Application Error</h1><pre>' .
                        View::e($exception->getMessage()) . '</pre>', 500)->send();
                    return;
                }

                Response::html('<h1>Internal Server Error</h1><p>Something went wrong. ' .
                    'Reference: ' . $reference . '</p>', 500)->send();
            }
        );
    }
}
