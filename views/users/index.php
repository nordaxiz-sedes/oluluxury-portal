<?php
/** @var array $users */
use Olh\Portal\Auth;
use Olh\Portal\Csrf;
$errors = $_SESSION['_errors'] ?? [];
unset($_SESSION['_errors']);
$me = Auth::user();
?>
<div class="page-header">
    <h1 class="page-title">Users</h1>
    <p class="page-sub">Manage portal accounts. Owners can manage users and content; editors can only manage content.</p>
</div>

<div class="card">
    <h2 class="card-title">Existing accounts</h2>
    <table class="table">
        <thead>
            <tr><th>Name</th><th>Email</th><th>Role</th><th>Active</th><th>Last login</th><th></th></tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e((string)$u['name']) ?><?= ((int)$u['id'] === (int)$me['id']) ? ' <span class="muted small">(you)</span>' : '' ?></td>
                    <td><?= e((string)$u['email']) ?></td>
                    <td><?= e((string)$u['role']) ?></td>
                    <td><?= ((int)$u['is_active']) ? 'Yes' : 'No' ?></td>
                    <td><?= e((string)($u['last_login_at'] ?? '—')) ?></td>
                    <td>
                        <details>
                            <summary class="btn btn-secondary btn-sm">Edit</summary>
                            <form method="post" action="<?= e(url('/users/update')) ?>" class="mini-form">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="id" value="<?= e((string)$u['id']) ?>">
                                <label class="label">Name</label>
                                <input type="text" name="name" class="input" value="<?= e((string)$u['name']) ?>" maxlength="120" placeholder="Full name" required>
                                <label class="label">Role</label>
                                <select name="role" class="select">
                                    <option value="editor" <?= $u['role'] === 'editor' ? 'selected' : '' ?>>Editor</option>
                                    <option value="owner"  <?= $u['role'] === 'owner'  ? 'selected' : '' ?>>Owner</option>
                                </select>
                                <label class="checkbox"><input type="checkbox" name="is_active" value="1" <?= ((int)$u['is_active']) ? 'checked' : '' ?>> Active</label>
                                <label class="label">Reset password (optional)</label>
                                <div class="password-field">
                                    <input type="password" name="new_password" class="input" minlength="10" placeholder="Leave blank to keep current password">
                                    <button type="button" class="password-toggle" data-password-toggle aria-label="Show password">
                                        <span class="password-toggle-icon" aria-hidden="true">&#128065;</span>
                                    </button>
                                </div>
                                <div class="mini-form-actions">
                                    <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                </div>
                            </form>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="card mt-24">
    <h2 class="card-title">Invite a new user</h2>
    <form method="post" action="<?= e(url('/users/create')) ?>" class="block-form">
        <?= Csrf::field() ?>
        <div class="grid grid-2">
            <div class="field">
                <label class="label">Name<span class="req">*</span></label>
                <input type="text" name="name" class="input <?= !empty($errors['name']) ? 'is-error' : '' ?>" value="<?= e(old('name')) ?>" maxlength="120" placeholder="Full name" required>
                <?php if (!empty($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label class="label">Email<span class="req">*</span></label>
                <input type="email" name="email" class="input <?= !empty($errors['email']) ? 'is-error' : '' ?>" value="<?= e(old('email')) ?>" placeholder="user@example.com" required>
                <?php if (!empty($errors['email'])): ?><p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label class="label">Role</label>
                <select name="role" class="select">
                    <option value="editor">Editor</option>
                    <option value="owner">Owner</option>
                </select>
            </div>
            <div class="field">
                <label class="label">Initial password<span class="req">*</span></label>
                <div class="password-field">
                    <input type="password" name="password" class="input <?= !empty($errors['password']) ? 'is-error' : '' ?>" minlength="10" placeholder="At least 10 characters" required>
                    <button type="button" class="password-toggle" data-password-toggle aria-label="Show password">
                        <span class="password-toggle-icon" aria-hidden="true">&#128065;</span>
                    </button>
                </div>
                <?php if (!empty($errors['password'])): ?><p class="field-error"><?= e($errors['password']) ?></p><?php endif; ?>
                <p class="field-help">At least 10 characters. User should rotate on first login.</p>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Create user</button>
        </div>
    </form>
</div>
