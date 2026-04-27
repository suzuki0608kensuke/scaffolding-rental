<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use RuntimeException;
use Throwable;

/**
 * InboundRecord — 発注 → 入荷確認 の2段階管理
 *
 *   create()         発注を登録 → status='ordered'(在庫は未加算)
 *   confirmReceive() 入荷確認 → status='received' + 在庫加算 + material_stocks 履歴
 *   cancel()         発注取消 → status='cancelled'(在庫変動なし)
 */
class InboundRecord
{
    public const STATUS_ORDERED   = 'ordered';
    public const STATUS_RECEIVED  = 'received';
    public const STATUS_CANCELLED = 'cancelled';

    /** 仕入先側ワークフロー */
    public const SWF_RECEIVED    = 'received';     // 受注
    public const SWF_IN_PROGRESS = 'in_progress';  // 対応中
    public const SWF_SHIPPED     = 'shipped';      // 出荷(=納品完了)

    public static function nextInboundNo(): string
    {
        $year = date('Y');
        $row = Database::getInstance()->fetch(
            'SELECT COUNT(*) AS c FROM inbound_records WHERE inbound_no LIKE ?',
            ["IN-{$year}-%"]
        );
        return sprintf('IN-%s-%05d', $year, ((int) ($row['c'] ?? 0)) + 1);
    }

    public static function findById(int $id): ?array
    {
        $row = Database::getInstance()->fetch(
            'SELECT ir.*, s.name AS supplier_name, s.contact_name AS supplier_contact,
                    u.name AS receiver_name, uc.name AS confirmer_name,
                    ul.name AS locked_by_name
             FROM inbound_records ir
             LEFT JOIN suppliers s ON s.id = ir.supplier_id
             LEFT JOIN users     u ON u.id = ir.received_by
             LEFT JOIN users     uc ON uc.id = ir.confirmed_by
             LEFT JOIN users     ul ON ul.id = ir.locked_by
             WHERE ir.id = ?',
            [$id]
        );
        return $row !== false ? $row : null;
    }

    public static function findItems(int $inboundRecordId): array
    {
        return Database::getInstance()->fetchAll(
            'SELECT ii.*, m.name AS material_name, m.code AS material_code, m.unit
             FROM inbound_items ii
             JOIN materials m ON m.id = ii.material_id
             WHERE ii.inbound_record_id = ?
             ORDER BY ii.id',
            [$inboundRecordId]
        );
    }

    public static function findRecent(int $limit = 100, ?string $status = null): array
    {
        $sql = 'SELECT ir.id, ir.inbound_no, ir.received_at, ir.expected_arrival,
                       ir.status, ir.confirmed_at, ir.total_amount,
                       s.name AS supplier_name, u.name AS receiver_name,
                       (SELECT COUNT(*)              FROM inbound_items WHERE inbound_record_id = ir.id) AS item_count,
                       (SELECT COALESCE(SUM(quantity),0) FROM inbound_items WHERE inbound_record_id = ir.id) AS total_quantity
                FROM inbound_records ir
                LEFT JOIN suppliers s ON s.id = ir.supplier_id
                LEFT JOIN users     u ON u.id = ir.received_by';
        $params = [];
        if ($status !== null) {
            $sql .= ' WHERE ir.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY ir.received_at DESC, ir.id DESC LIMIT ' . (int) $limit;
        return Database::getInstance()->fetchAll($sql, $params);
    }

    /**
     * 仕入先側ポータル用: 指定 supplier_id の発注/入荷を取得。
     * supplier_id NULL の手入力データは含めない。
     */
    public static function findRecentBySupplier(int $supplierId, ?string $workflowStatus = null, int $limit = 100): array
    {
        $sql = 'SELECT ir.id, ir.inbound_no, ir.received_at, ir.expected_arrival,
                       ir.status, ir.supplier_workflow_status, ir.in_progress_at, ir.shipped_at,
                       ir.confirmed_at, ir.total_amount,
                       (SELECT COUNT(*)              FROM inbound_items WHERE inbound_record_id = ir.id) AS item_count,
                       (SELECT COALESCE(SUM(quantity),0) FROM inbound_items WHERE inbound_record_id = ir.id) AS total_quantity
                FROM inbound_records ir
                WHERE ir.supplier_id = ?';
        $params = [$supplierId];
        // 仕入先目線のフィルタ: 'received'/'in_progress'/'shipped'/'cancelled'
        if ($workflowStatus === 'cancelled') {
            $sql .= ' AND ir.status = "cancelled"';
        } elseif ($workflowStatus !== null && $workflowStatus !== '') {
            $sql .= ' AND ir.supplier_workflow_status = ? AND ir.status != "cancelled"';
            $params[] = $workflowStatus;
        }
        $sql .= ' ORDER BY ir.received_at DESC, ir.id DESC LIMIT ' . (int) $limit;
        return Database::getInstance()->fetchAll($sql, $params);
    }

    /**
     * 仕入先目線のステータス別集計(received/in_progress/shipped/cancelled)。
     * cancelled は status を、それ以外は supplier_workflow_status を見る。
     */
    public static function countByStatusForSupplier(int $supplierId): array
    {
        $out = ['received' => 0, 'in_progress' => 0, 'shipped' => 0, 'cancelled' => 0];

        // workflow 別(cancelled を除く)
        $rows = Database::getInstance()->fetchAll(
            'SELECT supplier_workflow_status AS s, COUNT(*) AS c
             FROM inbound_records
             WHERE supplier_id = ? AND status != "cancelled"
             GROUP BY supplier_workflow_status',
            [$supplierId]
        );
        foreach ($rows as $r) {
            $out[$r['s']] = (int) $r['c'];
        }

        // cancelled
        $row = Database::getInstance()->fetch(
            'SELECT COUNT(*) AS c FROM inbound_records WHERE supplier_id = ? AND status = "cancelled"',
            [$supplierId]
        );
        $out['cancelled'] = (int) ($row['c'] ?? 0);

        return $out;
    }

    public static function countByStatus(): array
    {
        $rows = Database::getInstance()->fetchAll(
            'SELECT status, COUNT(*) AS c FROM inbound_records GROUP BY status'
        );
        $out = ['ordered' => 0, 'received' => 0, 'cancelled' => 0];
        foreach ($rows as $r) {
            $out[$r['status']] = (int) $r['c'];
        }
        return $out;
    }

    /**
     * 発注を登録する(在庫は加算しない)。
     *
     * @param array{supplier_id:?int, expected_arrival:string, received_by:int, note:?string} $data
     * @param list<array{material_id:int, quantity:int, unit_price:int, note?:?string}> $items
     */
    public static function create(array $data, array $items): int
    {
        $db = Database::getInstance();
        $owns = !$db->inTransaction();
        if ($owns) $db->beginTransaction();
        try {
            $no = self::nextInboundNo();
            $totalAmount = 0;
            foreach ($items as $it) {
                $totalAmount += (int) $it['quantity'] * (int) $it['unit_price'];
            }

            $db->execute(
                'INSERT INTO inbound_records
                 (inbound_no, supplier_id, received_at, received_by,
                  status, expected_arrival, total_amount, note)
                 VALUES (?, ?, ?, ?, "ordered", ?, ?, ?)',
                [
                    $no,
                    $data['supplier_id']      ?? null,
                    $data['expected_arrival'],          // 発注日入力欄(発注日 兼 入荷予定日)
                    $data['received_by'],
                    $data['expected_arrival'],
                    $totalAmount,
                    $data['note'] ?? null,
                ]
            );
            $id = (int) $db->lastInsertId();

            foreach ($items as $it) {
                $qty   = (int) $it['quantity'];
                $price = (int) $it['unit_price'];
                $sub   = $qty * $price;

                $db->execute(
                    'INSERT INTO inbound_items
                     (inbound_record_id, material_id, quantity, unit_price, amount, note)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    [$id, $it['material_id'], $qty, $price, $sub, $it['note'] ?? null]
                );
                // ★ ここでは在庫を変更しない(発注段階のため)
            }

            if ($owns) $db->commit();
            return $id;
        } catch (Throwable $e) {
            if ($owns) $db->rollback();
            throw $e;
        }
    }

    /**
     * 入荷確認: status='ordered' → 'received' に遷移し、在庫を加算する。
     * すでに received の場合は二重加算を避けるため例外。
     */
    public static function confirmReceive(int $id, int $confirmedBy): void
    {
        $db = Database::getInstance();
        $owns = !$db->inTransaction();
        if ($owns) $db->beginTransaction();
        try {
            $rec = $db->fetch(
                'SELECT * FROM inbound_records WHERE id = ? FOR UPDATE',
                [$id]
            );
            if ($rec === false) {
                throw new RuntimeException('対象の発注が見つかりません。');
            }
            if ($rec['status'] !== self::STATUS_ORDERED) {
                throw new RuntimeException('この発注は既に処理済みです(現状態: ' . $rec['status'] . ')');
            }

            $items = self::findItems($id);
            foreach ($items as $it) {
                $qty = (int) $it['quantity'];
                $matId = (int) $it['material_id'];

                // 1) materials.total_stock += quantity
                $db->execute(
                    'UPDATE materials SET total_stock = total_stock + ? WHERE id = ?',
                    [$qty, $matId]
                );
                // 2) material_stocks に inbound 履歴
                $stock = $db->fetch('SELECT total_stock FROM materials WHERE id = ?', [$matId]);
                $db->execute(
                    'INSERT INTO material_stocks
                     (material_id, change_type, quantity, stock_after, reason, performed_by)
                     VALUES (?, "inbound", ?, ?, ?, ?)',
                    [
                        $matId,
                        $qty,
                        (int) ($stock['total_stock'] ?? 0),
                        sprintf('入荷確認 %s より', $rec['inbound_no']),
                        $confirmedBy,
                    ]
                );
            }

            // 3) ステータスを received に更新
            $db->execute(
                'UPDATE inbound_records
                 SET status = "received", confirmed_at = NOW(), confirmed_by = ?
                 WHERE id = ?',
                [$confirmedBy, $id]
            );

            if ($owns) $db->commit();
        } catch (Throwable $e) {
            if ($owns) $db->rollback();
            throw $e;
        }
    }

    /**
     * 仕入先側ワークフロー: 受注 → 対応中 へ遷移。
     * 自社側 status (ordered/received) は変更しない。
     */
    public static function markInProgress(int $id): void
    {
        $db = Database::getInstance();
        $rec = $db->fetch('SELECT supplier_workflow_status FROM inbound_records WHERE id = ?', [$id]);
        if ($rec === false) {
            throw new RuntimeException('対象の受注が見つかりません。');
        }
        if ($rec['supplier_workflow_status'] !== self::SWF_RECEIVED) {
            throw new RuntimeException('「受注」状態のみ対応中に遷移できます(現状: ' . $rec['supplier_workflow_status'] . ')');
        }
        $db->execute(
            'UPDATE inbound_records
             SET supplier_workflow_status = "in_progress", in_progress_at = NOW()
             WHERE id = ?',
            [$id]
        );
    }

    /**
     * 仕入先側ワークフロー: 対応中 → 出荷(=納品完了) へ遷移。
     * 自社側 status は変更しない(自社の入荷確認後に在庫加算される)。
     * 「受注」から直接「出荷」も許可(対応中スキップ可)。
     */
    public static function markShipped(int $id): void
    {
        $db = Database::getInstance();
        $rec = $db->fetch('SELECT supplier_workflow_status, is_locked FROM inbound_records WHERE id = ?', [$id]);
        if ($rec === false) {
            throw new RuntimeException('対象の受注が見つかりません。');
        }
        if ((int)($rec['is_locked'] ?? 0) === 1) {
            throw new RuntimeException('案件がロック中のため操作できません。');
        }
        if (!in_array($rec['supplier_workflow_status'], [self::SWF_RECEIVED, self::SWF_IN_PROGRESS], true)) {
            throw new RuntimeException('既に出荷済または取消済です(現状: ' . $rec['supplier_workflow_status'] . ')');
        }
        // 出荷をトリガーに自動ロック(以後は admin の解除がないと修正不可)
        $db->execute(
            'UPDATE inbound_records
             SET supplier_workflow_status = "shipped", shipped_at = NOW(),
                 is_locked = 1, locked_at = NOW(), locked_by = NULL,
                 locked_reason = "出荷完了による自動ロック(誤操作防止)"
             WHERE id = ?',
            [$id]
        );
    }

    /** 案件ロック状態を返す */
    public static function isLocked(int $id): bool
    {
        $row = Database::getInstance()->fetch('SELECT is_locked FROM inbound_records WHERE id = ?', [$id]);
        return $row !== false && (int)($row['is_locked'] ?? 0) === 1;
    }

    /** 手動ロック(admin 用) */
    public static function lock(int $id, int $adminId, ?string $reason = null): void
    {
        Database::getInstance()->execute(
            'UPDATE inbound_records
             SET is_locked = 1, locked_at = NOW(), locked_by = ?, locked_reason = ?
             WHERE id = ?',
            [$adminId, $reason ?? '管理者による手動ロック', $id]
        );
    }

    /** ロック解除(admin のみ。reason 必須) */
    public static function unlock(int $id, int $adminId, string $reason): void
    {
        Database::getInstance()->execute(
            'UPDATE inbound_records
             SET is_locked = 0, locked_at = NULL, locked_by = NULL, locked_reason = ?
             WHERE id = ?',
            ['解除: ' . $reason . ' (by user_id=' . $adminId . ')', $id]
        );
    }

    /**
     * 仕入先側ワークフロー: 対応中 → 受注 へ戻す(操作ミスのリカバリ)。
     * いつでも実行可。in_progress_at をクリア。
     */
    public static function revertToReceived(int $id): void
    {
        $db = Database::getInstance();
        $rec = $db->fetch('SELECT supplier_workflow_status, is_locked FROM inbound_records WHERE id = ?', [$id]);
        if ($rec === false) {
            throw new RuntimeException('対象の受注が見つかりません。');
        }
        if ((int)($rec['is_locked'] ?? 0) === 1) {
            throw new RuntimeException('案件がロック中のため操作できません。先方(自社管理者)にロック解除を依頼してください。');
        }
        if ($rec['supplier_workflow_status'] !== self::SWF_IN_PROGRESS) {
            throw new RuntimeException('「対応中」状態のみ受注に戻せます(現状: ' . $rec['supplier_workflow_status'] . ')');
        }
        $db->execute(
            'UPDATE inbound_records
             SET supplier_workflow_status = "received", in_progress_at = NULL
             WHERE id = ?',
            [$id]
        );
    }

    /**
     * 仕入先側ワークフロー: 出荷 → 対応中 へ戻す。
     * 自社側の入荷確認が完了している(status='received')場合は不可。
     * shipped_at をクリア。
     */
    public static function revertToInProgress(int $id): void
    {
        $db = Database::getInstance();
        $rec = $db->fetch('SELECT status, supplier_workflow_status, is_locked FROM inbound_records WHERE id = ?', [$id]);
        if ($rec === false) {
            throw new RuntimeException('対象の受注が見つかりません。');
        }
        if ((int)($rec['is_locked'] ?? 0) === 1) {
            throw new RuntimeException('案件がロック中のため操作できません。先方(自社管理者)にロック解除を依頼してください。');
        }
        if ($rec['supplier_workflow_status'] !== self::SWF_SHIPPED) {
            throw new RuntimeException('「出荷」状態のみ対応中に戻せます(現状: ' . $rec['supplier_workflow_status'] . ')');
        }
        if ($rec['status'] === self::STATUS_RECEIVED) {
            throw new RuntimeException('既にお取引先様で入荷確認が完了しているため、戻すことはできません。お取引先様にご連絡ください。');
        }
        $db->execute(
            'UPDATE inbound_records
             SET supplier_workflow_status = "in_progress", shipped_at = NULL
             WHERE id = ?',
            [$id]
        );
    }

    /** 発注を取消(status='ordered' のみ可)。在庫は変動しない。 */
    public static function cancel(int $id): void
    {
        $db = Database::getInstance();
        $rec = $db->fetch('SELECT status FROM inbound_records WHERE id = ?', [$id]);
        if ($rec === false) {
            throw new RuntimeException('対象の発注が見つかりません。');
        }
        if ($rec['status'] !== self::STATUS_ORDERED) {
            throw new RuntimeException('発注済み(未入荷)状態のみ取消可能です。');
        }
        $db->execute(
            'UPDATE inbound_records SET status = "cancelled" WHERE id = ?',
            [$id]
        );
    }
}
