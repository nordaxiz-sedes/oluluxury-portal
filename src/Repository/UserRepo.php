<?php
declare(strict_types=1);

namespace Olh\Portal\Repository;

use Olh\Portal\Db;

final class UserRepo
{
    public static function all(): array {
        return Db::all('SELECT id, email, name, role, is_active, last_login_at, created_at FROM users ORDER BY id');
    }

    public static function findById(int $id): ?array {
        return Db::one('SELECT id, email, name, role, is_active, last_login_at, created_at FROM users WHERE id = :id', ['id' => $id]);
    }

    public static function findByEmail(string $email): ?array {
        return Db::one('SELECT * FROM users WHERE email = :e', ['e' => strtolower($email)]);
    }

    public static function create(string $email, string $name, string $passwordHash, string $role): int {
        Db::run(
            'INSERT INTO users (email, password_hash, name, role) VALUES (:e, :h, :n, :r)',
            ['e' => strtolower($email), 'h' => $passwordHash, 'n' => $name, 'r' => $role]
        );
        return Db::lastInsertId();
    }

    public static function update(int $id, string $name, string $role, bool $active): void {
        Db::run('UPDATE users SET name = :n, role = :r, is_active = :a WHERE id = :id',
            ['n' => $name, 'r' => $role, 'a' => $active ? 1 : 0, 'id' => $id]);
    }

    public static function setPassword(int $id, string $hash): void {
        Db::run('UPDATE users SET password_hash = :h WHERE id = :id', ['h' => $hash, 'id' => $id]);
    }
}
