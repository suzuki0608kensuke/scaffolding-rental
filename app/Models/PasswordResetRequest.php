<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class PasswordResetRequest
{
    public const STATUS_PENDING   = 'pending';
    public const STATUS_FULFILLED = 'fulfilled';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRED   = 'expired';

    /** 申請を新規作成。user/supplier が解決できなくても受け付ける(列挙攻撃防止)。 */
    public static function create(string $email, ?int $userId, ?int $supplierId, string $ip, ?string $message): int
    {
        $db = Database::getInstance();
        $db->execute(
            'INSERT INTO password_reset_requests
             (email, user_id, supplier_id, requester_ip, requester_message, status)
             VALUES (?, ?, ?, ?, ?, "pending")',
            [$email, $userId, $supplierId, $ip, $message]
        );
        return (int) $db->lastInsertId();
    }

    /** 同一メールから直近 N 分以内に pending 申請があるか(連打抑制)。 */
    public static function hasRecentPending(string $email, int $minutes = 5): bool
    {
        $row = Database::getInstance()->fetch(
            'SELECT 1 FROM password_reset_requests
             WHERE email = ? AND status = "pending"
               AND requested_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)
             LIMIT 1',
            [$email, $minutes]
        );
        return $row !== false;
    }

    public static function findById(int $id): ?array
    {
        $row = Database::getInstance()->fetch(
            'SELECT pr.*, s.name AS supplier_name, u.name AS user_name, u.is_active AS user_active,
                    fb.name AS fulfilled_by_name
             FROM password_reset_requests pr
             LEFT JOIN suppliers s ON s.id = pr.supplier_id
             LEFT JOIN users u  ON u.id = pr.user_id
             LEFT JOIN users fb ON fb.id = pr.fulfilled_by
             WHERE pr.id = ?',
            [$id]
        );
        return $row !== false ? $row : null;
    }

    public static function findRecent(?string $status = null, int $limit = 100): array
    {
        $sql = 'SELECT pr.*, s.name AS supplier_name, u.name AS user_name,
                       fb.name AS fulfilled_by_name
                FROM password_reset_requests pr
                LEFT JOIN suppliers s ON s.id = pr.supplier_id
                LEFT JOIN users u  ON u.id = pr.user_id
                LEFT JOIN users fb ON fb.id = pr.fulfilled_by';
        $params = [];
        if ($status !== null && $status !== '') {
            $sql .= ' WHERE pr.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY pr.requested_at DESC, pr.id DESC LIMIT ' . (int) $limit;
        return Database::getInstance()->fetchAll($sql, $params);
    }

    /** 未対応(pending)の件数。ナビバッジ用。 */
    public static function countPending(): int
    {
        // 24h 超過は自動で expired 扱いとして集計から除外
        $row = Database::getInstance()->fetch(
            'SELECT COUNT(*) AS c FROM password_reset_requests
             WHERE status = "pending"
               AND requested_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)'
        );
        return (int) ($row['c'] ?? 0);
    }

    public static function markFulfilled(int $id, int $adminId, ?string $note = null): void
    {
        Database::getInstance()->execute(
            'UPDATE password_reset_requests
             SET status = "fulfilled", fulfilled_at = NOW(), fulfilled_by = ?, note = ?
             WHERE id = ? AND status = "pending"',
            [$adminId, $note, $id]
        );
    }

    public static function markCancelled(int $id, int $adminId, ?string $note = null): void
    {
        Database::getInstance()->execute(
            'UPDATE password_reset_requests
             SET status = "cancelled", fulfilled_at = NOW(), fulfilled_by = ?, note = ?
             WHERE id = ? AND status = "pending"',
            [$adminId, $note, $id]
        );
    }

    /** 24h 超過の pending を expired に遷移(夜間バッチ等から呼ぶ。今は手動)。 */
    public static function expireOld(): void
    {
        Database::getInstance()->execute(
            'UPDATE password_reset_requests
             SET status = "expired"
             WHERE status = "pending"
               AND requested_at <= DATE_SUB(NOW(), INTERVAL 24 HOUR)'
        );
    }
}
