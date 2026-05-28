<?php
declare(strict_types=1);

namespace Olh\Portal\Repository;

use Olh\Portal\Db;

final class SettingsRepo
{
    public static function get(string $key, array $default = []): array {
        $r = Db::one('SELECT value FROM settings WHERE `key` = :k', ['k' => $key]);
        if ($r === null) return $default;
        $v = json_decode((string)$r['value'], true);
        return is_array($v) ? $v : $default;
    }

    public static function set(string $key, array $value): void {
        $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        Db::run(
            'INSERT INTO settings (`key`, value) VALUES (:k, :v)
             ON DUPLICATE KEY UPDATE value = VALUES(value)',
            ['k' => $key, 'v' => $json]
        );
    }

    public static function all(): array {
        $rows = Db::all('SELECT `key`, value FROM settings');
        $out = [];
        foreach ($rows as $r) {
            $out[$r['key']] = json_decode((string)$r['value'], true) ?: [];
        }
        return $out;
    }
}
