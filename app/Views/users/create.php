<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\View;

$old = $old ?? [];
$errors = $errors ?? [];
?>

<div class="page-heading"><div><h1>Create user</h1><p>Add a workspace user with the appropriate role.</p></div></div>

<?php if (!empty($success)): ?>
    <div class="alert alert-success"><?= View::e($success) ?></div>
<?php endif; ?>

<?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error">
        <?= View::e(implode(' ', $errors['general'])) ?>
    </div>
<?php endif; ?>

<form class="form-card" method="POST" action="/users/create">
    <?= Csrf::field() ?>

    <label for="name">Full Name</label>
    <input id="name" name="name" required maxlength="100"
           value="<?= View::e($old['name'] ?? '') ?>">
    <?php if (!empty($errors['name'])): ?>
        <p class="alert alert-error" role="alert"><?= View::e(implode(' ', $errors['name'])) ?></p>
    <?php endif; ?>

    <label for="email">Email</label>
    <input id="email" name="email" type="email" required maxlength="190"
           value="<?= View::e($old['email'] ?? '') ?>">
    <?php if (!empty($errors['email'])): ?>
        <p class="alert alert-error" role="alert"><?= View::e(implode(' ', $errors['email'])) ?></p>
    <?php endif; ?>

    <label for="password">Temporary Password (12 or more characters, maximum 72 bytes)</label>
    <input id="password" name="password" type="password" required minlength="12" autocomplete="new-password">
    <?php if (!empty($errors['password'])): ?>
        <p class="alert alert-error" role="alert"><?= View::e(implode(' ', $errors['password'])) ?></p>
    <?php endif; ?>

    <label for="role">Role</label>
    <select id="role" name="role" required>
        <?php foreach (['admin', 'manager', 'viewer'] as $role): ?>
            <option value="<?= View::e($role) ?>"
                <?= ($old['role'] ?? 'viewer') === $role ? 'selected' : '' ?>>
                <?= View::e(ucfirst($role)) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit">Create User</button>
</form>
