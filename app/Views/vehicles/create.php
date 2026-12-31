<?php use App\Core\View; ?>
<div class="page-heading"><div><h1>Add vehicle</h1><p>Register a vehicle and configure its speed limit.</p></div><div class="heading-actions"><a class="button button-secondary" href="/vehicles">← Back to Vehicles</a></div></div>

<?php foreach ($errors as $field => $messages): ?>
    <?php foreach ($messages as $message): ?>
        <p class="alert alert-error" role="alert"><?= View::e($field . ': ' . $message) ?></p>
    <?php endforeach; ?>
<?php endforeach; ?>

<form class="form-card" method="post" action="/vehicles/create">
    <input type="hidden" name="_csrf" value="<?= View::e(\App\Core\Csrf::token()) ?>">

    <label for="field-reg_no">Registration Number</label>
    <input id="field-reg_no" name="reg_no" maxlength="30" required value="<?= View::e($old['reg_no'] ?? '') ?>">

    <label for="field-name">Vehicle Name</label>
    <input id="field-name" name="name" maxlength="100" required value="<?= View::e($old['name'] ?? '') ?>">

    <label for="field-type">Type</label>
    <input id="field-type" name="type" maxlength="50" required value="<?= View::e($old['type'] ?? '') ?>">

    <label for="field-driver_id">Assign Driver</label>
    <select id="field-driver_id" name="driver_id">
        <option value="">Unassigned</option>
        <?php foreach ($drivers as $d): ?>
            <option value="<?= (int) $d['id'] ?>"><?= View::e($d['name']) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="field-speed_limit_kmh">Speed Limit (km/h)</label>
    <input id="field-speed_limit_kmh" type="number" name="speed_limit_kmh" min="1" max="300" step="0.01" value="<?= View::e($old['speed_limit_kmh'] ?? '80') ?>" required>

    <label><input type="checkbox" name="is_active" value="1" checked> Active</label>
    <button type="submit">Create Vehicle</button>
</form>
