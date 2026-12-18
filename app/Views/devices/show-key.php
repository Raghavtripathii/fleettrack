<?php use App\Core\View; ?>
<h1>Device Details</h1>
<p><a href="/devices">Back to Devices</a></p>

<p><strong>IMEI:</strong> <?= View::e($device['imei']) ?></p>
<p><strong>Vehicle:</strong> <?= View::e($device['vehicle_reg'] ?? 'Unassigned') ?></p>
<p><strong>Key Prefix:</strong> <?= View::e($device['key_prefix']) ?></p>
<p><strong>Status:</strong> <?= $device['is_active'] ? 'Active' : 'Inactive' ?></p>
<p><strong>Last Seen:</strong> <?= View::e($device['last_seen_at'] ?? 'Never') ?></p>

<?php if ($apiKey !== null): ?>
    <div class="alert alert-success">
        <h2>Device API Key — Copy it now</h2>
        <p>This secret is shown only once. It cannot be retrieved later.</p>
        <input id="apiKey" readonly value="<?= View::e($apiKey) ?>">
        <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('apiKey').value)">
            Copy API Key
        </button>
    </div>
<?php else: ?>
    <p>The full API key is not stored or displayed again. If lost, register a replacement device key through a future key-rotation workflow.</p>
<?php endif; ?>
