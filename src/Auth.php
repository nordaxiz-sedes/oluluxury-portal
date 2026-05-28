<?php
declare(strict_types=1);

namespace Olh\Portal;

final class Auth
{
    /** Require an authenticated user; redirect to login if missing or stale. */
    public static function requireUser(): array {
        self::enforceTimeouts();
        if (empty($_SESSION['user'])) {
            \flash_set('info', 'Please sign in to continue.');
            \redirect('/login');
        }
        return $_SESSION['user'];
    }

    public static function requireRole(string $role): array {
        $user = self::requireUser();
        if ($user['role'] !== $role && $user['role'] !== 'owner') {
            http_response_code(403);
            echo '<h1>403 — Forbidden</h1>';
            exit;
        }
        return $user;
    }

    public static function user(): ?array {
        return $_SESSION['user'] ?? null;
    }

    public static function isLoggedIn(): bool {
        return !empty($_SESSION['user']);
    }

    /**
     * Verify credentials and, on success, populate the session.
     * Returns true on success, false on any failure (including throttle).
     */
    public static function attemptLogin(string $email, string $password, string $ip): bool {
        $email = strtolower(trim($email));

        if (self::isThrottled($email, $ip)) {
            self::recordAttempt($email, $ip, false);
            \flash_set('error', 'Too many failed attempts. Please try again later.');
            return false;
        }

        $row = Db::one('SELECT id, email, password_hash, name, role, is_active FROM users WHERE email = :e LIMIT 1', ['e' => $email]);
        if ($row === null || (int)$row['is_active'] !== 1 || !password_verify($password, (string)$row['password_hash'])) {
            self::recordAttempt($email, $ip, false);
            return false;
        }

        // Successful login
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'    => (int)$row['id'],
            'email' => (string)$row['email'],
            'name'  => (string)$row['name'],
            'role'  => (string)$row['role'],
        ];
        $_SESSION['_login_at']    = time();
        $_SESSION['_last_seen']   = time();

        Db::run('UPDATE users SET last_login_at = NOW() WHERE id = :id', ['id' => (int)$row['id']]);
        self::recordAttempt($email, $ip, true);
        Audit::log('user.login', 'users', (int)$row['id']);
        return true;
    }

    public static function logout(): void {
        if (!empty($_SESSION['user'])) {
            Audit::log('user.logout', 'users', (int)$_SESSION['user']['id']);
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool)$params['secure'], (bool)$params['httponly']);
        }
        session_destroy();
    }

    private static function enforceTimeouts(): void {
        if (empty($_SESSION['user'])) return;
        $idleMins = (int)\env('SESSION_IDLE_MINUTES', '60');
        $absHours = (int)\env('SESSION_ABSOLUTE_HOURS', '12');
        $now      = time();
        $lastSeen = (int)($_SESSION['_last_seen'] ?? $now);
        $loginAt  = (int)($_SESSION['_login_at']  ?? $now);

        if ($idleMins > 0 && ($now - $lastSeen) > $idleMins * 60) {
            self::logout();
            \flash_set('info', 'Session expired due to inactivity. Please sign in again.');
            \redirect('/login');
        }
        if ($absHours > 0 && ($now - $loginAt) > $absHours * 3600) {
            self::logout();
            \flash_set('info', 'Session expired. Please sign in again.');
            \redirect('/login');
        }
        $_SESSION['_last_seen'] = $now;
    }

    private static function isThrottled(string $email, string $ip): bool {
        $window = (int)\env('LOGIN_WINDOW_MINUTES', '15');
        $maxE   = (int)\env('LOGIN_MAX_PER_EMAIL', '5');
        $maxI   = (int)\env('LOGIN_MAX_PER_IP', '20');

        $sinceClause = 'attempted_at > (NOW() - INTERVAL :win MINUTE)';

        $rowE = Db::one(
            "SELECT COUNT(*) AS c FROM login_attempts WHERE email = :e AND success = 0 AND $sinceClause",
            ['e' => $email, 'win' => $window]
        );
        if ($rowE !== null && (int)$rowE['c'] >= $maxE) return true;

        $rowI = Db::one(
            "SELECT COUNT(*) AS c FROM login_attempts WHERE ip = :ip AND success = 0 AND $sinceClause",
            ['ip' => $ip, 'win' => $window]
        );
        if ($rowI !== null && (int)$rowI['c'] >= $maxI) return true;

        return false;
    }

    private static function recordAttempt(string $email, string $ip, bool $success): void {
        Db::run(
            'INSERT INTO login_attempts (email, ip, success) VALUES (:e, :ip, :s)',
            ['e' => $email, 'ip' => $ip, 's' => $success ? 1 : 0]
        );
    }
}
