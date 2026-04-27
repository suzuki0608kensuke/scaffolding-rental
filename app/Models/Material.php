<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Throwable;

class Material
{
    public static function findAllActive(): array
    {
        return Database::getInstance()->fetchAll(
            'SELECT id, name, code, category, unit, storage_location, image_path, total_stock, default_price_per_day
             FROM materials
             WHERE is_active = 1
             ORDER BY storage_location, category, name'
        );
    }

    /** 管理画面用: 無効化済みも含めて全件取得(note 付き)。 */
    public static function findAll(): array
    {
        return Database::getInstance()->fetchAll(
            'SELECT id, name, code, category, unit, storage_location, image_path, total_stock, default_price_per_day, is_active, note, created_at, updated_at
             FROM materials
             ORDER BY is_active DESC, storage_location, category, name'
        );
    }

    public static function findById(int $id): ?array
    {
        $row = Database::getInstance()->fetch(
            'SELECT id, name, code, category, unit, storage_location, image_path, total_stock, default_price_per_day, is_active, note
             FROM materials
             WHERE id = ?
             LIMIT 1',
            [$id]
        );
        return $row !== false ? $row : null;
    }

    /** 部材コードからレコードを取得(ZIP 一括アップロードの自動マッチングで使用)。 */
    public static function findByCode(string $code): ?array
    {
        $row = Database::getInstance()->fetch(
            'SELECT id, name, code, category, unit, storage_location, image_path, total_stock, default_price_per_day, is_active, note
             FROM materials
             WHERE code = ?
             LIMIT 1',
            [$code]
        );
        return $row !== false ? $row : null;
    }

    /** 部材の画像パスのみ更新する(画像一括アップロードで使用)。 */
    public static function setImagePath(int $id, ?string $imagePath): void
    {
        Database::getInstance()->execute(
            'UPDATE materials SET image_path = ? WHERE id = ?',
            [$imagePath, $id]
        );
    }

    /** 部材コードの重複チェック(編集時は自分自身を除外)。 */
    public static function existsCode(?string $code, ?int $excludeId = null): bool
    {
        if ($code === null || $code === '') {
            return false;
        }
        $sql = 'SELECT id FROM materials WHERE code = ?';
        $params = [$code];
        if ($excludeId !== null) {
            $sql .= ' AND id != ?';
            $params[] = $excludeId;
        }
        return Database::getInstance()->fetch($sql . ' LIMIT 1', $params) !== false;
    }

    /**
     * 新規部材を作成する。
     * 初期在庫が >0 の場合、material_stocks に inbound 履歴を残す(設計の不変条件)。
     *
     * @param array{name:string, code:?string, category:?string, unit:string, total_stock:int, default_price_per_day:int, note:?string} $data
     */
    public static function create(array $data, ?int $performedBy = null): int
    {
        $db = Database::getInstance();
        $owns = !$db->inTransaction();
        if ($owns) {
            $db->beginTransaction();
        }
        try {
            $db->execute(
                'INSERT INTO materials (name, code, category, unit, storage_location, image_path, total_stock, default_price_per_day, is_active, note)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)',
                [
                    $data['name'],
                    $data['code']             ?? null,
                    $data['category']         ?? null,
                    $data['unit'],
                    $data['storage_location'] ?? null,
                    $data['image_path']       ?? null,
                    $data['total_stock'],
                    $data['default_price_per_day'],
                    $data['note']             ?? null,
                ]
            );
            $id = (int) $db->lastInsertId();

            // 初期在庫を在庫履歴に記録
            if ((int) $data['total_stock'] > 0) {
                $db->execute(
                    'INSERT INTO material_stocks (material_id, change_type, quantity, stock_after, reason, performed_by)
                     VALUES (?, "inbound", ?, ?, ?, ?)',
                    [$id, (int) $data['total_stock'], (int) $data['total_stock'], '新規部材登録時の初期在庫', $performedBy]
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

    /**
     * 部材情報を更新する。
     * 在庫数(total_stock)が変わった場合、material_stocks に adjustment 履歴を残す。
     */
    public static function update(int $id, array $data, ?int $performedBy = null): void
    {
        $db = Database::getInstance();
        $owns = !$db->inTransaction();
        if ($owns) {
            $db->beginTransaction();
        }
        try {
            $current = self::findById($id);
            if ($current === null) {
                throw new \RuntimeException("部材 ID {$id} が見つかりません");
            }

            $db->execute(
                'UPDATE materials
                 SET name = ?, code = ?, category = ?, unit = ?, storage_location = ?, image_path = ?,
                     total_stock = ?, default_price_per_day = ?,
                     is_active = ?, note = ?
                 WHERE id = ?',
                [
                    $data['name'],
                    $data['code']             ?? null,
                    $data['category']         ?? null,
                    $data['unit'],
                    $data['storage_location'] ?? null,
                    $data['image_path']       ?? null,
                    $data['total_stock'],
                    $data['default_price_per_day'],
                    $data['is_active'] ?? 1,
                    $data['note']             ?? null,
                    $id,
                ]
            );

            // 在庫数が変わったら履歴記録
            $newStock = (int) $data['total_stock'];
            $oldStock = (int) $current['total_stock'];
            if ($newStock !== $oldStock) {
                $delta = $newStock - $oldStock;
                $db->execute(
                    'INSERT INTO material_stocks (material_id, change_type, quantity, stock_after, reason, performed_by)
                     VALUES (?, "adjustment", ?, ?, ?, ?)',
                    [$id, $delta, $newStock, '管理画面からの在庫調整', $performedBy]
                );
            }

            if ($owns) {
                $db->commit();
            }
        } catch (Throwable $e) {
            if ($owns) {
                $db->rollback();
            }
            throw $e;
        }
    }

    /** 論理削除(is_active=0)。物理削除はしない。 */
    public static function softDelete(int $id): void
    {
        Database::getInstance()->execute(
            'UPDATE materials SET is_active = 0 WHERE id = ?',
            [$id]
        );
    }

    /** 棚卸し用: total_stock のみ直接更新(material_stocks 履歴は呼び出し側で記録すること)。 */
    public static function updateStock(int $id, int $newTotal): void
    {
        Database::getInstance()->execute(
            'UPDATE materials SET total_stock = ? WHERE id = ?',
            [$newTotal, $id]
        );
    }
}
