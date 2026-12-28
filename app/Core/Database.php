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

        $sslCa = Config::get('DB_SSL_CA', '');

        if ($sslCa === '' || !is_file((string) $sslCa)) {
            throw new RuntimeException('Required database TLS CA certificate is missing.');
        }

        if (!defined('PDO::MYSQL_ATTR_SSL_CA')) {
            throw new RuntimeException('PDO MySQL TLS support is unavailable.');
        }

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            constant('PDO::MYSQL_ATTR_SSL_CA') => (string) $sslCa,
        ];

        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[constant('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')] = true;
        }

        $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";

        self::$connection = new PDO(
            $dsn,
            (string) $username,
            (string) $password,
            $options
        );

        return self::$connection;
    }
}