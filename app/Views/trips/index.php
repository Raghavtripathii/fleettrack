
<?php
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>

<link rel="stylesheet" href="/assets/css/trips.css?v=1.2">

<div class="trips-page">
    <div class="page-heading"><div><h1>Trip history</h1><p>View vehicle journeys and route playback. Timestamps are UTC.</p></div></div>

    <form method="GET" action="/trips" class="trip-filters">
        <label>
            Vehicle
            <select name="vehicle_id">
                <option value="">All vehicles</option>
                <?php foreach ($vehicles as $vehicle): ?>
                    <option value="<?= $e($vehicle['id']) ?>"
                        <?= (string) $vehicleId === (string) $vehicle['id'] ? 'selected' : '' ?>>
                        Vehicle #<?= $e($vehicle['id']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            From
            <input type="date" name="from" value="<?= $e($from) ?>">
        </label>

        <label>
            To
            <input type="date" name="to" value="<?= $e($to) ?>">
        </label>

        <button type="submit">Filter</button>
        <a href="/trips">Reset</a>
    </form>

    <div class="trip-table-wrap">
        <table class="trip-table">
            <thead>
                <tr>
                    <th>Trip</th>
                    <th>Vehicle</th>
                    <th>Started</th>
                    <th>Ended</th>
                    <th>Distance</th>
                    <th>Max speed</th>
                    <th>Average</th>
                    <th>Idle</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$trips): ?>
                <tr><td colspan="9">No trips found.</td></tr>
            <?php endif; ?>

            <?php foreach ($trips as $trip): ?>
                <tr>
                    <td>#<?= $e($trip['id']) ?></td>
                    <td>#<?= $e($trip['vehicle_id']) ?></td>
                    <td><?= $e($trip['started_at']) ?></td>
                    <td><?= $e($trip['ended_at'] ?? 'In progress') ?></td>
                    <td><?= number_format((float) $trip['distance_km'], 2) ?> km</td>
                    <td><?= number_format((float) $trip['max_speed'], 1) ?> km/h</td>
                    <td><?= number_format((float) $trip['avg_speed'], 1) ?> km/h</td>
                    <td><?= gmdate('H:i:s', (int) $trip['idle_seconds']) ?></td>
                    <td><a href="/trips/<?= $e($trip['id']) ?>">View route</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
