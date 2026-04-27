<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Customer
{
    public static function findAll(): array
    {
        return Database::getInstance()->fetchAll(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM reservations WHERE customer_id = c.id) AS reservation_count,
                    (SELECT COUNT(*) FROM sites        WHERE customer_id = c.id AND is_active = 1) AS site_count,
                    (SELECT COUNT(*) FROM users        WHERE customer_id = c.id AND role = "customer" AND is_active = 1) AS user_count
             FROM customers c
             ORDER BY c.is_active DESC, c.company_kana ASC, c.company_name ASC'
        );
    }

    public static function findAllActive(): array
    {
        return Database::getInstance()->fetchAll(
            'SELECT id, company_name, company_kana, phone, email
             FROM customers WHERE is_active = 1 ORDER BY company_kana, company_name'
        );
    }

    public static function findById(int $id): ?array
    {
        $row = Database::getInstance()->fetch(
            'SELECT * FROM customers WHERE id = ? LIMIT 1', [$id]
        );
        return $row !== false ? $row : null;
    }

    /**
     * @param array{company_name:string, company_kana:?string, postal_code:?string, address:?string,
     *              phone:?string, fax:?string, email:?string, credit_limit:?int, payment_terms:?string, note:?string} $data
     */
    public static function create(array $data): int
    {
        $db = Database::getInstance();
        $db->execute(
            'INSERT INTO customers
             (company_name, company_kana, postal_code, address, phone, fax, email, credit_limit, payment_terms, note, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)',
            [
                $data['company_name'],
                $data['company_kana']  ?? null,
                $data['postal_code']   ?? null,
                $data['address']       ?? null,
                $data['phone']         ?? null,
                $data['fax']           ?? null,
                $data['email']         ?? null,
                $data['credit_limit']  ?? null,
                $data['payment_terms'] ?? null,
                $data['note']          ?? null,
            ]
        );
        return (int) $db->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        Database::getInstance()->execute(
            'UPDATE customers SET
                company_name=?, company_kana=?, postal_code=?, address=?, phone=?, fax=?, email=?,
                credit_limit=?, payment_terms=?, note=?, is_active=?
             WHERE id=?',
            [
                $data['company_name'],
                $data['company_kana']  ?? null,
                $data['postal_code']   ?? null,
                $data['address']       ?? null,
                $data['phone']         ?? null,
                $data['fax']           ?? null,
                $data['email']         ?? null,
                $data['credit_limit']  ?? null,
                $data['payment_terms'] ?? null,
                $data['note']          ?? null,
                $data['is_active']     ?? 1,
                $id,
            ]
        );
    }

    public static function softDelete(int $id): void
    {
        Database::getInstance()->execute(
            'UPDATE customers SET is_active = 0 WHERE id = ?', [$id]
        );
    }

    /** 顧客に紐づく予約件数(削除可否判定用) */
    public static function reservationCount(int $id): int
    {
        $row = Database::getInstance()->fetch(
            'SELECT COUNT(*) AS c FROM reservations WHERE customer_id = ?', [$id]
        );
        return (int) ($row['c'] ?? 0);
    }
}
