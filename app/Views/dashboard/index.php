<?php
use App\Core\Auth;
use App\Core\Session;
use App\Core\View;
?>
<div class="page-heading">
    <div><h1>Fleet overview</h1><p>Welcome, <?= View::e(Session::get('user_name', 'Fleet user')) ?>. Here is your fleet's latest status.</p></div>
    <div class="heading-actions"><button type="button" class="button button-secondary" id="overview-refresh">↻ Refresh</button><a class="button" href="/tracking">Open live tracking <span aria-hidden="true">↗</span></a></div>
</div>
<p class="data-status" id="overview-feedback" role="status">Loading fleet data…</p>
<div class="kpi-grid" aria-label="Fleet summary">
    <?php foreach ([
        ['total', 'Total vehicles', '▰', 'neutral'],
        ['moving', 'Moving', '↗', 'moving'],
        ['idle', 'Idle', 'Ⅱ', 'idle'],
        ['stopped', 'Stopped', '■', 'stopped'],
        ['offline', 'Offline', '⊘', 'offline']
    ] as [$key, $label, $icon, $tone]): ?>
        <div class="kpi-card"><div class="kpi-top"><span><?= View::e($label) ?></span><span class="kpi-icon tone-<?= View::e($tone) ?>" aria-hidden="true"><?= View::e($icon) ?></span></div><strong id="overview-<?= View::e($key) ?>">—</strong></div>
    <?php endforeach; ?>
</div>
<div class="overview-grid">
    <section class="panel">
        <div class="panel-title"><div><h2>Fleet status</h2><p>Current distribution of all registered vehicles.</p></div><a href="/tracking">View fleet →</a></div>
        <div class="distribution">
            <div class="fleet-donut" id="fleet-donut" role="img" aria-label="Fleet status loading"><div><strong id="donut-total">—</strong><span>Vehicles</span></div></div>
            <div class="distribution-legend">
            <?php foreach (['moving'=>'Moving','idle'=>'Idle','stopped'=>'Stopped','offline'=>'Offline'] as $key=>$label): ?>
                <div><span class="status-dot dot-<?= View::e($key) ?>"></span><span><?= View::e($label) ?></span><strong id="legend-<?= View::e($key) ?>">—</strong></div>
            <?php endforeach; ?>
            </div>
        </div>
    </section>
    <section class="panel overview-actions">
        <div class="panel-title"><div><h2>Quick access</h2><p>Go directly to your daily operations.</p></div></div>
        <a class="quick-link" href="/alerts"><span class="quick-icon tone-offline">◈</span><span><strong>Review alerts</strong><small>Unacknowledged fleet events</small></span><span aria-hidden="true">→</span></a>
        <a class="quick-link" href="/trips"><span class="quick-icon tone-moving">↝</span><span><strong>Trip history</strong><small>Review journeys and routes</small></span><span aria-hidden="true">→</span></a>
        <a class="quick-link" href="/reports"><span class="quick-icon tone-neutral">▥</span><span><strong>Reports & analytics</strong><small>Distance, trips and utilization</small></span><span aria-hidden="true">→</span></a>
        <?php if (in_array(Auth::role(), ['admin','manager'], true)): ?><a class="quick-link" href="/vehicles/create"><span class="quick-icon tone-neutral">+</span><span><strong>Add a vehicle</strong><small>Register a vehicle in the fleet</small></span><span aria-hidden="true">→</span></a><?php endif; ?>
    </section>
</div>
<section class="panel fleet-table-panel">
    <div class="panel-title"><div><h2>Latest vehicle activity</h2><p>Up to six vehicles, sorted by most recent GPS update.</p></div><a href="/vehicles">All vehicles →</a></div>
    <div class="table-wrap"><table><thead><tr><th scope="col">Vehicle</th><th scope="col">Driver</th><th scope="col">Status</th><th scope="col">Speed</th><th scope="col">Last GPS update (UTC)</th></tr></thead><tbody id="overview-vehicles"><tr><td colspan="5" class="empty-cell">Loading fleet data…</td></tr></tbody></table></div>
</section>
<script src="/assets/js/fleet-polling.js?v=1.2" defer></script>
<script src="/assets/js/dashboard.js?v=1.2" defer></script>
