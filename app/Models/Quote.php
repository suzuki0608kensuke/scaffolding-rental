<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Throwable;

class Quote
{
    public const TYPE_QUOTE   = 'quote';
    public const TYPE_INVOICE = 'invoice';

    public static function nextDocumentNo(string $type): string
    {
        $prefix = $type === self::TYPE_INVOICE ? 'I' : 'Q';
        $year = date('Y');
        $row = Database::getInstance()->fetch(
            'SELECT COUNT(*) AS c FROM quotes WHERE type = ? AND document_no LIKE ?',
            [$type, "{$prefix}-{$year}-%"]
        );
        $next = (int) ($row['c'] ?? 0) + 1;
        return sprintf('%s-%s-%05d', $prefix, $year, $next);
    }

    public static function findById(int $id): ?array
    {
        $row = Database::getInstance()->fetch(
            'SELECT * FROM quotes WHERE id = ?',
            [$id]
        );
        return $row !== false ? $row : null;
    }

    public static function findByReservation(int $reservationId): array
    {
        return Database::getInstance()->fetchAll(
            'SELECT * FROM quotes WHERE reservation_id = ? ORDER BY issued_date DESC, id DESC',
            [$reservationId]
        );
    }

    public static function findItems(int $quoteId): array
    {
        return Database::getInstance()->fetchAll(
            'SELECT * FROM quote_items WHERE quote_id = ? ORDER BY sort_order, id',
            [$quoteId]
        );
    }

    /**
     * @param array{
     *   type:string, reservation_id:int, issued_by:int, issued_date:string,
     *   valid_until?:?string, subtotal:int, transport_fee:int, extra_charge?:int,
     *   tax_rate:float, tax_amount:int, total_amount:int, applied_rules?:?array, note?:?string
     * } $data
     * @param list<array{material_id:?int, item_name:string, quantity:int, unit:?string, price_per_day:int, days:int, discount_rate?:float, amount:int, sort_order?:int}> $items
     */
    public static function create(array $data, array $items): int
    {
        $db = Database::getInstance();
        $owns = !$db->inTransaction();
        if ($owns) {
            $db->beginTransaction();
        }
        try {
            $documentNo = self::nextDocumentNo($data['type']);
            $db->execute(
                'INSERT INTO quotes
                 (document_no, type, reservation_id, issued_by, issued_date, valid_until,
                  subtotal, transport_fee, extra_charge, tax_rate, tax_amount, total_amount,
                  applied_rules, note)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $documentNo,
                    $data['type'],
                    $data['reservation_id'],
                    $data['issued_by'],
                    $data['issued_date'],
                    $data['valid_until'] ?? null,
                    $data['subtotal'],
                    $data['transport_fee'],
                    $data['extra_charge'] ?? 0,
                    $data['tax_rate'],
                    $data['tax_amount'],
                    $data['total_amount'],
                    isset($data['applied_rules']) ? json_encode($data['applied_rules'], JSON_UNESCAPED_UNICODE) : null,
                    $data['note'] ?? null,
                ]
            );
            $quoteId = (int) $db->lastInsertId();

            $sort = 0;
            foreach ($items as $it) {
                $db->execute(
                    'INSERT INTO quote_items
                     (quote_id, material_id, item_name, quantity, unit, price_per_day, days, discount_rate, amount, sort_order)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [
                        $quoteId,
                        $it['material_id'] ?? null,
                        $it['item_name'],
                        $it['quantity'],
                        $it['unit'] ?? null,
                        $it['price_per_day'],
                        $it['days'] ?? 1,
                        $it['discount_rate'] ?? 0,
                        $it['amount'],
                        $it['sort_order'] ?? $sort++,
                    ]
                );
            }

            if ($owns) {
                $db->commit();
            }
            return $quoteId;
        } catch (Throwable $e) {
            if ($owns) {
                $db->rollback();
            }
            throw $e;
        }
    }

    public static function setPdfPath(int $id, string $path): void
    {
        Database::getInstance()->execute(
            'UPDATE quotes SET pdf_path = ? WHERE id = ?',
            [$path, $id]
        );
    }
}
