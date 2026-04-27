<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Supplier
{
    public static function findAllActive(): array
    {
        return Database::getInstance()->fetchAll(
            'SELECT id, name, name_kana, contact_name, phone, email
             FROM suppliers
             WHERE is_active = 1
             ORDER BY name_kana, name'
        );
    }

    public static function findAll(): array
    {
        // 有効(is_active=1)を先頭、無効(is_active=0)を末尾に固定
        return Database::getInstance()->fetchAll(
            'SELECT * FROM suppliers ORDER BY is_active DESC, name_kana ASC, name ASC'
        );
    }

    public static function findById(int $id): ?array
    {
        $row = Database::getInstance()->fetch(
            'SELECT * FROM suppliers WHERE id = ? LIMIT 1',
            [$id]
        );
        return $row !== false ? $row : null;
    }

    /**
     * @param array{name:string, name_kana:?string, postal_code:?string, address:?string,
     *              phone:?string, fax:?string, email:?string, contact_name:?string,
     *              payment_terms:?string, note:?string} $data
     */
    public static function create(array $data): int
    {
        $db = Database::getInstance();
        $db->execute(
            'INSERT INTO suppliers
             (name, name_kana, postal_code, address, phone, fax, email,
              contact_name, payment_terms, payment_method, closing_day,
              payment_offset_month, payment_day, note, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)',
            [
                $data['name'],
                $data['name_kana']            ?? null,
                $data['postal_code']          ?? null,
                $data['address']              ?? null,
                $data['phone']                ?? null,
                $data['fax']                  ?? null,
                $data['email']                ?? null,
                $data['contact_name']         ?? null,
                $data['payment_terms']        ?? null,
                $data['payment_method']       ?? 'closing_date',
                $data['closing_day']          ?? 31,
                $data['payment_offset_month'] ?? 1,
                $data['payment_day']          ?? 31,
                $data['note']                 ?? null,
            ]
        );
        return (int) $db->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        Database::getInstance()->execute(
            'UPDATE suppliers SET
                name=?, name_kana=?, postal_code=?, address=?, phone=?, fax=?, email=?,
                contact_name=?, payment_terms=?, payment_method=?, closing_day=?,
                payment_offset_month=?, payment_day=?, note=?, is_active=?
             WHERE id=?',
            [
                $data['name'],
                $data['name_kana']            ?? null,
                $data['postal_code']          ?? null,
                $data['address']              ?? null,
                $data['phone']                ?? null,
                $data['fax']                  ?? null,
                $data['email']                ?? null,
                $data['contact_name']         ?? null,
                $data['payment_terms']        ?? null,
                $data['payment_method']       ?? 'closing_date',
                $data['closing_day']          ?? 31,
                $data['payment_offset_month'] ?? 1,
                $data['payment_day']          ?? 31,
                $data['note']                 ?? null,
                $data['is_active']            ?? 1,
                $id,
            ]
        );
    }

    public static function softDelete(int $id): void
    {
        Database::getInstance()->execute(
            'UPDATE suppliers SET is_active = 0 WHERE id = ?',
            [$id]
        );
    }

    /**
     * 物理削除(完全削除)。
     *  - inbound_records.supplier_id は FK ON DELETE SET NULL → 過去の入荷履歴は残る
     *  - supplier_materials は FK ON DELETE CASCADE → 同時に削除される
     *
     * 復旧不可。本当に消してよい場合のみ呼ぶこと。
     */
    public static function hardDelete(int $id): void
    {
        Database::getInstance()->execute(
            'DELETE FROM suppliers WHERE id = ?',
            [$id]
        );
    }

    /** 仕入先がいくつ入荷を持つか(削除時の安全確認用)。 */
    public static function inboundCount(int $id): int
    {
        $row = Database::getInstance()->fetch(
            'SELECT COUNT(*) AS c FROM inbound_records WHERE supplier_id = ?',
            [$id]
        );
        return (int) ($row['c'] ?? 0);
    }

    /** 仕入先が取扱う部材マッピング数(物理削除時に同時削除される件数)。 */
    public static function materialCount(int $id): int
    {
        $row = Database::getInstance()->fetch(
            'SELECT COUNT(*) AS c FROM supplier_materials WHERE supplier_id = ?',
            [$id]
        );
        return (int) ($row['c'] ?? 0);
    }
}
