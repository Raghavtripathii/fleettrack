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
                error_log(
                    $exception::class . ': ' .
                    $exception->getMessage() . PHP_EOL .
                    $exception->getTraceAsString()
                );

                if (Config::bool('APP_DEBUG', false)) {
                    http_response_code(500);

                    echo '<h1>Application Error</h1>';
                    echo '<pre>';
                    echo View::e($exception->getMessage());
                    echo '</pre>';

                    return;
                }

                http_response_code(500);

                echo '<h1>Internal Server Error</h1>';
                echo '<p>Something went wrong. Please try again.</p>';
            }
        );
    }
}
