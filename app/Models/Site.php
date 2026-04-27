<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Site
{
    public static function findByCustomer(int $customerId): array
    {
        return Database::getInstance()->fetchAll(
            'SELECT id, name, postal_code, address, contact_name, contact_phone
             FROM sites
             WHERE customer_id = ? AND is_active = 1
             ORDER BY name',
            [$customerId]
        );
    }

    public static function findById(int $id): ?array
    {
        $row = Database::getInstance()->fetch(
            'SELECT * FROM sites WHERE id = ? LIMIT 1',
            [$id]
        );
        return $row !== false ? $row : null;
    }

    public static function create(
        int $customerId,
        string $name,
        ?string $postalCode = null,
        ?string $address = null,
        ?string $contactName = null,
        ?string $contactPhone = null,
        ?string $note = null
    ): int {
        $db = Database::getInstance();
        $db->execute(
            'INSERT INTO sites (customer_id, name, postal_code, address, contact_name, contact_phone, note)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$customerId, $name, $postalCode, $address, $contactName, $contactPhone, $note]
        );
        return (int) $db->lastInsertId();
    }

    /** 管理画面用: 無効化済も含めて顧客別に取得(予約件数付き) */
    public static function findAllByCustomer(int $customerId): array
    {
        return Database::getInstance()->fetchAll(
            'SELECT s.*,
                    (SELECT COUNT(*) FROM reservations WHERE site_id = s.id) AS reservation_count
             FROM sites s
             WHERE s.customer_id = ?
             ORDER BY s.is_active DESC, s.name',
            [$customerId]
        );
    }

    public static function update(int $id, array $data): void
    {
        Database::getInstance()->execute(
            'UPDATE sites SET name=?, postal_code=?, address=?, contact_name=?, contact_phone=?, note=?, is_active=?
             WHERE id=?',
            [
                $data['name'],
                $data['postal_code']   ?? null,
                $data['address']       ?? null,
                $data['contact_name']  ?? null,
                $data['contact_phone'] ?? null,
                $data['note']          ?? null,
                $data['is_active']     ?? 1,
                $id,
            ]
        );
    }

    public static function softDelete(int $id): void
    {
        Database::getInstance()->execute('UPDATE sites SET is_active = 0 WHERE id = ?', [$id]);
    }
}
