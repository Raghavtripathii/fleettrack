<?php use App\Core\View; ?>
<h1>Register GPS Device</h1>
<p><a href="/devices">Back to Devices</a></p>

<?php foreach ($errors as $field => $messages): ?>
    <?php foreach ($messages as $message): ?>
        <p class="error"><?= View::e($field . ': ' . $message) ?></p>
    <?php endforeach; ?>
<?php endforeach; ?>

<form method="post" action="/devices/create">
    <input type="hidden" name="_csrf" value="<?= View::e(\App\Core\Csrf::token()) ?>">

    <label>IMEI</label>
    <input name="imei" maxlength="30" required value="<?= View::e($old['imei'] ?? '') ?>">

    <label>Assign Vehicle</label>
    <select name="vehicle_id">
        <option value="">Unassigned</option>
        <?php foreach ($vehicles as $v): ?>
            <option value="<?= (int) $v['id'] ?>"><?= View::e($v['reg_no'] . ' — ' . $v['name']) ?></option>
        <?php endforeach; ?>
    </select>

    <button>Register Device</button>
</form>
