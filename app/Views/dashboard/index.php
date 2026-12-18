<?php
declare(strict_types=1);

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

<form method="POST" action="/logout">
    <?= Csrf::field() ?>
    <button type="submit">Logout</button>
</form>
