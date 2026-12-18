<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
?>
<h1>FleetTrack Dashboard</h1>

<p>Welcome, <?= View::e(Auth::user()['name'] ?? 'User') ?>!</p>

<p>
    Your role:
    <strong><?= View::e(Auth::role() ?? 'unknown') ?></strong>
</p>

<?php if (Auth::role() === 'admin'): ?>
    <p><a href="/users/create">Create a User</a></p>
<?php endif; ?>

<hr>

<h2>Fleet Management</h2>

<ul>
    <li><a href="/vehicles">Manage Vehicles</a></li>
    <li><a href="/drivers">Manage Drivers</a></li>
    <li><a href="/devices">Manage GPS Devices</a></li>
</ul>

<hr>

<form method="POST" action="/logout">
    <?= Csrf::field() ?>
    <button type="submit">Logout</button>
</form>
