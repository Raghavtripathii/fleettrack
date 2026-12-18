<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\View;
?>

<div class="auth-card">
    <h1>FleetTrack</h1>
    <h2>Sign in</h2>

    <?php if (!empty($error)): ?>
        <div class="alert alert-error">
            <?= View::e($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="/login">
        <?= Csrf::field() ?>

        <label for="email">Email</label>
        <input
            type="email"
            id="email"
            name="email"
            value="<?= View::e($email ?? '') ?>"
            required
            maxlength="190"
            autocomplete="username"
        >

        <label for="password">Password</label>
        <input
            type="password"
            id="password"
            name="password"
            required
            autocomplete="current-password"
        >

        <button type="submit">Login</button>
    </form>
</div>
</escape>
