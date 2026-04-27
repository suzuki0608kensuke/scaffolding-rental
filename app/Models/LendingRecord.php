<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Throwable;

class LendingRecord
{
    public static function nextLendingNo(): string
    {
        $year = date('Y');
        $row = Database::getInstance()->fetch(
            'SELECT COUNT(*) AS c FROM lending_records WHERE lending_no LIKE ?',
            ["L-{$year}-%"]
        );
        return sprintf('L-%s-%05d', $year, ((int) ($row['c'] ?? 0)) + 1);
    }

    public static function findByReservation(int $reservationId): ?array
    {
        $row = Database::getInstance()->fetch(
            'SELECT * FROM lending_records WHERE reservation_id = ? LIMIT 1',
            [$reservationId]
        );
        return $row !== false ? $row : null;
    }

    public static function findItems(int $lendingRecordId): array
    {
        return Database::getInstance()->fetchAll(
            'SELECT li.*, m.name AS material_name, m.unit
             FROM lending_items li
             JOIN materials m ON m.id = li.material_id
             WHERE li.lending_record_id = ?',
            [$lendingRecordId]
        );
    }

    /**
     * @param array{reservation_id:int, lent_at:string, lent_by:int, receiver_name:?string, vehicle_no:?string, note:?string} $data
     * @param list<array{material_id:int, quantity:int, note?:?string}> $items
     */
    public static function create(array $data, array $items): int
    {
        $db = Database::getInstance();
        $owns = !$db->inTransaction();
        if ($owns) {
            $db->beginTransaction();
        }
        try {
            $no = self::nextLendingNo();
            $db->execute(
                'INSERT INTO lending_records
                 (reservation_id, lending_no, lent_at, lent_by, receiver_name, vehicle_no, note)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    $data['reservation_id'],
                    $no,
                    $data['lent_at'],
                    $data['lent_by'],
                    $data['receiver_name'] ?? null,
                    $data['vehicle_no']    ?? null,
                    $data['note']          ?? null,
                ]
            );
            $id = (int) $db->lastInsertId();

            foreach ($items as $it) {
                $db->execute(
                    'INSERT INTO lending_items (lending_record_id, material_id, quantity, note)
                     VALUES (?, ?, ?, ?)',
                    [$id, $it['material_id'], $it['quantity'], $it['note'] ?? null]
                );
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
