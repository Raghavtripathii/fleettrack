<?php
use App\Core\Auth;
use App\Core\View;
?>
<h1>Vehicles</h1>
<p><a href="/">Dashboard</a> | <a href="/vehicles/create">Add Vehicle</a></p>

<form method="get" action="/vehicles">
    <label>Search</label>
    <input name="search" value="<?= View::e($search) ?>" placeholder="Registration, name, type, driver">
    <button>Search</button>
</form>

<table>
    <thead><tr><th>Registration</th><th>Name</th><th>Type</th><th>Driver</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($result['items'] as $v): ?>
        <tr>
            <td><?= View::e($v['reg_no']) ?></td>
            <td><?= View::e($v['name']) ?></td>
            <td><?= View::e($v['type']) ?></td>
            <td><?= View::e($v['driver_name'] ?? 'Unassigned') ?></td>
            <td><?= $v['is_active'] ? 'Active' : 'Inactive' ?></td>
            <td><a href="/vehicles/<?= (int) $v['id'] ?>">View</a> |
                <?php if (in_array(Auth::role(), ['admin','manager'], true)): ?>
                    <a href="/vehicles/<?= (int) $v['id'] ?>/edit">Edit</a>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<p>
    Page <?= $result['page'] ?> of <?= $result['pages'] ?> |
    <?php if ($result['page'] > 1): ?>
        <a href="/vehicles?page=<?= $result['page'] - 1 ?>&search=<?= urlencode($search) ?>">Previous</a>
    <?php endif; ?>
    <?php if ($result['page'] < $result['pages']): ?>
        <a href="/vehicles?page=<?= $result['page'] + 1 ?>&search=<?= urlencode($search) ?>">Next</a>
    <?php endif; ?>
</p>
