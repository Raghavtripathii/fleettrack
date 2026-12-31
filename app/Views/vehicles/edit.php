<?php use App\Core\View; ?>
<div class="page-heading"><div><h1>Edit vehicle</h1><p>Update the vehicle profile and assignment.</p></div><div class="heading-actions"><a class="button button-secondary" href="/vehicles/<?= (int) $vehicle['id'] ?>">← Back to Vehicle</a></div></div>

<?php foreach ($errors as $field => $messages): ?>
    <?php foreach ($messages as $message): ?>
        <p class="alert alert-error" role="alert"><?= View::e($field . ': ' . $message) ?></p>
    <?php endforeach; ?>
<?php endforeach; ?>

<form class="form-card" method="post" action="/vehicles/<?= (int) $vehicle['id'] ?>/edit">
    <input type="hidden" name="_csrf" value="<?= View::e(\App\Core\Csrf::token()) ?>">

    <label for="field-reg_no">Registration Number</label>
    <input id="field-reg_no" name="reg_no" required maxlength="30" value="<?= View::e($vehicle['reg_no']) ?>">

    <label for="field-name">Name</label>
    <input id="field-name" name="name" required maxlength="100" value="<?= View::e($vehicle['name']) ?>">

    <label for="field-type">Type</label>
    <input id="field-type" name="type" required maxlength="50" value="<?= View::e($vehicle['type']) ?>">

    <label for="field-driver_id">Driver</label>
    <select id="field-driver_id" name="driver_id">
        <option value="">Unassigned</option>
        <?php foreach ($drivers as $d): ?>
            <option value="<?= (int) $d['id'] ?>" <?= (string) $vehicle['driver_id'] === (string) $d['id'] ? 'selected' : '' ?>>
                <?= View::e($d['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="field-speed_limit_kmh">Speed Limit (km/h)</label>
    <input id="field-speed_limit_kmh" type="number" name="speed_limit_kmh" min="1" max="300" step="0.01" required value="<?= View::e($vehicle['speed_limit_kmh']) ?>">

    <label><input type="checkbox" name="is_active" value="1" <?= $vehicle['is_active'] ? 'checked' : '' ?>> Active</label>
    <button>Save Changes</button>
</form>
