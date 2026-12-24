<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Config;
use PDO;
use RuntimeException;

final class GeocodingService
{
    public function reverse(float $lat, float $lng): ?string
    {
        if (!is_finite($lat) || $lat < -90 || $lat > 90 || !is_finite($lng) || $lng < -180 || $lng > 180) {
            throw new RuntimeException('Invalid geocoding coordinates.');
        }

        $pdo = Database::connect();
        $lookup = $pdo->prepare('SELECT display_name FROM geocode_cache WHERE lat = ? AND lng = ? LIMIT 1');
        $lookup->execute([round($lat, 5), round($lng, 5)]);
        $cached = $lookup->fetchColumn();
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=' .
            rawurlencode((string)$lat) . '&lon=' . rawurlencode((string)$lng);
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 8,
                'header' => "User-Agent: FleetTrack/1.0 (fleet tracking demo; contact configured in README)\r\nAccept: application/json\r\n",
            ],
        ]);
        $response = @file_get_contents($url, false, $context);
        if (!is_string($response) || $response === '') {
            return null;
        }

        $data = json_decode($response, true);
        $name = is_array($data) && isset($data['display_name']) && is_string($data['display_name'])
            ? trim($data['display_name'])
            : '';
        if ($name === '') {
            return null;
        }

        $save = $pdo->prepare(
            'INSERT INTO geocode_cache (lat, lng, display_name, fetched_at)
             VALUES (?, ?, ?, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), fetched_at = UTC_TIMESTAMP()'
        );
        $save->execute([round($lat, 5), round($lng, 5), $name]);
        return $name;
    }
}
