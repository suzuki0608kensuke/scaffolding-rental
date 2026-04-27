<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Throwable;

class Reservation
{
    public const STATUS_PENDING   = 'pending';
    public const STATUS_APPROVED  = 'approved';
    public const STATUS_REJECTED  = 'rejected';
    public const STATUS_LENDING   = 'lending';
    public const STATUS_RETURNED  = 'returned';
    public const STATUS_CANCELLED = 'cancelled';

    /** R-2025-00001 形式の予約番号を採番。 */
    public static function nextReservationNo(): string
    {
        $year = date('Y');
        $row = Database::getInstance()->fetch(
            'SELECT COUNT(*) AS c FROM reservations WHERE reservation_no LIKE ?',
            ["R-{$year}-%"]
        );
        $next = (int) ($row['c'] ?? 0) + 1;
        return sprintf('R-%s-%05d', $year, $next);
    }

    public static function findById(int $id): ?array
    {
        $row = Database::getInstance()->fetch(
            'SELECT r.*, c.company_name, s.name AS site_name
             FROM reservations r
             LEFT JOIN customers c ON c.id = r.customer_id
             LEFT JOIN sites     s ON s.id = r.site_id
             WHERE r.id = ?',
            [$id]
        );
        return $row !== false ? $row : null;
    }

    public static function findByCustomer(int $customerId, ?string $status = null): array
    {
        $sql = 'SELECT r.id, r.reservation_no, r.status, r.start_date, r.end_date,
                       r.transport_fee, r.created_at, s.name AS site_name
                FROM reservations r
                LEFT JOIN sites s ON s.id = r.site_id
                WHERE r.customer_id = ?';
        $params = [$customerId];
        if ($status !== null) {
            $sql .= ' AND r.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY r.created_at DESC';
        return Database::getInstance()->fetchAll($sql, $params);
    }

    public static function findOwned(int $id, int $customerId): ?array
    {
        $row = Database::getInstance()->fetch(
            'SELECT r.*, s.name AS site_name
             FROM reservations r
             LEFT JOIN sites s ON s.id = r.site_id
             WHERE r.id = ? AND r.customer_id = ? LIMIT 1',
            [$id, $customerId]
        );
        return $row !== false ? $row : null;
    }

    public static function findItems(int $reservationId): array
    {
        return Database::getInstance()->fetchAll(
            'SELECT ri.*, m.name AS material_name, m.code AS material_code, m.unit
             FROM reservation_items ri
             JOIN materials m ON m.id = ri.material_id
             WHERE ri.reservation_id = ?
             ORDER BY ri.id',
            [$reservationId]
        );
    }

    public static function findByStatus(string $status, int $limit = 100): array
    {
        return Database::getInstance()->fetchAll(
            'SELECT r.*, c.company_name, s.name AS site_name
             FROM reservations r
             LEFT JOIN customers c ON c.id = r.customer_id
             LEFT JOIN sites     s ON s.id = r.site_id
             WHERE r.status = ?
             ORDER BY r.created_at DESC
             LIMIT ' . (int) $limit,
            [$status]
        );
    }

    /**
     * 指定期間に重なる予約を取得する(ガントチャート表示用)。
     * 期間に1日でも重なれば対象。status フィルタも可。
     *
     * @param string|null $statusFilter null=全件 / 'active'=pending+approved+lending / 個別ステータス
     */
    public static function findInDateRange(string $rangeStart, string $rangeEnd, ?string $statusFilter = null): array
    {
        $sql = 'SELECT r.*, c.company_name, s.name AS site_name
                FROM reservations r
                LEFT JOIN customers c ON c.id = r.customer_id
                LEFT JOIN sites     s ON s.id = r.site_id
                WHERE r.end_date >= ? AND r.start_date <= ?';
        $params = [$rangeStart, $rangeEnd];

        if ($statusFilter === 'active') {
            $sql .= ' AND r.status IN ("pending","approved","lending")';
        } elseif ($statusFilter !== null && $statusFilter !== '') {
            $sql .= ' AND r.status = ?';
            $params[] = $statusFilter;
        }
        $sql .= ' ORDER BY r.start_date ASC, r.id ASC';
        return Database::getInstance()->fetchAll($sql, $params);
    }

    /**
     * Reservation + items を1トランザクションで作成する。
     *
     * @param array{customer_id:int, site_id:?int, requested_by:int, start_date:string, end_date:string, transport_fee:int, note:?string} $data
     * @param list<array{material_id:int, quantity:int, price_per_day:int}> $items
     */
    public static function create(array $data, array $items): int
    {
        $db = Database::getInstance();
        $owns = !$db->inTransaction();   // 外側にトランザクションが無いときだけ自分で開始する
        if ($owns) {
            $db->beginTransaction();
        }
        try {
            $reservationNo = self::nextReservationNo();
            $db->execute(
                'INSERT INTO reservations
                 (reservation_no, customer_id, site_id, requested_by, status,
                  start_date, end_date, transport_fee, note)
                 VALUES (?, ?, ?, ?, "pending", ?, ?, ?, ?)',
                [
                    $reservationNo,
                    $data['customer_id'],
                    $data['site_id'] ?? null,
                    $data['requested_by'],
                    $data['start_date'],
                    $data['end_date'],
                    $data['transport_fee'] ?? 0,
                    $data['note'] ?? null,
                ]
            );
            $reservationId = (int) $db->lastInsertId();

            foreach ($items as $it) {
                $db->execute(
                    'INSERT INTO reservation_items
                     (reservation_id, material_id, quantity, price_per_day)
                     VALUES (?, ?, ?, ?)',
                    [$reservationId, $it['material_id'], $it['quantity'], $it['price_per_day']]
                );
            }

            if ($owns) {
                $db->commit();
            }
            return $reservationId;
        } catch (Throwable $e) {
            if ($owns) {
                $db->rollback();
            }
            throw $e;
        }
    }

    public static function updateStatus(int $id, string $status, ?int $approvedBy = null, ?string $rejectedReason = null): void
    {
        Database::getInstance()->execute(
            'UPDATE reservations
             SET status = ?, approved_by = COALESCE(?, approved_by), rejected_reason = COALESCE(?, rejected_reason)
             WHERE id = ?',
            [$status, $approvedBy, $rejectedReason, $id]
        );
    }

    public static function setApprovedQuantity(int $itemId, int $approvedQuantity): void
    {
        Database::getInstance()->execute(
            'UPDATE reservation_items SET approved_quantity = ? WHERE id = ?',
            [$approvedQuantity, $itemId]
        );
    }

    public static function setActualStartDate(int $id, string $date): void
    {
        Database::getInstance()->execute(
            'UPDATE reservations SET actual_start_date = ? WHERE id = ?',
            [$date, $id]
        );
    }

    public static function setActualEndDate(int $id, string $date): void
    {
        Database::getInstance()->execute(
            'UPDATE reservations SET actual_end_date = ? WHERE id = ?',
            [$date, $id]
        );
    }

    public static function countPending(): int
    {
        $row = Database::getInstance()->fetch(
            'SELECT COUNT(*) AS c FROM reservations WHERE status = "pending"'
        );
        return (int) ($row['c'] ?? 0);
    }

    public static function countTodayWork(): array
    {
        $today = date('Y-m-d');
        $lend = Database::getInstance()->fetch(
            'SELECT COUNT(*) AS c FROM reservations
             WHERE status = "approved" AND start_date = ?',
            [$today]
        );
        $ret = Database::getInstance()->fetch(
            'SELECT COUNT(*) AS c FROM reservations
             WHERE status = "lending" AND end_date = ?',
            [$today]
        );
        return [
            'lending' => (int) ($lend['c'] ?? 0),
            'return'  => (int) ($ret['c'] ?? 0),
        ];
    }
}
