<?php
declare(strict_types=1);

namespace Olh\Portal;

final class Audit
{
    public static function log(string $action, ?string $entity = null, ?int $entityId = null, ?array $payload = null): void {
        Db::run(
            'INSERT INTO audit_log (user_id, action, entity, entity_id, payload, ip, user_agent)
             VALUES (:uid, :action, :entity, :eid, :payload, :ip, :ua)',
            [
                'uid'     => $_SESSION['user']['id'] ?? null,
                'action'  => $action,
                'entity'  => $entity,
                'eid'     => $entityId,
                'payload' => $payload === null ? null : json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'ip'      => $_SERVER['REMOTE_ADDR'] ?? null,
                'ua'      => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]
        );
    }
}
