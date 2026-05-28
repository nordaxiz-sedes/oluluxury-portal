<?php
declare(strict_types=1);

namespace Olh\Portal;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Single shared PDO connection to the portal database.
 * Throws on connect/query errors. Uses prepared statements exclusively.
 */
final class Db
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO {
        if (self::$pdo === null) {
            $host    = \env('DB_HOST', '127.0.0.1');
            $port    = \env('DB_PORT', '3306');
            $name    = \env('DB_NAME', 'olh_portal');
            $charset = \env('DB_CHARSET', 'utf8mb4');
            $user    = \env('DB_USER', 'olh_portal');
            $pass    = \env('DB_PASS', '');

            $dsn = "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";

            try {
                self::$pdo = new PDO($dsn, $user, $pass, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                throw new RuntimeException('Database connection failed: ' . $e->getMessage(), (int)$e->getCode(), $e);
            }
        }
        return self::$pdo;
    }

    /** Execute a prepared statement and return the statement (for fetching). */
    public static function run(string $sql, array $params = []): \PDOStatement {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function one(string $sql, array $params = []): ?array {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function all(string $sql, array $params = []): array {
        return self::run($sql, $params)->fetchAll();
    }

    public static function lastInsertId(): int {
        return (int)self::pdo()->lastInsertId();
    }
}
