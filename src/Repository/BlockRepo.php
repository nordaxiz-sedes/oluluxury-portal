<?php
declare(strict_types=1);

namespace Olh\Portal\Repository;

use Olh\Portal\Db;

final class BlockRepo
{
    public static function findById(int $id): ?array {
        $row = Db::one('SELECT * FROM blocks WHERE id = :id', ['id' => $id]);
        return $row === null ? null : self::hydrate($row);
    }

    public static function byPage(int $pageId): array {
        $rows = Db::all('SELECT * FROM blocks WHERE page_id = :p ORDER BY sort_order, id', ['p' => $pageId]);
        return array_map([self::class, 'hydrate'], $rows);
    }

    public static function byPageAndKey(int $pageId, string $key): ?array {
        $row = Db::one('SELECT * FROM blocks WHERE page_id = :p AND block_key = :k', ['p' => $pageId, 'k' => $key]);
        return $row === null ? null : self::hydrate($row);
    }

    public static function upsert(int $pageId, string $key, string $type, string $kind, int $sortOrder, ?array $content): int {
        $existing = self::byPageAndKey($pageId, $key);
        $json = $content === null ? null : json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($existing !== null) {
            Db::run(
                'UPDATE blocks SET block_type = :t, kind = :kd, sort_order = :so, content = :c WHERE id = :id',
                ['t' => $type, 'kd' => $kind, 'so' => $sortOrder, 'c' => $json, 'id' => $existing['id']]
            );
            return (int)$existing['id'];
        }
        Db::run(
            'INSERT INTO blocks (page_id, block_key, block_type, kind, sort_order, content) VALUES (:p,:k,:t,:kd,:so,:c)',
            ['p' => $pageId, 'k' => $key, 't' => $type, 'kd' => $kind, 'so' => $sortOrder, 'c' => $json]
        );
        return Db::lastInsertId();
    }

    public static function updateContent(int $id, array $content): void {
        Db::run('UPDATE blocks SET content = :c WHERE id = :id', [
            'c'  => json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'id' => $id,
        ]);
    }

    public static function setVisibility(int $id, bool $visible): void {
        Db::run('UPDATE blocks SET is_visible = :v WHERE id = :id', ['v' => $visible ? 1 : 0, 'id' => $id]);
    }

    private static function hydrate(array $row): array {
        $row['content'] = empty($row['content']) ? [] : (json_decode((string)$row['content'], true) ?: []);
        return $row;
    }
}
