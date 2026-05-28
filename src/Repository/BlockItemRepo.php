<?php
declare(strict_types=1);

namespace Olh\Portal\Repository;

use Olh\Portal\Db;

final class BlockItemRepo
{
    public static function byBlock(int $blockId): array {
        $rows = Db::all('SELECT * FROM block_items WHERE block_id = :b ORDER BY sort_order, id', ['b' => $blockId]);
        foreach ($rows as &$r) {
            $r['data'] = empty($r['data']) ? [] : (json_decode((string)$r['data'], true) ?: []);
        }
        return $rows;
    }

    public static function findById(int $id): ?array {
        $row = Db::one('SELECT * FROM block_items WHERE id = :id', ['id' => $id]);
        if ($row === null) return null;
        $row['data'] = empty($row['data']) ? [] : (json_decode((string)$row['data'], true) ?: []);
        return $row;
    }

    public static function create(int $blockId, array $data, int $sortOrder): int {
        Db::run(
            'INSERT INTO block_items (block_id, data, sort_order) VALUES (:b, :d, :so)',
            ['b' => $blockId, 'd' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'so' => $sortOrder]
        );
        return Db::lastInsertId();
    }

    public static function update(int $id, array $data): void {
        Db::run(
            'UPDATE block_items SET data = :d WHERE id = :id',
            ['d' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'id' => $id]
        );
    }

    public static function delete(int $id): void {
        Db::run('DELETE FROM block_items WHERE id = :id', ['id' => $id]);
    }

    public static function reorder(int $blockId, array $orderedIds): void {
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('UPDATE block_items SET sort_order = :so WHERE id = :id AND block_id = :b');
            foreach ($orderedIds as $i => $id) {
                $stmt->execute(['so' => $i, 'id' => (int)$id, 'b' => $blockId]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function nextSort(int $blockId): int {
        $r = Db::one('SELECT COALESCE(MAX(sort_order), -1) + 1 AS n FROM block_items WHERE block_id = :b', ['b' => $blockId]);
        return (int)($r['n'] ?? 0);
    }
}
