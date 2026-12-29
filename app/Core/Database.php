<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;

    public static function connect(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host = Config::get('DB_HOST', '127.0.0.1');
        $port = Config::get('DB_PORT', '3306');
        $database = Config::get('DB_DATABASE', 'fleettrack');
        $username = Config::get('DB_USERNAME', 'root');
        $password = Config::get('DB_PASSWORD', '');

        $production = Config::get('APP_ENV', 'local') === 'production';
        $sslCa = (string) Config::get('DB_SSL_CA', '');
        $localHost = in_array($host, ['localhost', '127.0.0.1', 'mysql', '::1'], true);
        $tlsRequired = $production || !$localHost || Config::bool('DB_TLS_REQUIRED', false) || $sslCa !== '';
        if ($production) {
            foreach (['DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'] as $key) {
                if (trim((string) Config::get($key, '')) === '') {
                    throw new RuntimeException('Missing required production database configuration.');
                }
            }
        }

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        if ($tlsRequired) {
            if ($sslCa === '') {
                $sslCa = dirname(__DIR__, 2) . '/Cert/isrgrootx1.pem';
            }
            if (!is_readable($sslCa)) {
                throw new RuntimeException('Required database TLS CA certificate is missing.');
            }
            if (!defined('PDO::MYSQL_ATTR_SSL_CA') || !defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                throw new RuntimeException('PDO MySQL certificate verification is unavailable.');
            }
            $options[constant('PDO::MYSQL_ATTR_SSL_CA')] = $sslCa;
            $options[constant('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')] = true;
        }

        $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";

        $connection = new PDO(
            $dsn,
            (string) $username,
            (string) $password,
            $options
        );

        $connection->exec("SET time_zone = '+00:00'");
        self::$connection = $connection;

        return self::$connection;
    }
}