<?php use App\Core\View; ?>
<div class="page-heading"><div><h1>Register GPS device</h1><p>Create a device and optionally assign it to a vehicle.</p></div><div class="heading-actions"><a class="button button-secondary" href="/devices">← Back to Devices</a></div></div>

<?php foreach ($errors as $field => $messages): ?>
    <?php foreach ($messages as $message): ?>
        <p class="alert alert-error" role="alert"><?= View::e($field . ': ' . $message) ?></p>
    <?php endforeach; ?>
<?php endforeach; ?>

<form class="form-card" method="post" action="/devices/create">
    <input type="hidden" name="_csrf" value="<?= View::e(\App\Core\Csrf::token()) ?>">

    <label for="field-imei">IMEI</label>
    <input id="field-imei" name="imei" maxlength="30" required value="<?= View::e($old['imei'] ?? '') ?>">

    <label for="field-vehicle_id">Assign Vehicle</label>
    <select id="field-vehicle_id" name="vehicle_id">
        <option value="">Unassigned</option>
        <?php foreach ($vehicles as $v): ?>
            <option value="<?= (int) $v['id'] ?>"><?= View::e($v['reg_no'] . ' — ' . $v['name']) ?></option>
        <?php endforeach; ?>
    </select>

    <button>Register Device</button>
</form>
