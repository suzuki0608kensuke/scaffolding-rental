<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Throwable;

class ReturnRecord
{
    public static function nextReturnNo(): string
    {
        $year = date('Y');
        $row = Database::getInstance()->fetch(
            'SELECT COUNT(*) AS c FROM return_records WHERE return_no LIKE ?',
            ["RT-{$year}-%"]
        );
        return sprintf('RT-%s-%05d', $year, ((int) ($row['c'] ?? 0)) + 1);
    }

    public static function findByReservation(int $reservationId): ?array
    {
        $row = Database::getInstance()->fetch(
            'SELECT * FROM return_records WHERE reservation_id = ? LIMIT 1',
            [$reservationId]
        );
        return $row !== false ? $row : null;
    }

    public static function findItems(int $returnRecordId): array
    {
        return Database::getInstance()->fetchAll(
            'SELECT ri.*, m.name AS material_name, m.unit
             FROM return_items ri
             JOIN materials m ON m.id = ri.material_id
             WHERE ri.return_record_id = ?',
            [$returnRecordId]
        );
    }

    /**
     * @param array{reservation_id:int, returned_at:string, received_by:int, extra_charge:int, damage_note:?string, note:?string} $data
     * @param list<array{material_id:int, quantity:int, item_condition:string, extra_charge?:int, note?:?string}> $items
     */
    public static function create(array $data, array $items): int
    {
        $db = Database::getInstance();
        $owns = !$db->inTransaction();
        if ($owns) {
            $db->beginTransaction();
        }
        try {
            $no = self::nextReturnNo();
            $db->execute(
                'INSERT INTO return_records
                 (reservation_id, return_no, returned_at, received_by, extra_charge, damage_note, note)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    $data['reservation_id'],
                    $no,
                    $data['returned_at'],
                    $data['received_by'],
                    $data['extra_charge'],
                    $data['damage_note'] ?? null,
                    $data['note']        ?? null,
                ]
            );
            $id = (int) $db->lastInsertId();

            foreach ($items as $it) {
                $db->execute(
                    'INSERT INTO return_items
                     (return_record_id, material_id, quantity, item_condition, extra_charge, note)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    [
                        $id,
                        $it['material_id'],
                        $it['quantity'],
                        $it['item_condition'],
                        $it['extra_charge'] ?? 0,
                        $it['note']         ?? null,
                    ]
                );

                // 損傷 / 紛失 → 在庫から減算 + material_stocks に履歴
                $cond = (string) $it['item_condition'];
                if ($cond === 'damaged' || $cond === 'lost') {
                    $changeType = ($cond === 'lost') ? 'loss' : 'disposal';
                    $reason     = ($cond === 'lost') ? '返却時 紛失' : '返却時 損傷(廃棄)';
                    $qty        = (int) $it['quantity'];

                    // 物理在庫を減らす(0 を下回らないようガード)
                    $db->execute(
                        'UPDATE materials SET total_stock = GREATEST(total_stock - ?, 0) WHERE id = ?',
                        [$qty, $it['material_id']]
                    );
                    $stock = $db->fetch('SELECT total_stock FROM materials WHERE id = ?', [$it['material_id']]);
                    $db->execute(
                        'INSERT INTO material_stocks
                         (material_id, change_type, quantity, stock_after, reason, performed_by)
                         VALUES (?, ?, ?, ?, ?, ?)',
                        [
                            $it['material_id'],
                            $changeType,
                            -$qty,                      // 負の値で減少を表現
                            (int) ($stock['total_stock'] ?? 0),
                            $reason,
                            $data['received_by'] ?? null,
                        ]
                    );
                }
            }

            if ($owns) {
                $db->commit();
            }
            return $id;
        } catch (Throwable $e) {
            if ($owns) {
                $db->rollback();
            }
            throw $e;
        }
    }
}
