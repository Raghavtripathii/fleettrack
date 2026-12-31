<?php use App\Core\Auth; use App\Core\View; ?>
<div class="page-heading"><div><h1><?= View::e($vehicle['reg_no']) ?> — <?= View::e($vehicle['name']) ?></h1><p>Vehicle information and assigned devices.</p></div><div class="heading-actions"><a class="button button-secondary" href="/vehicles">← Back to Vehicles</a></div></div>

<section class="detail-card"><dl class="detail-grid"><div><dt>Type</dt><dd><?= View::e($vehicle['type']) ?></dd></div><div><dt>Driver</dt><dd><?= View::e($vehicle['driver_name'] ?? 'Unassigned') ?></dd></div><div><dt>Driver phone</dt><dd><?= View::e($vehicle['driver_phone'] ?? 'N/A') ?></dd></div><div><dt>Speed limit</dt><dd><?= View::e($vehicle['speed_limit_kmh']) ?> km/h</dd></div><div><dt>Status</dt><dd><?= $vehicle['is_active'] ? 'Active' : 'Inactive' ?></dd></div></dl></section>

<?php if (in_array(Auth::role(), ['admin','manager'], true)): ?>
    <p><a href="/vehicles/<?= (int) $vehicle['id'] ?>/edit">Edit Vehicle</a></p>
<?php endif; ?>

<h2 class="section-title">Assigned devices</h2>
<?php if (!$vehicle['devices']): ?>
    <p>No devices assigned.</p>
<?php else: ?>
<div class="table-wrap"><table>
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
</table></div>
<?php endif; ?>
