<?php

declare(strict_types=1);

/**
 * FleetTrack API load test.
 *
 * Usage:
 *   php bin/loadtest.php
 *   php bin/loadtest.php --run --count=10000
 *
 * Environment:
 *   FLEETTRACK_LOAD_URL=http://localhost:8080
 *   FLEETTRACK_LOAD_KEY=<device API key>
 *   FLEETTRACK_LOAD_IMEI=<assigned device IMEI>
 */

$options = getopt('', ['run', 'count::']);

if (!isset($options['run'])) {
    echo "DRY RUN - no requests sent.\n";
    echo "To execute: php bin/loadtest.php --run --count=10000\n";
    exit(0);
}

$count = isset($options['count']) ? (int) $options['count'] : 10000;

if ($count < 10000) {
    fwrite(STDERR, "Minimum load test count is 10000 pings.\n");
    exit(1);
}

$baseUrl = rtrim(
    getenv('FLEETTRACK_LOAD_URL') ?: 'http://localhost:8080',
    '/'
);

$apiKey = getenv('FLEETTRACK_LOAD_KEY') ?: '';
$imei = getenv('FLEETTRACK_LOAD_IMEI') ?: '';

if ($apiKey === '' || strlen($apiKey) !== 64 || $imei === '') {
    fwrite(
        STDERR,
        "Set FLEETTRACK_LOAD_KEY and FLEETTRACK_LOAD_IMEI environment variables.\n"
    );
    exit(1);
}

$endpoint = $baseUrl . '/api/v1/ping/batch';
$batchSize = 100;
$batchCount = (int) ceil($count / $batchSize);

echo "FleetTrack GPS API Load Test\n";
echo "Endpoint: {$endpoint}\n";
echo "Pings: {$count}\n";
echo "Batches: {$batchCount}\n";
echo "Rate limit: maximum 60 requests/minute; pacing enabled.\n";
echo "This test will create data in the target database.\n\n";

$sent = 0;
$success = 0;
$duplicates = 0;
$failed = 0;
$latencies = [];
$start = microtime(true);
$lastRequest = 0.0;
$db = App\Core\Database::connect();
$stmt = $db->prepare(
    'SELECT MAX(p.recorded_at)
     FROM pings p
     JOIN devices d ON d.id = p.device_id
     WHERE d.imei = ?'
);
$stmt->execute([$imei]);
$latestPing = $stmt->fetchColumn();

$baseTimestamp = $latestPing
    ? strtotime($latestPing . ' UTC') + 1
    : time() - $count;

for ($batchNumber = 0; $batchNumber < $batchCount; $batchNumber++) {
    $remaining = $count - $sent;
    $size = min($batchSize, $remaining);
    $pings = [];

    for ($i = 0; $i < $size; $i++) {
        $sequence = $sent + $i;

        $pings[] = [
            'imei' => $imei,
            'ts' => gmdate(
                'Y-m-d\TH:i:s\Z',
                $baseTimestamp + $sequence
            ),
            'lat' => 28.592100 + (($sequence % 1000) * 0.000001),
            'lng' => 77.401200 + (($sequence % 1000) * 0.000001),
            'speed' => (float) ($sequence % 70),
            'heading' => (float) ($sequence % 360),
            'ignition' => true,
        ];
    }

    // Keep requests below the configured device API request rate.
    if ($lastRequest > 0) {
        $elapsedSinceRequest = microtime(true) - $lastRequest;
        $minimumInterval = 1.1;

        if ($elapsedSinceRequest < $minimumInterval) {
            usleep((int) (($minimumInterval - $elapsedSinceRequest) * 1000000));
        }
    }

    $body = json_encode(
        ['pings' => $pings],
        JSON_THROW_ON_ERROR
    );

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => implode("\r\n", [
                'Content-Type: application/json',
                'Accept: application/json',
                'X-Device-Key: ' . $apiKey,
            ]),
            'content' => $body,
            'timeout' => 60,
            'ignore_errors' => true,
        ],
    ]);

    $requestStart = microtime(true);
    $response = @file_get_contents($endpoint, false, $context);
    $latency = microtime(true) - $requestStart;
    $lastRequest = microtime(true);

    $latencies[] = $latency;
    $sent += $size;

    $status = 0;

    foreach ($http_response_header as $header) {
        if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $matches)) {
            $status = (int) $matches[1];
        }
    }

    $batchStored = 0;
    $batchDuplicate = 0;
    $batchFailed = 0;

    if ($response !== false && $status >= 200 && $status < 300) {
        $decoded = json_decode((string) $response, true);

        if (
            is_array($decoded)
            && isset($decoded['results'])
            && is_array($decoded['results'])
            && count($decoded['results']) === $size
        ) {
            foreach ($decoded['results'] as $item) {
                $itemStatus = (int) ($item['status'] ?? 0);
                $itemBody = $item['body'] ?? [];
                $bodyStatus = is_array($itemBody)
                    ? ($itemBody['status'] ?? '')
                    : '';

                if ($itemStatus === 201 && $bodyStatus === 'stored') {
                    $batchStored++;
                } elseif ($itemStatus === 200 && $bodyStatus === 'duplicate') {
                    $batchDuplicate++;
                } else {
                    $batchFailed++;
                }
            }
        } else {
            $batchFailed = $size;

            fwrite(
                STDERR,
                "Batch " . ($batchNumber + 1) .
                " returned an invalid or incomplete JSON results array.\n"
            );
        }
    } else {
        $batchFailed = $size;

        fwrite(
            STDERR,
            "Batch " . ($batchNumber + 1) .
            " failed. HTTP {$status}. Response: " .
            substr((string) $response, 0, 300) . "\n"
        );
    }

    $success += $batchStored;
    $duplicates += $batchDuplicate;
    $failed += $batchFailed;

    printf(
        "Batch %d/%d | Pings %d/%d | HTTP %d | Stored %d | Duplicates %d | Failed %d | %.3f sec\n",
        $batchNumber + 1,
        $batchCount,
        $sent,
        $count,
        $status,
        $batchStored,
        $batchDuplicate,
        $batchFailed,
        $latency
    );
}

$totalTime = microtime(true) - $start;
sort($latencies);

$average = count($latencies) > 0
    ? array_sum($latencies) / count($latencies)
    : 0.0;

$p95Index = max(0, (int) ceil(count($latencies) * 0.95) - 1);
$p95 = $latencies[$p95Index] ?? 0.0;

echo "\n===== LOAD TEST SUMMARY =====\n";
printf("Requested pings: %d\n", $count);
printf("Successfully stored: %d\n", $success);
printf("Duplicate pings: %d\n", $duplicates);
printf("Failed pings: %d\n", $failed);
printf("Total duration: %.2f sec\n", $totalTime);
printf("Average batch latency: %.3f sec\n", $average);
printf("P95 batch latency: %.3f sec\n", $p95);
printf("Approximate throughput: %.2f pings/sec\n", $count / max(0.001, $totalTime));

if ($failed > 0 || $success === 0) {
    fwrite(STDERR, "Load test failed: no new pings stored or requests failed.\n");
    exit(1);
}

echo "Load test completed successfully.\n";
