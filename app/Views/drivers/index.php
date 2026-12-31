<?php use App\Core\Auth; use App\Core\View; ?>
<div class="page-heading"><div><h1>Drivers</h1><p>Manage driver profiles and license information.</p></div><?php if (in_array(Auth::role(), ['admin','manager'], true)): ?><div class="heading-actions"><a class="button" href="/drivers/create">+ Add driver</a></div><?php endif; ?></div>

<div class="table-toolbar"><label class="search-field">Search loaded records<input type="search" data-table-filter="drivers-table" placeholder="Search drivers…"></label>
<label>Status<select data-status-filter="drivers-table"><option value="">All statuses</option><option value="active">Active</option><option value="inactive">Inactive</option></select></label><span class="filter-count" data-filter-count="drivers-table" role="status"></span></div>
<div class="table-wrap"><table id="drivers-table">
    <thead><tr><th>Name</th><th>Phone</th><th>License</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
        <tr data-filter-empty <?= $drivers ? "hidden" : "" ?>><td colspan="5" class="empty-cell">No drivers found.</td></tr>
    <?php foreach ($drivers as $d): ?>
        <tr data-record data-status="<?= $d['is_active'] ? 'active' : 'inactive' ?>">
            <td class="wrap-cell"><?= View::e($d['name']) ?></td>
            <td><?= View::e($d['phone'] ?? '') ?></td>
            <td><?= View::e($d['license_no'] ?? '') ?></td>
            <td><span class="status-pill <?= $d['is_active'] ? 'tone-moving' : 'tone-stopped' ?>"><?= $d['is_active'] ? 'Active' : 'Inactive' ?></span></td>
            <td><?php if (in_array(Auth::role(), ['admin','manager'], true)): ?>
                <a href="/drivers/<?= (int) $d['id'] ?>/edit">Edit</a>
            <?php else: ?>View only<?php endif; ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
