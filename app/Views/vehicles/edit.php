<?php use App\Core\View; ?>
<h1>Edit Vehicle</h1>
<p><a href="/vehicles/<?= (int) $vehicle['id'] ?>">Back to Vehicle</a></p>

<?php foreach ($errors as $field => $messages): ?>
    <?php foreach ($messages as $message): ?>
        <p class="error"><?= View::e($field . ': ' . $message) ?></p>
    <?php endforeach; ?>
<?php endforeach; ?>

<form method="post" action="/vehicles/<?= (int) $vehicle['id'] ?>/edit">
    <input type="hidden" name="_csrf" value="<?= View::e(\App\Core\Csrf::token()) ?>">

    <label>Registration Number</label>
    <input name="reg_no" required maxlength="30" value="<?= View::e($vehicle['reg_no']) ?>">

    <label>Name</label>
    <input name="name" required maxlength="100" value="<?= View::e($vehicle['name']) ?>">

    <label>Type</label>
    <input name="type" required maxlength="50" value="<?= View::e($vehicle['type']) ?>">

    <label>Driver</label>
    <select name="driver_id">
        <option value="">Unassigned</option>
        <?php foreach ($drivers as $d): ?>
            <option value="<?= (int) $d['id'] ?>" <?= (string) $vehicle['driver_id'] === (string) $d['id'] ? 'selected' : '' ?>>
                <?= View::e($d['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Speed Limit (km/h)</label>
    <input type="number" name="speed_limit_kmh" min="1" max="300" step="0.01" required value="<?= View::e($vehicle['speed_limit_kmh']) ?>">

    <label><input type="checkbox" name="is_active" value="1" <?= $vehicle['is_active'] ? 'checked' : '' ?>> Active</label>
    <button>Save Changes</button>
</form>
