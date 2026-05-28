<?php
declare(strict_types=1);

namespace Olh\Portal\Controllers;

use Olh\Portal\Auth;
use Olh\Portal\Csrf;
use Olh\Portal\Validator;

final class AuthController
{
    public function showLogin(): void {
        if (Auth::isLoggedIn()) {
            \redirect('/');
        }
        \render('auth/login', [
            'title'  => 'Sign in — OLH Portal',
            'errors' => $_SESSION['_errors'] ?? [],
        ], 'auth');
        unset($_SESSION['_errors']);
    }

    public function doLogin(): void {
        Csrf::check();

        $v = (new Validator($_POST))
            ->required('email', 'Email')
            ->email('email')
            ->required('password', 'Password')
            ->minLen('password', 1, 'Password');

        if (!$v->passes()) {
            \old_flash(['email' => $_POST['email'] ?? '']);
            $_SESSION['_errors'] = $v->errors;
            \flash_set('error', 'Please correct the errors below.');
            \redirect('/login');
        }

        $email    = (string)$v->value('email');
        $password = (string)($_POST['password'] ?? '');
        $ip       = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');

        if (!Auth::attemptLogin($email, $password, $ip)) {
            \old_flash(['email' => $email]);
            \flash_set('error', 'Those credentials don\'t match. Please try again.');
            \redirect('/login');
        }

        \old_clear();
        \flash_set('success', 'Signed in.');
        \redirect('/');
    }

    public function logout(): void {
        Csrf::check();
        Auth::logout();
        \flash_set('info', 'Signed out.');
        \redirect('/login');
    }
}
