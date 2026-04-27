<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * OperationLog — 監査ログ(INSERT のみ)
 *
 * UPDATE/DELETE は絶対に実装しない(設計の絶対不変条件)。
 * 通常は LogService::record() 経由で書き込む。
 */
class OperationLog
{
    public static function insert(
        ?int $userId,
        string $action,
        ?string $targetTable = null,
        ?int $targetId = null,
        ?array $beforeData = null,
        ?array $afterData = null,
        ?string $ipAddress = null
    ): void {
        Database::getInstance()->execute(
            'INSERT INTO operation_logs
             (user_id, action, target_table, target_id, before_data, after_data, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $userId,
                $action,
                $targetTable,
                $targetId,
                $beforeData !== null ? json_encode($beforeData, JSON_UNESCAPED_UNICODE) : null,
                $afterData  !== null ? json_encode($afterData,  JSON_UNESCAPED_UNICODE) : null,
                $ipAddress,
            ]
        );
    }

    public static function findRecent(int $limit = 100): array
    {
        return Database::getInstance()->fetchAll(
            'SELECT ol.*, u.name AS user_name, u.email AS user_email
             FROM operation_logs ol
             LEFT JOIN users u ON u.id = ol.user_id
             ORDER BY ol.created_at DESC
             LIMIT ' . (int) $limit
        );
    }

    /**
     * フィルタ付き取得(管理画面の操作ログ閲覧で使用)。
     * @param array{action?:string, target_table?:string, user_id?:int, from?:string, to?:string} $filters
     */
    public static function findFiltered(array $filters, int $limit = 200, int $offset = 0): array
    {
        $sql = 'SELECT ol.*, u.name AS user_name, u.email AS user_email, u.role AS user_role
                FROM operation_logs ol
                LEFT JOIN users u ON u.id = ol.user_id
                WHERE 1=1';
        $params = [];
        if (!empty($filters['action'])) {
            $sql .= ' AND ol.action LIKE ?';
            $params[] = $filters['action'] . '%';
        }
        if (!empty($filters['target_table'])) {
            $sql .= ' AND ol.target_table = ?';
            $params[] = $filters['target_table'];
        }
        if (!empty($filters['user_id'])) {
            $sql .= ' AND ol.user_id = ?';
            $params[] = (int) $filters['user_id'];
        }
        if (!empty($filters['from'])) {
            $sql .= ' AND ol.created_at >= ?';
            $params[] = $filters['from'] . ' 00:00:00';
        }
        if (!empty($filters['to'])) {
            $sql .= ' AND ol.created_at <= ?';
            $params[] = $filters['to'] . ' 23:59:59';
        }
        $sql .= ' ORDER BY ol.created_at DESC, ol.id DESC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
        return Database::getInstance()->fetchAll($sql, $params);
    }

    /** 個別ログ取得(詳細表示用) */
    public static function findById(int $id): ?array
    {
        $row = Database::getInstance()->fetch(
            'SELECT ol.*, u.name AS user_name, u.email AS user_email, u.role AS user_role
             FROM operation_logs ol
             LEFT JOIN users u ON u.id = ol.user_id
             WHERE ol.id = ?',
            [$id]
        );
        return $row !== false ? $row : null;
    }

    /** ユニークな action / target_table 値(フィルタ UI 用) */
    public static function distinctActions(): array
    {
        return array_column(
            Database::getInstance()->fetchAll(
                'SELECT DISTINCT action FROM operation_logs ORDER BY action'
            ),
            'action'
        );
    }

    public static function distinctTargetTables(): array
    {
        return array_column(
            Database::getInstance()->fetchAll(
                'SELECT DISTINCT target_table FROM operation_logs WHERE target_table IS NOT NULL ORDER BY target_table'
            ),
            'target_table'
        );
    }

    public static function countFiltered(array $filters): int
    {
        $sql = 'SELECT COUNT(*) AS c FROM operation_logs ol WHERE 1=1';
        $params = [];
        if (!empty($filters['action']))       { $sql .= ' AND ol.action LIKE ?'; $params[] = $filters['action'] . '%'; }
        if (!empty($filters['target_table'])) { $sql .= ' AND ol.target_table = ?'; $params[] = $filters['target_table']; }
        if (!empty($filters['user_id']))      { $sql .= ' AND ol.user_id = ?'; $params[] = (int) $filters['user_id']; }
        if (!empty($filters['from']))         { $sql .= ' AND ol.created_at >= ?'; $params[] = $filters['from'] . ' 00:00:00'; }
        if (!empty($filters['to']))           { $sql .= ' AND ol.created_at <= ?'; $params[] = $filters['to'] . ' 23:59:59'; }
        $row = Database::getInstance()->fetch($sql, $params);
        return (int) ($row['c'] ?? 0);
    }
}
