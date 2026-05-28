<?php
declare(strict_types=1);

namespace Olh\Portal\Controllers;

use Olh\Portal\Auth;
use Olh\Portal\Db;
use Olh\Portal\Repository\UserRepo;

final class AuditController
{
    public function index(): void {
        Auth::requireUser();

        $action = trim((string)($_GET['action'] ?? ''));
        $entity = trim((string)($_GET['entity'] ?? ''));
        $userId = (int)($_GET['user_id'] ?? 0);
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 50;
        $offset = ($page - 1) * $perPage;

        $where  = [];
        $params = [];
        if ($action !== '') { $where[] = 'al.action = :a';   $params['a']  = $action; }
        if ($entity !== '') { $where[] = 'al.entity = :e';   $params['e']  = $entity; }
        if ($userId > 0)    { $where[] = 'al.user_id = :u';  $params['u']  = $userId; }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $rows = Db::all(
            "SELECT al.id, al.action, al.entity, al.entity_id, al.payload, al.ip, al.created_at,
                    u.name AS user_name, u.email AS user_email
             FROM audit_log al
             LEFT JOIN users u ON u.id = al.user_id
             {$whereSql}
             ORDER BY al.id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        $totalRow = Db::one("SELECT COUNT(*) AS c FROM audit_log al {$whereSql}", $params);
        $total = (int)($totalRow['c'] ?? 0);
        $pages = (int)max(1, ceil($total / $perPage));

        // Distinct actions and entities for filter selects
        $actions  = array_column(Db::all('SELECT DISTINCT action AS a FROM audit_log ORDER BY action'), 'a');
        $entities = array_column(Db::all('SELECT DISTINCT entity AS e FROM audit_log WHERE entity IS NOT NULL ORDER BY entity'), 'e');

        \render('audit/index', [
            'title'    => 'Audit log',
            'rows'     => $rows,
            'total'    => $total,
            'page'     => $page,
            'pages'    => $pages,
            'actions'  => $actions,
            'entities' => $entities,
            'users'    => UserRepo::all(),
            'filter'   => ['action' => $action, 'entity' => $entity, 'user_id' => $userId],
        ]);
    }
}
