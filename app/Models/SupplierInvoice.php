<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Throwable;

/**
 * SupplierInvoice — 仕入先から受領した請求書(自社の支払い対象)
 *
 * status:
 *   issued    : 受領済み・未払い
 *   paid      : 支払い済み
 *   cancelled : 取消(誤入力等)
 */
class SupplierInvoice
{
    public const STATUS_ISSUED    = 'issued';
    public const STATUS_PAID      = 'paid';
    public const STATUS_CANCELLED = 'cancelled';

    public static function findById(int $id): ?array
    {
        $row = Database::getInstance()->fetch(
            'SELECT si.*, s.name AS supplier_name, s.payment_method AS supplier_payment_method,
                    u.name AS paid_by_name
             FROM supplier_invoices si
             JOIN suppliers s ON s.id = si.supplier_id
             LEFT JOIN users u ON u.id = si.paid_by
             WHERE si.id = ?',
            [$id]
        );
        return $row !== false ? $row : null;
    }

    public static function findItems(int $invoiceId): array
    {
        return Database::getInstance()->fetchAll(
            'SELECT * FROM supplier_invoice_items WHERE supplier_invoice_id = ? ORDER BY id',
            [$invoiceId]
        );
    }

    public static function findRecent(?string $status = null, int $limit = 100): array
    {
        $sql = 'SELECT si.*, s.name AS supplier_name, s.payment_method AS supplier_payment_method,
                       u.name AS paid_by_name
                FROM supplier_invoices si
                JOIN suppliers s ON s.id = si.supplier_id
                LEFT JOIN users u ON u.id = si.paid_by';
        $params = [];
        if ($status !== null && $status !== '') {
            $sql .= ' WHERE si.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY si.due_date ASC, si.id DESC LIMIT ' . (int) $limit;
        return Database::getInstance()->fetchAll($sql, $params);
    }

    /** 指定 supplier_id の請求書一覧。 */
    public static function findRecentBySupplier(int $supplierId, ?string $status = null, int $limit = 100): array
    {
        $sql = 'SELECT si.*, s.name AS supplier_name,
                       u.name AS paid_by_name
                FROM supplier_invoices si
                JOIN suppliers s ON s.id = si.supplier_id
                LEFT JOIN users u ON u.id = si.paid_by
                WHERE si.supplier_id = ?';
        $params = [$supplierId];
        if ($status !== null && $status !== '') {
            $sql .= ' AND si.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY si.issued_date DESC, si.id DESC LIMIT ' . (int) $limit;
        return Database::getInstance()->fetchAll($sql, $params);
    }

    /** 指定 supplier_id のステータス別集計(件数+金額)。 */
    public static function countByStatusForSupplier(int $supplierId): array
    {
        $rows = Database::getInstance()->fetchAll(
            'SELECT status, COUNT(*) AS c, COALESCE(SUM(total_amount),0) AS total
             FROM supplier_invoices WHERE supplier_id = ? GROUP BY status',
            [$supplierId]
        );
        $out = [
            'issued'    => ['count' => 0, 'total' => 0],
            'paid'      => ['count' => 0, 'total' => 0],
            'cancelled' => ['count' => 0, 'total' => 0],
        ];
        foreach ($rows as $r) {
            $out[$r['status']] = ['count' => (int) $r['c'], 'total' => (int) $r['total']];
        }
        return $out;
    }

    public static function countByStatus(): array
    {
        $rows = Database::getInstance()->fetchAll(
            'SELECT status, COUNT(*) AS c, COALESCE(SUM(total_amount),0) AS total
             FROM supplier_invoices GROUP BY status'
        );
        $out = [
            'issued'    => ['count' => 0, 'total' => 0],
            'paid'      => ['count' => 0, 'total' => 0],
            'cancelled' => ['count' => 0, 'total' => 0],
        ];
        foreach ($rows as $r) {
            $out[$r['status']] = ['count' => (int) $r['c'], 'total' => (int) $r['total']];
        }
        return $out;
    }

    /** 期日が今日以前で未払いのもの(支払い遅延)。 */
    public static function findOverdue(int $limit = 50): array
    {
        return Database::getInstance()->fetchAll(
            'SELECT si.*, s.name AS supplier_name
             FROM supplier_invoices si
             JOIN suppliers s ON s.id = si.supplier_id
             WHERE si.status = "issued" AND si.due_date <= CURDATE()
             ORDER BY si.due_date ASC LIMIT ' . (int) $limit
        );
    }

    /**
     * @param array{supplier_id:int, invoice_no:?string, issued_date:string, due_date:string,
     *              subtotal:int, tax_rate:float, tax_amount:int, total_amount:int, note:?string} $data
     * @param list<array{description:string, quantity:int, unit_price:int, amount:int, inbound_record_id:?int, note?:?string}> $items
     */
    public static function create(array $data, array $items): int
    {
        $db = Database::getInstance();
        $owns = !$db->inTransaction();
        if ($owns) $db->beginTransaction();
        try {
            $db->execute(
                'INSERT INTO supplier_invoices
                 (supplier_id, invoice_no, issued_date, due_date,
                  subtotal, tax_rate, tax_amount, total_amount, status, note)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, "issued", ?)',
                [
                    $data['supplier_id'],
                    $data['invoice_no']   ?? null,
                    $data['issued_date'],
                    $data['due_date'],
                    $data['subtotal'],
                    $data['tax_rate'],
                    $data['tax_amount'],
                    $data['total_amount'],
                    $data['note'] ?? null,
                ]
            );
            $id = (int) $db->lastInsertId();
            foreach ($items as $it) {
                $db->execute(
                    'INSERT INTO supplier_invoice_items
                     (supplier_invoice_id, inbound_record_id, description, quantity, unit_price, amount, note)
                     VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [
                        $id,
                        $it['inbound_record_id'] ?? null,
                        $it['description'],
                        $it['quantity'],
                        $it['unit_price'],
                        $it['amount'],
                        $it['note'] ?? null,
                    ]
                );
            }
            if ($owns) $db->commit();
            return $id;
        } catch (Throwable $e) {
            if ($owns) $db->rollback();
            throw $e;
        }
    }

    /** 支払い済みにマーク。method = 'per_transaction' or 'closing_date'。 */
    public static function markPaid(int $id, int $paidBy, string $method): void
    {
        Database::getInstance()->execute(
            'UPDATE supplier_invoices
             SET status = "paid", paid_at = NOW(), paid_by = ?, payment_method = ?
             WHERE id = ? AND status = "issued"',
            [$paidBy, $method, $id]
        );
    }

    public static function cancel(int $id): void
    {
        Database::getInstance()->execute(
            'UPDATE supplier_invoices SET status = "cancelled" WHERE id = ? AND status = "issued"',
            [$id]
        );
    }

    /**
     * 支払期日を仕入先の支払条件から自動算出する。
     *  - per_transaction: 請求受領日 + 7日(目安)
     *  - closing_date   : 請求受領日が締め日以前なら当月、以降なら翌月締めとして、payment_offset_month + payment_day で算出
     */
    public static function calculateDueDate(string $issuedDate, array $supplier): string
    {
        $issued = new \DateTimeImmutable($issuedDate);
        if (($supplier['payment_method'] ?? 'closing_date') === 'per_transaction') {
            return $issued->modify('+7 days')->format('Y-m-d');
        }
        $closingDay = (int) ($supplier['closing_day']          ?? 31);
        $offset     = (int) ($supplier['payment_offset_month'] ?? 1);
        $payDay     = (int) ($supplier['payment_day']          ?? 31);

        // 当月の締め日
        $year  = (int) $issued->format('Y');
        $month = (int) $issued->format('m');
        $day   = (int) $issued->format('d');
        $monthLastDay = (int) $issued->format('t');
        $closingThisMonth = min($closingDay, $monthLastDay);

        // 締め日を超えていれば翌月締めへ
        if ($day > $closingThisMonth) {
            $month++;
            if ($month > 12) { $month = 1; $year++; }
        }
        // 支払月 = 締め月 + offset
        $payMonth = $month + $offset;
        $payYear  = $year;
        while ($payMonth > 12) { $payMonth -= 12; $payYear++; }

        // 支払月の末日と比較してクランプ
        $payMonthLast = (int) (new \DateTimeImmutable(sprintf('%04d-%02d-01', $payYear, $payMonth)))->format('t');
        $finalDay = min($payDay, $payMonthLast);
        return sprintf('%04d-%02d-%02d', $payYear, $payMonth, $finalDay);
    }
}
