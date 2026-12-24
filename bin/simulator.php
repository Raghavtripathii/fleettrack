<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

$devicesConfig = $_ENV['SIMULATOR_DEVICES'] ?? '';

if ($devicesConfig === '') {
    exit("Set SIMULATOR_DEVICES in .env as IMEI=API_KEY;IMEI=API_KEY for 5 devices.\n");
}

$devices = [];

foreach (explode(';', $devicesConfig) as $entry) {
    $parts = explode('=', trim($entry), 2);

    if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
        exit("Invalid SIMULATOR_DEVICES entry.\n");
    }

    $devices[] = [
        'imei' => trim($parts[0]),
        'key' => trim($parts[1]),
    ];
}

if (count($devices) !== 5) {
    exit("Simulator requires exactly 5 devices.\n");
}

$routes = [
    [[28.6139, 77.2090], [28.6200, 77.2150], [28.6250, 77.2200]],
    [[28.5921, 77.4012], [28.6000, 77.4100], [28.6100, 77.4200]],
    [[28.5355, 77.3910], [28.5400, 77.4000], [28.5500, 77.4100]],
    [[28.6300, 77.3000], [28.6350, 77.3100], [28.6400, 77.3200]],
    [[28.5800, 77.2500], [28.5900, 77.2600], [28.6000, 77.2700]],
];

$baseUrl = $_ENV['SIMULATOR_URL'] ?? 'http://127.0.0.1:8000';

// Spread each route segment across many pings instead of jumping
// directly between distant GPS waypoints.
$stepsPerSegment = 25;

$send = static function (array $payload, array $device) use ($baseUrl): array {
    $ch = curl_init($baseUrl . '/api/v1/ping');

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'X-Device-Key: ' . $device['key'],
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 10,
    ]);

    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($body === false) {
        echo "Network error: " . curl_error($ch) . "\n";
    }

    curl_close($ch);

    return [
        'status' => $status,
        'body' => $body,
    ];
};

echo "FleetTrack GPS simulator started. Press Ctrl+C to stop.\n";

$iteration = 0;

while ($iteration < PHP_INT_MAX) {
    foreach ($devices as $i => $device) {
        $route = $routes[$i];

        $segmentCount = count($route) - 1;

        $segmentIndex = intdiv($iteration, $stepsPerSegment) % $segmentCount;

        $stepIndex = $iteration % $stepsPerSegment;

        $progress = $stepIndex / $stepsPerSegment;

        $start = $route[$segmentIndex];
        $end = $route[$segmentIndex + 1];

        $lat = $start[0] + (($end[0] - $start[0]) * $progress);
        $lng = $start[1] + (($end[1] - $start[1]) * $progress);

        // Small GPS noise: approximately less than one metre.
        $lat += random_int(-5, 5) / 1000000;
        $lng += random_int(-5, 5) / 1000000;

        $speed = random_int(25, 65);

        // Occasionally simulate a speeding burst.
        if ($iteration % 20 === 0) {
            $speed = random_int(95, 115);
        }

        // Occasionally simulate idle/stopped.
        if ($iteration % 15 === 0) {
            $speed = 0;
        }

        $ping = [
            'imei' => $device['imei'],
            'ts' => gmdate('Y-m-d\TH:i:s\Z'),
            'lat' => $lat,
            'lng' => $lng,
            'speed' => $speed,
            'heading' => random_int(0, 359),
            'ignition' => $speed > 0,
        ];

        $result = $send($ping, $device);

        echo sprintf(
            "Device %s | speed %3d | HTTP %d\n",
            $device['imei'],
            $speed,
            $result['status']
        );

        echo "Response: " . (string) $result['body'] . "\n";

        // Occasionally resend identical ping to test idempotency.
        if ($iteration % 10 === 0) {
            $duplicate = $send($ping, $device);
            echo "Duplicate test HTTP " . $duplicate['status'] . "\n";
        }

        // Occasionally send a delayed older ping.
        if ($iteration % 12 === 0) {
            $latePing = $ping;
            $latePing['ts'] = gmdate('Y-m-d\TH:i:s\Z', time() - 120);

            $late = $send($latePing, $device);
            echo "Delayed ping HTTP " . $late['status'] . "\n";
        }
    }

    $iteration++;
    sleep(5);
}