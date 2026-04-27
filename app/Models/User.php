<?php
/**
 * User Model — users テーブル CRUD
 *
 * 設計方針: PD-2025-001 §1.2(SQL は Model に集約)
 *   - 静的メソッドベース。ORM ではなく素朴なクエリラッパ。
 *   - パスワード照合は Controller 側で password_verify($plain, $row['password_hash']) を呼ぶ。
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class User
{
    /** メールアドレスから有効ユーザーを取得。未存在/無効化済なら null。 */
    public static function findByEmail(string $email): ?array
    {
        $row = Database::getInstance()->fetch(
            'SELECT id, customer_id, supplier_id, name, email, password_hash, role, is_active, last_login_at
             FROM users
             WHERE email = ? AND is_active = 1
             LIMIT 1',
            [$email]
        );
        return $row !== false ? $row : null;
    }

    /** ID からユーザーを取得(password_hash は含めない)。 */
    public static function findById(int $id): ?array
    {
        $row = Database::getInstance()->fetch(
            'SELECT id, customer_id, supplier_id, name, email, role, is_active, last_login_at
             FROM users
             WHERE id = ?
             LIMIT 1',
            [$id]
        );
        return $row !== false ? $row : null;
    }

    /** ログイン成功時に最終ログイン時刻を更新。 */
    public static function updateLastLogin(int $id): void
    {
        Database::getInstance()->execute(
            'UPDATE users SET last_login_at = NOW() WHERE id = ?',
            [$id]
        );
    }

    /** 指定 supplier_id に紐づく仕入先ポータルユーザー一覧。 */
    public static function findBySupplierId(int $supplierId): array
    {
        return Database::getInstance()->fetchAll(
            'SELECT id, name, email, is_active, last_login_at, created_at
             FROM users WHERE supplier_id = ? AND role = "supplier"
             ORDER BY id',
            [$supplierId]
        );
    }

    /** 仕入先ポータルユーザーを新規作成。返り値は新規 id。 */
    public static function createForSupplier(int $supplierId, string $name, string $email, string $plainPassword): int
    {
        $db = Database::getInstance();
        $db->execute(
            'INSERT INTO users (customer_id, supplier_id, name, email, password_hash, role, is_active)
             VALUES (NULL, ?, ?, ?, ?, "supplier", 1)',
            [$supplierId, $name, $email, password_hash($plainPassword, PASSWORD_BCRYPT)]
        );
        return (int) $db->lastInsertId();
    }

    public static function emailExists(string $email): bool
    {
        $row = Database::getInstance()->fetch('SELECT id FROM users WHERE email = ? LIMIT 1', [$email]);
        return $row !== false;
    }

    public static function resetPassword(int $id, string $plainPassword): void
    {
        Database::getInstance()->execute(
            'UPDATE users SET password_hash = ? WHERE id = ?',
            [password_hash($plainPassword, PASSWORD_BCRYPT), $id]
        );
    }

    public static function setActive(int $id, bool $active): void
    {
        Database::getInstance()->execute(
            'UPDATE users SET is_active = ? WHERE id = ?',
            [$active ? 1 : 0, $id]
        );
    }
}
