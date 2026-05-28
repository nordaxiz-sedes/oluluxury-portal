<?php
declare(strict_types=1);

namespace Olh\Portal\Controllers;

use Olh\Portal\Auth;
use Olh\Portal\Db;

final class DashboardController
{
    public function index(): void {
        $user = Auth::requireUser();

        $pages = Db::all('SELECT id, slug, title, is_published, updated_at FROM pages ORDER BY id');

        $recent = Db::all(
            'SELECT al.id, al.action, al.entity, al.entity_id, al.created_at, u.name AS user_name
             FROM audit_log al
             LEFT JOIN users u ON u.id = al.user_id
             ORDER BY al.id DESC
             LIMIT 10'
        );

        \render('dashboard/index', [
            'title'  => 'Dashboard — OLH Portal',
            'user'   => $user,
            'pages'  => $pages,
            'recent' => $recent,
        ]);
    }
}
