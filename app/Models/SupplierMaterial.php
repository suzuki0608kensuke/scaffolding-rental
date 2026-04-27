<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * SupplierMaterial — 仕入先 × 部材 マッピング
 *
 * 1部材は複数の仕入先から仕入可能。
 * findSuppliersForMaterial() は推奨フラグ → 単価 順で並べ、自然と「最良候補」が先頭に来る。
 */
class SupplierMaterial
{
    /**
     * 指定仕入先が取扱う全部材を取得(部材情報JOIN)
     * @return array
     */
    public static function findMaterialsBySupplier(int $supplierId): array
    {
        return Database::getInstance()->fetchAll(
            'SELECT sm.*, m.name AS material_name, m.code AS material_code,
                    m.category, m.unit, m.image_path, m.total_stock
             FROM supplier_materials sm
             JOIN materials m ON m.id = sm.material_id
             WHERE sm.supplier_id = ?
             ORDER BY m.category, m.name',
            [$supplierId]
        );
    }

    /**
     * 指定部材の仕入先候補一覧。推奨 → 単価安い → 納期短い 順。
     * 「どこに発注すべきか」のレコメンドソース。
     */
    public static function findSuppliersForMaterial(int $materialId): array
    {
        return Database::getInstance()->fetchAll(
            'SELECT sm.*, s.name AS supplier_name, s.contact_name, s.phone, s.email,
                    s.is_active AS supplier_active
             FROM supplier_materials sm
             JOIN suppliers s ON s.id = sm.supplier_id
             WHERE sm.material_id = ?
             ORDER BY sm.is_preferred DESC, sm.unit_price ASC, sm.lead_time_days ASC',
            [$materialId]
        );
    }

    public static function findById(int $id): ?array
    {
        $row = Database::getInstance()->fetch(
            'SELECT * FROM supplier_materials WHERE id = ?',
            [$id]
        );
        return $row !== false ? $row : null;
    }

    public static function findBySupplierAndMaterial(int $supplierId, int $materialId): ?array
    {
        $row = Database::getInstance()->fetch(
            'SELECT * FROM supplier_materials WHERE supplier_id = ? AND material_id = ?',
            [$supplierId, $materialId]
        );
        return $row !== false ? $row : null;
    }

    /**
     * @param array{supplier_id:int, material_id:int, supplier_code:?string, unit_price:int,
     *              lead_time_days:?int, min_order_qty:?int, is_preferred:int, note:?string} $data
     */
    public static function create(array $data): int
    {
        $db = Database::getInstance();
        // is_preferred を新規で 1 にした場合、同じ部材の他レコードを 0 に
        if (!empty($data['is_preferred'])) {
            $db->execute(
                'UPDATE supplier_materials SET is_preferred = 0 WHERE material_id = ?',
                [$data['material_id']]
            );
        }
        $db->execute(
            'INSERT INTO supplier_materials
             (supplier_id, material_id, supplier_code, unit_price, lead_time_days,
              min_order_qty, is_preferred, note)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['supplier_id'], $data['material_id'],
                $data['supplier_code']  ?? null,
                $data['unit_price'],
                $data['lead_time_days'] ?? null,
                $data['min_order_qty']  ?? null,
                (int) ($data['is_preferred'] ?? 0),
                $data['note'] ?? null,
            ]
        );
        return (int) $db->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $db = Database::getInstance();
        if (!empty($data['is_preferred'])) {
            // 同じ部材の他レコードの推奨フラグを下ろす
            $db->execute(
                'UPDATE supplier_materials SET is_preferred = 0 WHERE material_id = ? AND id != ?',
                [$data['material_id'], $id]
            );
        }
        $db->execute(
            'UPDATE supplier_materials SET
                supplier_code = ?, unit_price = ?, lead_time_days = ?,
                min_order_qty = ?, is_preferred = ?, note = ?
             WHERE id = ?',
            [
                $data['supplier_code']  ?? null,
                $data['unit_price'],
                $data['lead_time_days'] ?? null,
                $data['min_order_qty']  ?? null,
                (int) ($data['is_preferred'] ?? 0),
                $data['note'] ?? null,
                $id,
            ]
        );
    }

    public static function delete(int $id): void
    {
        Database::getInstance()->execute(
            'DELETE FROM supplier_materials WHERE id = ?',
            [$id]
        );
    }

    /** 入荷登録時に「最終発注日時」を更新する。 */
    public static function touchLastOrdered(int $supplierId, int $materialId): void
    {
        Database::getInstance()->execute(
            'UPDATE supplier_materials SET last_ordered_at = NOW()
             WHERE supplier_id = ? AND material_id = ?',
            [$supplierId, $materialId]
        );
    }

    /** 仕入先が取扱う部材数。 */
    public static function countBySupplier(int $supplierId): int
    {
        $row = Database::getInstance()->fetch(
            'SELECT COUNT(*) AS c FROM supplier_materials WHERE supplier_id = ?',
            [$supplierId]
        );
        return (int) ($row['c'] ?? 0);
    }
}
