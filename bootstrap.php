<?php
declare(strict_types=1);

/**
 * OLH Portal — bootstrap
 * Loaded by index.php on every request and by CLI scripts in bin/.
 */

if (defined('OLH_PORTAL_BOOTED')) {
    return;
}
define('OLH_PORTAL_BOOTED', true);

define('PORTAL_ROOT', __DIR__);
define('PORTAL_SRC', PORTAL_ROOT . DIRECTORY_SEPARATOR . 'src');
define('PORTAL_VIEWS', PORTAL_ROOT . DIRECTORY_SEPARATOR . 'views');
define('PORTAL_STORAGE', PORTAL_ROOT . DIRECTORY_SEPARATOR . 'storage');

// --- env loader -----------------------------------------------------------
function olh_load_env(string $path): void {
    if (!is_file($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v);
        if (preg_match('/^"(.*)"$/s', $v, $m)) $v = $m[1];
        elseif (preg_match("/^'(.*)'$/s", $v, $m)) $v = $m[1];
        if ($k === '') continue;
        $_ENV[$k] = $v;
        putenv("$k=$v");
    }
}

function env(string $key, string $default = ''): string {
    if (array_key_exists($key, $_ENV)) return (string)$_ENV[$key];
    $v = getenv($key);
    return $v === false ? $default : (string)$v;
}

/**
 * URL path that prefixes every portal route.
 *
 * - Local dev: APP_URL=http://localhost/olhm/oluluxury/portal → returns "/olhm/oluluxury/portal"
 * - Subdomain prod: APP_URL=https://portal.example.com → returns ""
 *
 * Falls back to dirname($_SERVER['SCRIPT_NAME']) if APP_URL is unset.
 */
function olh_base_path(): string {
    static $cache = null;
    if ($cache !== null) return $cache;
    $url = $_ENV['APP_URL'] ?? getenv('APP_URL') ?: '';
    if ($url !== '') {
        $p = parse_url($url, PHP_URL_PATH);
        $cache = $p === null ? '' : rtrim((string)$p, '/');
        return $cache;
    }
    $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $cache = rtrim(str_replace('\\', '/', dirname($script)), '/');
    if ($cache === '.' || $cache === '/') $cache = '';
    return $cache;
}

olh_load_env(PORTAL_ROOT . DIRECTORY_SEPARATOR . '.env');

// --- required-extension check --------------------------------------------
// This portal MUST NOT require global XAMPP php.ini changes — the host's other
// projects depend on the default config. Only the truly essential extensions
// are hard-required (and these ship enabled by default on XAMPP). GD is
// optional — when missing, Media.php stores originals as-is and skips
// WebP conversion + thumbnail generation. See LESSONS_LEARNED.md §1.
$required = [];
if (!extension_loaded('pdo_mysql')) $required[] = 'pdo_mysql';
if (!extension_loaded('fileinfo'))  $required[] = 'fileinfo';
if (!extension_loaded('mbstring'))  $required[] = 'mbstring';
if (!empty($required)) {
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Missing PHP extensions (default-on in XAMPP): " . implode(', ', $required) . "\n");
        exit(1);
    }
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<h1>Missing extensions</h1>';
    echo '<p>The portal needs these PHP extensions, which are normally on by default in XAMPP: ';
    echo '<strong>' . htmlspecialchars(implode(', ', $required)) . '</strong>.</p>';
    echo '<p>If they are disabled in your <code>php.ini</code>, enable them — these are required for any PHP/MySQL app to run, not a portal-specific demand.</p>';
    exit;
}
// GD is optional. Log a one-time note so the operator knows image conversion is off.
if (!function_exists('imagewebp') && !defined('OLH_GD_NOTICE_LOGGED')) {
    define('OLH_GD_NOTICE_LOGGED', true);
    @error_log('[portal] gd / imagewebp not available — uploaded images will be stored as-is without WebP conversion or thumbnails. This is OK; image features still work.');
}

// --- autoloader (PSR-4-ish for our src/ tree) -----------------------------
spl_autoload_register(function (string $class): void {
    $prefix = 'Olh\\Portal\\';
    if (!str_starts_with($class, $prefix)) return;
    $rel = substr($class, strlen($prefix));
    $path = PORTAL_SRC . DIRECTORY_SEPARATOR . str_replace('\\', DIRECTORY_SEPARATOR, $rel) . '.php';
    if (is_file($path)) require $path;
});

// --- error handling -------------------------------------------------------
$debug = env('APP_DEBUG', 'false') === 'true';
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', PORTAL_STORAGE . '/logs/error.log');
error_reporting(E_ALL);

set_exception_handler(function (\Throwable $e) use ($debug): void {
    error_log('[portal] uncaught: ' . $e::class . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $e->getMessage() . "\n");
        exit(1);
    }
    http_response_code(500);
    if ($debug) {
        echo '<pre style="font:14px/1.5 monospace;padding:20px;background:#fff3f3;color:#7a0000">';
        echo htmlspecialchars($e::class . ': ' . $e->getMessage() . "\n@ " . $e->getFile() . ':' . $e->getLine() . "\n\n" . $e->getTraceAsString(), ENT_QUOTES);
        echo '</pre>';
    } else {
        echo '<h1>Something went wrong.</h1>';
    }
});

// --- security headers (browser admin context only) ------------------------
// Public-site bootstrap (public_render/bootstrap.php) sets OLH_PUBLIC_MODE
// before requiring this file, which suppresses admin-only session + CSP.
if (PHP_SAPI !== 'cli' && !defined('OLH_PUBLIC_MODE')) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; script-src 'self'; font-src 'self'; connect-src 'self'; frame-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");

    // --- session ----------------------------------------------------------
    session_name(env('SESSION_NAME', 'olh_portal_sess'));
    $cookiePath = olh_base_path() . '/';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $cookiePath,
        'domain'   => '',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

// --- view helpers ---------------------------------------------------------
function e(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string {
    $base = rtrim(env('APP_URL', '/olhm/oluluxury/portal'), '/');
    return $base . ($path === '' ? '' : '/' . ltrim($path, '/'));
}

function redirect(string $path): never {
    header('Location: ' . url($path));
    exit;
}

function view(string $template, array $vars = [], ?string $layout = 'app'): string {
    extract($vars, EXTR_SKIP);
    ob_start();
    require PORTAL_VIEWS . '/' . $template . '.php';
    $content = ob_get_clean();
    if ($layout === null) {
        return $content;
    }
    ob_start();
    $title = $vars['title'] ?? env('APP_NAME', 'OLH Portal');
    require PORTAL_VIEWS . '/layouts/' . $layout . '.php';
    return ob_get_clean();
}

function render(string $template, array $vars = [], ?string $layout = 'app'): void {
    echo view($template, $vars, $layout);
}

function flash_set(string $type, string $message): void {
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function flash_pull(): array {
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function old(string $key, string $default = ''): string {
    return (string)($_SESSION['_old'][$key] ?? $default);
}

function old_flash(array $input): void {
    $_SESSION['_old'] = $input;
}

function old_clear(): void {
    unset($_SESSION['_old']);
}
