<?php use App\Core\View; ?>
<div class="page-heading"><div><h1>Edit driver</h1><p>Update the driver profile.</p></div><div class="heading-actions"><a class="button button-secondary" href="/drivers">← Back to Drivers</a></div></div>

<?php foreach ($errors as $field => $messages): ?>
    <?php foreach ($messages as $message): ?>
        <p class="alert alert-error" role="alert"><?= View::e($field . ': ' . $message) ?></p>
    <?php endforeach; ?>
<?php endforeach; ?>

<form class="form-card" method="post" action="/drivers/<?= (int) $driver['id'] ?>/edit">
    <input type="hidden" name="_csrf" value="<?= View::e(\App\Core\Csrf::token()) ?>">
    <label for="field-name">Name</label>
    <input id="field-name" name="name" maxlength="100" required value="<?= View::e($driver['name']) ?>">
    <label for="field-phone">Phone</label>
    <input id="field-phone" name="phone" maxlength="30" value="<?= View::e($driver['phone'] ?? '') ?>">
    <label for="field-license_no">License Number</label>
    <input id="field-license_no" name="license_no" maxlength="100" value="<?= View::e($driver['license_no'] ?? '') ?>">
    <label><input type="checkbox" name="is_active" value="1" <?= $driver['is_active'] ? 'checked' : '' ?>> Active</label>
    <button>Save Driver</button>
</form>
