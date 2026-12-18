<?php use App\Core\View; ?>
<h1>Edit Driver</h1>
<p><a href="/drivers">Back to Drivers</a></p>

<?php foreach ($errors as $field => $messages): ?>
    <?php foreach ($messages as $message): ?>
        <p class="error"><?= View::e($field . ': ' . $message) ?></p>
    <?php endforeach; ?>
<?php endforeach; ?>

<form method="post" action="/drivers/<?= (int) $driver['id'] ?>/edit">
    <input type="hidden" name="_csrf" value="<?= View::e(\App\Core\Csrf::token()) ?>">
    <label>Name</label>
    <input name="name" maxlength="100" required value="<?= View::e($driver['name']) ?>">
    <label>Phone</label>
    <input name="phone" maxlength="30" value="<?= View::e($driver['phone'] ?? '') ?>">
    <label>License Number</label>
    <input name="license_no" maxlength="100" value="<?= View::e($driver['license_no'] ?? '') ?>">
    <label><input type="checkbox" name="is_active" value="1" <?= $driver['is_active'] ? 'checked' : '' ?>> Active</label>
    <button>Save Driver</button>
</form>
