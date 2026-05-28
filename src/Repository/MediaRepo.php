<?php
declare(strict_types=1);

namespace Olh\Portal\Repository;

use Olh\Portal\Db;

final class MediaRepo
{
    public static function all(int $limit = 200, int $offset = 0): array {
        return Db::all('SELECT * FROM media ORDER BY id DESC LIMIT :lim OFFSET :off', ['lim' => $limit, 'off' => $offset]);
    }

    public static function findMany(array $ids): array {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) return [];
        $place = implode(',', array_fill(0, count($ids), '?'));
        $stmt = Db::pdo()->prepare("SELECT * FROM media WHERE id IN ({$place})");
        $stmt->execute($ids);
        $rows = $stmt->fetchAll();
        $out = [];
        foreach ($rows as $r) {
            $out[(int)$r['id']] = $r;
        }
        return $out;
    }

    public static function count(): int {
        $r = Db::one('SELECT COUNT(*) AS c FROM media');
        return (int)($r['c'] ?? 0);
    }
}
