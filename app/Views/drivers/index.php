<?php use App\Core\Auth; use App\Core\View; ?>
<h1>Drivers</h1>
<p><a href="/">Dashboard</a> | <a href="/drivers/create">Add Driver</a></p>

<table>
    <thead><tr><th>Name</th><th>Phone</th><th>License</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($drivers as $d): ?>
        <tr>
            <td><?= View::e($d['name']) ?></td>
            <td><?= View::e($d['phone'] ?? '') ?></td>
            <td><?= View::e($d['license_no'] ?? '') ?></td>
            <td><?= $d['is_active'] ? 'Active' : 'Inactive' ?></td>
            <td><?php if (in_array(Auth::role(), ['admin','manager'], true)): ?>
                <a href="/drivers/<?= (int) $d['id'] ?>/edit">Edit</a>
            <?php else: ?>View only<?php endif; ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
