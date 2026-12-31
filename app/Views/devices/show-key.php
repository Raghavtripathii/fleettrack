
<?php use App\Core\View; ?>
<?php use App\Core\Csrf; use App\Core\Auth; ?>

<div class="page-heading"><div><h1>Device Details</h1><p>Device information and API key management.</p></div><div class="heading-actions"><a class="button button-secondary" href="/devices">← Back to Devices</a></div></div>

<section class="detail-card"><dl class="detail-grid"><div><dt>IMEI</dt><dd><?= View::e($device['imei']) ?></dd></div><div><dt>Vehicle</dt><dd><?= View::e($device['vehicle_reg'] ?? 'Unassigned') ?></dd></div><div><dt>Key Prefix</dt><dd><?= View::e($device['key_prefix']) ?></dd></div><div><dt>Status</dt><dd><?= $device['is_active'] ? 'Active' : 'Inactive' ?></dd></div><div><dt>Last Seen</dt><dd><?= View::e($device['last_seen_at'] ?? 'Never') ?></dd></div></dl></section>

<?php if ($apiKey !== null): ?>

    <div class="alert alert-success">
        <h2>Device API Key - Copy it now</h2>

        <p>
            This secret is shown only once.
            It cannot be retrieved later.
        </p>

        <input
            id="apiKey"
            readonly
            value="<?= View::e($apiKey) ?>"
        >

        <button
            type="button"
            data-copy-key
        >
            Copy API Key
        </button><p id="key-feedback" role="status"></p>
    </div>

<?php else: ?>

    <p>
        The full API key is not stored or displayed again.
        If lost, generate a replacement using API key rotation.
    </p>

    <?php if (in_array(Auth::role(), ['admin','manager'], true) && $device['is_active']): ?>
    <form class="form-card"
        method="post"
        action="/devices/<?= (int) $device['id'] ?>/rotate-key"
        onsubmit="return confirm('Rotate this device API key? The old key will stop working immediately.');"
    >
        <input
            type="hidden"
            name="_csrf"
            value="<?= View::e(Csrf::token()) ?>"
        >

        <button type="submit">
            Rotate API Key
        </button>
    </form>
    <?php endif; ?>

<?php endif; ?>
