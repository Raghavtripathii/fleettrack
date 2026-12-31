<?php use App\Core\Auth; use App\Core\View; ?>
<div class="page-heading"><div><h1>GPS devices</h1><p>Review GPS devices, vehicle assignments and last connection.</p></div><?php if (in_array(Auth::role(), ['admin','manager'], true)): ?><div class="heading-actions"><a class="button" href="/devices/create">+ Register device</a></div><?php endif; ?></div>

<div class="table-toolbar"><label class="search-field">Search loaded records<input type="search" data-table-filter="devices-table" placeholder="Search devices…"></label>
<label>Status<select data-status-filter="devices-table"><option value="">All statuses</option><option value="active">Active</option><option value="inactive">Inactive</option></select></label><span class="filter-count" data-filter-count="devices-table" role="status"></span></div>
<div class="table-wrap"><table id="devices-table">
    <thead><tr><th>IMEI</th><th>Vehicle</th><th>Key Prefix</th><th>Status</th><th>Last Seen</th><th>Action</th></tr></thead>
    <tbody>
        <tr data-filter-empty <?= $devices ? "hidden" : "" ?>><td colspan="6" class="empty-cell">No devices found.</td></tr>
    <?php foreach ($devices as $d): ?>
        <tr data-record data-status="<?= $d['is_active'] ? 'active' : 'inactive' ?>">
            <td><?= View::e($d['imei']) ?></td>
            <td><?= View::e($d['vehicle_reg'] ?? 'Unassigned') ?></td>
            <td><?= View::e($d['key_prefix']) ?></td>
            <td><span class="status-pill <?= $d['is_active'] ? 'tone-moving' : 'tone-stopped' ?>"><?= $d['is_active'] ? 'Active' : 'Inactive' ?></span></td>
            <td><?= View::e($d['last_seen_at'] ?? 'Never') ?></td>
            <td><a href="/devices/<?= (int) $d['id'] ?>">Details</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
