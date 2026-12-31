<?php
use App\Core\Auth;
use App\Core\View;
?>
<div class="page-heading"><div><h1>Vehicles</h1><p>Manage registered vehicles, drivers and vehicle settings.</p></div><?php if (in_array(Auth::role(), ['admin','manager'], true)): ?><div class="heading-actions"><a class="button" href="/vehicles/create">+ Add vehicle</a></div><?php endif; ?></div>

<form class="filter-bar" method="get" action="/vehicles">
    <label class="search-field">Search fleet<input name="search" value="<?= View::e($search) ?>" placeholder="Registration, name, type, driver"></label>
    <button type="submit">Search</button><a class="button button-secondary" href="/vehicles">Reset</a>
</form>

<div class="table-toolbar"><label>Status on this page<select data-status-filter="vehicles-table"><option value="">All statuses</option><option value="active">Active</option><option value="inactive">Inactive</option></select></label><span class="filter-count" data-filter-count="vehicles-table" role="status"></span></div>
<div class="table-wrap"><table id="vehicles-table">
    <thead><tr><th>Registration</th><th>Name</th><th>Type</th><th>Driver</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
        <tr data-filter-empty <?php if ($result['items']): ?>hidden<?php endif; ?>><td colspan="6" class="empty-cell">No vehicles found.</td></tr>
    <?php foreach ($result['items'] as $v): ?>
        <tr data-record data-status="<?= $v['is_active'] ? 'active' : 'inactive' ?>">
            <td><?= View::e($v['reg_no']) ?></td>
            <td class="wrap-cell"><?= View::e($v['name']) ?></td>
            <td><?= View::e($v['type']) ?></td>
            <td class="wrap-cell"><?= View::e($v['driver_name'] ?? 'Unassigned') ?></td>
            <td><span class="status-pill <?= $v['is_active'] ? 'tone-moving' : 'tone-stopped' ?>"><?= $v['is_active'] ? 'Active' : 'Inactive' ?></span></td>
            <td><div class="table-actions"><a href="/vehicles/<?= (int) $v['id'] ?>">View</a>
                <?php if (in_array(Auth::role(), ['admin','manager'], true)): ?>
                    <a href="/vehicles/<?= (int) $v['id'] ?>/edit">Edit</a>
                <?php endif; ?>
            </div></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>

<p class="pagination">
    Page <?= $result['page'] ?> of <?= $result['pages'] ?>
    <?php if ($result['page'] > 1): ?>
        <a href="/vehicles?page=<?= $result['page'] - 1 ?>&search=<?= urlencode($search) ?>">Previous</a>
    <?php endif; ?>
    <?php if ($result['page'] < $result['pages']): ?>
        <a href="/vehicles?page=<?= $result['page'] + 1 ?>&search=<?= urlencode($search) ?>">Next</a>
    <?php endif; ?>
</p>
