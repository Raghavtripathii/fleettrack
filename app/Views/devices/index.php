<?php use App\Core\Auth; use App\Core\View; ?>
<h1>GPS Devices</h1>
<p><a href="/">Dashboard</a> | <a href="/devices/create">Register Device</a></p>

<table>
    <thead><tr><th>IMEI</th><th>Vehicle</th><th>Key Prefix</th><th>Status</th><th>Last Seen</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($devices as $d): ?>
        <tr>
            <td><?= View::e($d['imei']) ?></td>
            <td><?= View::e($d['vehicle_reg'] ?? 'Unassigned') ?></td>
            <td><?= View::e($d['key_prefix']) ?></td>
            <td><?= $d['is_active'] ? 'Active' : 'Inactive' ?></td>
            <td><?= View::e($d['last_seen_at'] ?? 'Never') ?></td>
            <td><a href="/devices/<?= (int) $d['id'] ?>">Details</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
