<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;
use App\Core\View;

$ftSignedIn = Auth::check();
$ftRole = Auth::role();
$ftName = (string) Session::get('user_name', 'Fleet user');
$ftSection = explode('/', $view)[0];
$ftNav = [
    'Operations' => [
        ['dashboard', '/', 'Overview', '◫'],
        ['tracking', '/tracking', 'Live tracking', '⌖'],
        ['trips', '/trips', 'Trip history', '↝'],
        ['geofences', '/geofences', 'Geofences', '◎'],
        ['alerts', '/alerts', 'Alerts', '◈'],
    ],
    'Fleet management' => [
        ['vehicles', '/vehicles', 'Vehicles', '▰'],
        ['drivers', '/drivers', 'Drivers', '♙'],
        ['devices', '/devices', 'GPS devices', '▣'],
    ],
    'Insights' => [['reports', '/reports', 'Reports', '▥']],
];
if ($ftRole === 'admin') {
    $ftNav['Administration'] = [['users', '/users/create', 'Create user', '+']];
}
if ($view === 'dashboard/live-tracking') {
    $ftSection = 'tracking';
}
$ftTitle = 'Sign in';
$ftUnread = null;
if ($ftSignedIn) {
    foreach ($ftNav as $ftGroup) {
        foreach ($ftGroup as $ftItem) {
            if ($ftItem[0] === $ftSection) {
                $ftTitle = $ftItem[2];
            }
        }
    }
    try {
        // The existing unread alert query also powers the overview link.
        $ftUnread = isset($unread) ? (int) $unread : (int) Database::connect()->query(
            'SELECT COUNT(*) FROM alerts WHERE acknowledged_at IS NULL'
        )->fetchColumn();
    } catch (\Throwable $e) {
        $ftUnread = null;
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <title><?= View::e($ftTitle) ?> · FleetTrack</title>
    <script src="/assets/js/theme.js?v=1.1"></script>
    <link rel="stylesheet" href="/assets/css/app.css?v=1.1">
    <script src="/assets/js/interface.js?v=1.1" defer></script>
</head>
<body class="<?= $ftSignedIn ? 'app-shell' : 'auth-shell' ?>">
<a class="skip-link" href="#main-content">Skip to content</a>
<?php if ($ftSignedIn): ?>
    <aside class="sidebar" id="ft-sidebar" aria-label="FleetTrack navigation">
        <a href="/" class="brand"><span class="brand-mark" aria-hidden="true">F<span></span></span><span class="brand-copy">FleetTrack<small>Fleet operations</small></span></a>
        <button type="button" class="icon-button close-navigation" data-close-menu aria-label="Close navigation">×</button>
        <nav class="sidebar-nav" aria-label="Main navigation">
            <?php foreach ($ftNav as $ftLabel => $ftItems): ?>
                <div class="nav-group">
                    <div class="nav-heading"><?= View::e($ftLabel) ?></div>
                    <?php foreach ($ftItems as [$ftKey, $ftHref, $ftText, $ftIcon]): ?>
                        <a class="nav-link<?= $ftSection === $ftKey ? ' is-current' : '' ?>" href="<?= View::e($ftHref) ?>" title="<?= View::e($ftText) ?>" <?= $ftSection === $ftKey ? 'aria-current="page"' : '' ?>>
                            <span class="nav-icon" aria-hidden="true"><?= View::e($ftIcon) ?></span>
                            <span class="nav-text"><?= View::e($ftText) ?></span>
                            <?php if ($ftKey === 'alerts'): ?><span id="nav-alert-badge" class="nav-count" aria-label="Unread alerts"><?= $ftUnread === null ? '—' : $ftUnread ?></span><?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-bottom">
            <div class="account"><span class="avatar" aria-hidden="true"><?= View::e(strtoupper(substr($ftName, 0, 1))) ?></span><div class="account-text"><strong><?= View::e($ftName) ?></strong><small><?= View::e(ucfirst($ftRole ?? 'User')) ?></small></div></div>
            <form method="POST" action="/logout" class="signout">
                <?= Csrf::field() ?>
                <button type="submit" class="nav-link" title="Sign out"><span class="nav-icon" aria-hidden="true">↪</span><span class="nav-text">Sign out</span></button>
            </form>
        </div>
    </aside>
    <div class="sidebar-scrim" data-close-sidebar hidden></div>
    <div class="workspace">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="icon-button menu-button" data-menu-toggle aria-controls="ft-sidebar" aria-expanded="true" aria-label="Toggle navigation" title="Toggle navigation"><span aria-hidden="true">☰</span></button>
                <span class="breadcrumb"><span class="muted">FleetTrack</span><span aria-hidden="true">/</span><strong><?= View::e($ftTitle) ?></strong></span>
            </div>
            <div class="topbar-actions">
                <a class="icon-button topbar-alerts" href="/alerts" aria-label="View alerts" title="View alerts">◈ <span id="topbar-alert-count"><?= $ftUnread === null ? '—' : $ftUnread ?></span></a>
                <button type="button" class="icon-button theme-button" data-theme-toggle aria-label="Switch color theme" title="Switch color theme"><span aria-hidden="true" data-theme-icon>☾</span></button>
                <span class="avatar topbar-avatar" title="<?= View::e($ftName) ?>"><?= View::e(strtoupper(substr($ftName, 0, 1))) ?></span>
            </div>
        </header>
        <main id="main-content" class="page-content page-<?= View::e($ftSection) ?>">
            <?= $content ?>
        </main>
    </div>
<?php else: ?>
    <main id="main-content" class="auth-main">
        <?= $content ?>
    </main>
<?php endif; ?>
</body>
</html>
