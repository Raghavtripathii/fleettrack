<?php use App\Core\Auth; use App\Core\View; ?>
<h1><?= View::e($vehicle['reg_no']) ?> — <?= View::e($vehicle['name']) ?></h1>
<p><a href="/vehicles">Back to Vehicles</a></p>

<p><strong>Type:</strong> <?= View::e($vehicle['type']) ?></p>
<p><strong>Driver:</strong> <?= View::e($vehicle['driver_name'] ?? 'Unassigned') ?></p>
<p><strong>Driver phone:</strong> <?= View::e($vehicle['driver_phone'] ?? 'N/A') ?></p>
<p><strong>Speed limit:</strong> <?= View::e($vehicle['speed_limit_kmh']) ?> km/h</p>
<p><strong>Status:</strong> <?= $vehicle['is_active'] ? 'Active' : 'Inactive' ?></p>

<?php if (in_array(Auth::role(), ['admin','manager'], true)): ?>
    <p><a href="/vehicles/<?= (int) $vehicle['id'] ?>/edit">Edit Vehicle</a></p>
<?php endif; ?>

<h2>Assigned Devices</h2>
<?php if (!$vehicle['devices']): ?>
    <p>No devices assigned.</p>
<?php else: ?>
<table>
    <thead><tr><th>IMEI</th><th>Key Prefix</th><th>Status</th><th>Last Seen</th></tr></thead>
    <tbody>
    <?php foreach ($vehicle['devices'] as $device): ?>
        <tr>
            <td><?= View::e($device['imei']) ?></td>
            <td><?= View::e($device['key_prefix']) ?></td>
            <td><?= $device['is_active'] ? 'Active' : 'Inactive' ?></td>
            <td><?= View::e($device['last_seen_at'] ?? 'Never') ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
