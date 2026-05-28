<?php
declare(strict_types=1);

/**
 * OLH Portal — front controller.
 * Every request that doesn't hit /public/ comes here via .htaccess rewrite.
 */

require __DIR__ . '/bootstrap.php';

use Olh\Portal\Router;
use Olh\Portal\Controllers\AuditController;
use Olh\Portal\Controllers\AuthController;
use Olh\Portal\Controllers\BlockController;
use Olh\Portal\Controllers\DashboardController;
use Olh\Portal\Controllers\MediaController;
use Olh\Portal\Controllers\PageController;
use Olh\Portal\Controllers\SettingsController;
use Olh\Portal\Controllers\UserController;

$router = new Router();

// Public
$router->get('/login',   [AuthController::class, 'showLogin']);
$router->post('/login',  [AuthController::class, 'doLogin']);
$router->post('/logout', [AuthController::class, 'logout']);

// Dashboard
$router->get('/',          [DashboardController::class, 'index']);
$router->get('/dashboard', [DashboardController::class, 'index']);

// Pages + blocks
$router->get('/pages',           [PageController::class, 'index']);
$router->get('/pages/edit',      [PageController::class, 'edit']);
$router->get('/blocks/edit',     [BlockController::class, 'edit']);
$router->post('/blocks/save',    [BlockController::class, 'save']);
$router->get('/blocks/item/edit',    [BlockController::class, 'itemEdit']);
$router->post('/blocks/item/save',   [BlockController::class, 'itemSave']);
$router->post('/blocks/item/delete', [BlockController::class, 'itemDelete']);
$router->post('/blocks/item/reorder',[BlockController::class, 'itemReorder']);

// Media
$router->get('/media',         [MediaController::class, 'library']);
$router->get('/media/picker',  [MediaController::class, 'picker']);
$router->post('/media/upload', [MediaController::class, 'upload']);
$router->post('/media/update', [MediaController::class, 'update']);
$router->post('/media/delete', [MediaController::class, 'delete']);
// /media/{id} → serve. Implemented by exact-match plus a parameterised dispatcher below.
$router->get('/media/serve',   [MediaController::class, 'serve']);

// Settings
$router->get('/settings',       [SettingsController::class, 'show']);
$router->post('/settings/save', [SettingsController::class, 'save']);

// Users (owner-only enforced in the controller)
$router->get('/users',         [UserController::class, 'index']);
$router->post('/users/create', [UserController::class, 'create']);
$router->post('/users/update', [UserController::class, 'update']);

// Audit log
$router->get('/audit', [AuditController::class, 'index']);

// Custom dispatch for /media/{id}  (param routes)
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$base = olh_base_path();
$path = ($base !== '' && str_starts_with($uri, $base)) ? substr($uri, strlen($base)) : $uri;
if (preg_match('#^/media/(\d+)$#', (string)$path, $m) && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $_GET['id'] = (int)$m[1];
    (new MediaController())->serve();
    return;
}

$router->dispatch();
