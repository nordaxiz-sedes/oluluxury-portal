<?php
declare(strict_types=1);

namespace Olh\Portal\Repository;

use Olh\Portal\Db;

final class PageRepo
{
    public static function all(): array {
        return Db::all('SELECT * FROM pages ORDER BY id');
    }

    public static function bySlug(string $slug): ?array {
        return Db::one('SELECT * FROM pages WHERE slug = :s', ['s' => $slug]);
    }
}
