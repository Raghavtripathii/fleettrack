
<?php
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$routeJson = json_encode(
    $points,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);
?>

<link rel="stylesheet" href="/assets/css/trips.css?v=1.1">
<link rel="stylesheet"
      href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<div class="trips-page">
    <div class="page-heading"><div><h1>Trip #<?= $e($trip['id']) ?></h1><p>Review journey details and GPS route playback. Timestamps are UTC.</p></div><a class="button button-secondary" href="/trips">← Back to trips</a></div>

    <div class="trip-summary">
        <div><strong>Vehicle</strong><span>#<?= $e($trip['vehicle_id']) ?></span></div>
        <div><strong>Distance</strong><span><?= number_format((float) $trip['distance_km'], 2) ?> km</span></div>
        <div><strong>Max speed</strong><span><?= number_format((float) $trip['max_speed'], 1) ?> km/h</span></div>
        <div><strong>Average speed</strong><span><?= number_format((float) $trip['avg_speed'], 1) ?> km/h</span></div>
        <div><strong>Idle time</strong><span><?= gmdate('H:i:s', (int) $trip['idle_seconds']) ?></span></div>
        <div><strong>Started</strong><span><?= $e($trip['started_at']) ?></span></div>
        <div><strong>Ended</strong><span><?= $e($trip['ended_at'] ?? 'In progress') ?></span></div>
    </div>

    <div id="trip-map"></div>

    <div class="playback-controls">
        <button type="button" id="play-trip">Play</button>
        <button type="button" id="pause-trip">Pause</button>

        <input type="range" id="trip-slider" aria-label="Route playback position"
               min="0" max="<?= max(0, count($points) - 1) ?>"
               value="0">

        <span id="trip-position">Point 1 / <?= count($points) ?></span>
    </div>

    <div id="trip-point-info">Waiting for playback.</div>
</div>

<script>
window.fleetTrackTrip = <?= $routeJson ?: '[]' ?>;
</script>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="/assets/js/trip-playback.js?v=1.1"></script>
