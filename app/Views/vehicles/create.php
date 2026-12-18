<?php use App\Core\View; ?>
<h1>Create Vehicle</h1>
<p><a href="/vehicles">Back to Vehicles</a></p>

<?php foreach ($errors as $field => $messages): ?>
    <?php foreach ($messages as $message): ?>
        <p class="error"><?= View::e($field . ': ' . $message) ?></p>
    <?php endforeach; ?>
<?php endforeach; ?>

<form method="post" action="/vehicles/create">
    <input type="hidden" name="_csrf" value="<?= View::e(\App\Core\Csrf::token()) ?>">

    <label>Registration Number</label>
    <input name="reg_no" maxlength="30" required value="<?= View::e($old['reg_no'] ?? '') ?>">

    <label>Vehicle Name</label>
    <input name="name" maxlength="100" required value="<?= View::e($old['name'] ?? '') ?>">

    <label>Type</label>
    <input name="type" maxlength="50" required value="<?= View::e($old['type'] ?? '') ?>">

    <label>Assign Driver</label>
    <select name="driver_id">
        <option value="">Unassigned</option>
        <?php foreach ($drivers as $d): ?>
            <option value="<?= (int) $d['id'] ?>"><?= View::e($d['name']) ?></option>
        <?php endforeach; ?>
    </select>

    <label>Speed Limit (km/h)</label>
    <input type="number" name="speed_limit_kmh" min="1" max="300" step="0.01" value="<?= View::e($old['speed_limit_kmh'] ?? '80') ?>" required>

    <label><input type="checkbox" name="is_active" value="1" checked> Active</label>
    <button type="submit">Create Vehicle</button>
</form>
