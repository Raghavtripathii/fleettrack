
<?php use App\Core\View; ?>
<?php use App\Core\Csrf; ?>

<h1>Device Details</h1>

<p><a href="/devices">Back to Devices</a></p>

<p><strong>IMEI:</strong> <?= View::e($device['imei']) ?></p>
<p><strong>Vehicle:</strong> <?= View::e($device['vehicle_reg'] ?? 'Unassigned') ?></p>
<p><strong>Key Prefix:</strong> <?= View::e($device['key_prefix']) ?></p>
<p><strong>Status:</strong> <?= $device['is_active'] ? 'Active' : 'Inactive' ?></p>
<p><strong>Last Seen:</strong> <?= View::e($device['last_seen_at'] ?? 'Never') ?></p>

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
            onclick="navigator.clipboard.writeText(document.getElementById('apiKey').value)"
        >
            Copy API Key
        </button>
    </div>

<?php else: ?>

    <p>
        The full API key is not stored or displayed again.
        If lost, generate a replacement using API key rotation.
    </p>

    <form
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
