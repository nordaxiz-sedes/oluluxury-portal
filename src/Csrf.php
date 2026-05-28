<?php
declare(strict_types=1);

namespace Olh\Portal;

use RuntimeException;

final class Csrf
{
    public static function token(): string {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function field(): string {
        return '<input type="hidden" name="_csrf" value="' . \e(self::token()) . '">';
    }

    public static function check(): void {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'GET' || $method === 'HEAD' || $method === 'OPTIONS') {
            return;
        }
        $supplied = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $expected = $_SESSION['_csrf'] ?? '';
        if (!is_string($supplied) || $expected === '' || !hash_equals($expected, (string)$supplied)) {
            http_response_code(419);
            throw new RuntimeException('CSRF token mismatch.');
        }
    }
}
