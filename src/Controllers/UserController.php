<?php
declare(strict_types=1);

namespace Olh\Portal\Controllers;

use Olh\Portal\Audit;
use Olh\Portal\Auth;
use Olh\Portal\Csrf;
use Olh\Portal\Repository\UserRepo;
use Olh\Portal\Validator;

final class UserController
{
    public function index(): void {
        Auth::requireRole('owner');
        \render('users/index', [
            'title' => 'Users',
            'users' => UserRepo::all(),
        ]);
    }

    public function create(): void {
        Auth::requireRole('owner');
        Csrf::check();
        $v = (new Validator($_POST))
            ->required('email', 'Email')->email('email')
            ->required('name', 'Name')->maxLen('name', 120, 'Name')
            ->required('password', 'Password')->minLen('password', 10, 'Password');

        if (!$v->passes()) {
            $_SESSION['_errors'] = $v->errors;
            \old_flash($_POST);
            \flash_set('error', 'Please fix the errors below.');
            \redirect('/users');
        }
        $role = ($_POST['role'] ?? 'editor') === 'owner' ? 'owner' : 'editor';
        $email = (string)$v->value('email');
        if (UserRepo::findByEmail($email) !== null) {
            \flash_set('error', 'A user with that email already exists.');
            \redirect('/users');
        }
        $hash = password_hash((string)$_POST['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        $id = UserRepo::create($email, (string)$v->value('name'), $hash, $role);
        Audit::log('user.create', 'users', $id, ['email' => $email, 'role' => $role]);
        \flash_set('success', 'User created.');
        \redirect('/users');
    }

    public function update(): void {
        Auth::requireRole('owner');
        Csrf::check();
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) { \flash_set('error', 'Invalid user.'); \redirect('/users'); }
        $name = trim((string)($_POST['name'] ?? ''));
        $role = ($_POST['role'] ?? 'editor') === 'owner' ? 'owner' : 'editor';
        $active = !empty($_POST['is_active']);
        if ($name === '') { \flash_set('error', 'Name required.'); \redirect('/users'); }

        // Don't allow demoting yourself or deactivating yourself
        $me = Auth::user();
        if ($me && (int)$me['id'] === $id) {
            $role = 'owner';
            $active = true;
        }

        UserRepo::update($id, $name, $role, $active);
        if (!empty($_POST['new_password'])) {
            $pw = (string)$_POST['new_password'];
            if (strlen($pw) < 10) {
                \flash_set('error', 'Password must be at least 10 characters.');
                \redirect('/users');
            }
            UserRepo::setPassword($id, password_hash($pw, PASSWORD_BCRYPT, ['cost' => 12]));
            Audit::log('user.password_reset', 'users', $id);
        }
        Audit::log('user.update', 'users', $id, ['role' => $role, 'active' => $active]);
        \flash_set('success', 'User updated.');
        \redirect('/users');
    }
}
