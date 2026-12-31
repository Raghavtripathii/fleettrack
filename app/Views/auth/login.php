<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\View;
?>
<div class="login-layout">
    <section class="login-brand-panel">
        <a href="/" class="brand"><span class="brand-mark" aria-hidden="true">F<span></span></span><span class="brand-copy">FleetTrack</span></a>
        <div class="login-intro">
            <h1>Know where your fleet stands.</h1>
            <p>Manage vehicles, track journeys and respond to fleet alerts in one place.</p>
            <div class="login-graphic" aria-hidden="true">
                <div class="route-road route-one"></div><div class="route-road route-two"></div><div class="route-road route-three"></div>
                <div class="route-pin pin-one"></div><div class="route-pin pin-two"></div><div class="route-pin pin-three"></div>
                <div class="location-card"><span class="location-dot"></span> Live fleet visibility</div>
            </div>
        </div>
        <span class="login-caption">Fleet operations management</span>
    </section>
    <section class="login-form-panel">
        <button type="button" class="icon-button theme-button login-theme" data-theme-toggle aria-label="Switch color theme"><span aria-hidden="true" data-theme-icon>☾</span></button>
        <div class="auth-card">
            <h2>Welcome back</h2>
            <p class="muted">Sign in to your FleetTrack workspace.</p>
            <?php if (!empty($error)): ?><div class="alert alert-error" role="alert"><?= View::e($error) ?></div><?php endif; ?>
            <form method="POST" action="/login">
                <?= Csrf::field() ?>
                <label for="email">Email address</label>
                <input type="email" id="email" name="email" value="<?= View::e($email ?? '') ?>" required maxlength="190" autocomplete="username" placeholder="you@example.com">
                <label for="password">Password</label>
                <div class="password-field">
                    <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Enter your password">
                    <button class="text-button" type="button" data-password-toggle aria-label="Show or hide password" aria-pressed="false">Show</button>
                </div>
                <button class="button login-submit" type="submit">Sign in <span aria-hidden="true">→</span></button>
            </form>
        </div>
    </section>
</div>
