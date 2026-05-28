<?php
/** @var array $errors */
use Olh\Portal\Csrf;
?>
<h1 class="auth-title">Sign in</h1>
<p class="auth-sub">Use your portal credentials to continue.</p>

<form method="post" action="<?= e(url('/login')) ?>" class="auth-form" novalidate>
    <?= Csrf::field() ?>

    <div class="field">
        <label for="email" class="label">Email address</label>
        <input
            type="email"
            id="email"
            name="email"
            class="input <?= !empty($errors['email']) ? 'is-error' : '' ?>"
            value="<?= e(old('email')) ?>"
            placeholder="you@example.com"
            autocomplete="username"
            autofocus
            required>
        <?php if (!empty($errors['email'])): ?>
            <p class="field-error"><?= e($errors['email']) ?></p>
        <?php endif; ?>
    </div>

    <div class="field">
        <label for="password" class="label">Password</label>
        <div class="password-field">
            <input
                type="password"
                id="password"
                name="password"
                class="input <?= !empty($errors['password']) ? 'is-error' : '' ?>"
                placeholder="Enter your password"
                autocomplete="current-password"
                required>
            <button type="button" class="password-toggle" data-password-toggle aria-label="Show password">
                <span class="password-toggle-icon" aria-hidden="true">&#128065;</span>
            </button>
        </div>
        <?php if (!empty($errors['password'])): ?>
            <p class="field-error"><?= e($errors['password']) ?></p>
        <?php endif; ?>
    </div>

    <button type="submit" class="btn btn-primary w-100">Sign in</button>
</form>
