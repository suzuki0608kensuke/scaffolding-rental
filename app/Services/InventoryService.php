<?php
/**
 * InventoryService — 在庫計算(★最重要)
 *
 * 設計方針: PD-2025-001 §3.1 / DB-2025-001 §4
 *   - 在庫は「期間 × 数量」の2軸で管理する
 *   - status IN ('pending','approved','lending') の予約を引当対象とする
 *   - 期間が1日でも重複する予約をすべてカウントする
 *   - approved_quantity が NULL(未承認)の場合は quantity(申請数量)で代用する
 *
 * 使用例:
 *   $svc = new InventoryService();
 *   $available = $svc->getAvailable(5, '2026-05-01', '2026-05-15');
 *   $all = $svc->getAllAvailable('2026-05-01', '2026-05-15');
 *   if (!$svc->checkAvailable(5, '2026-05-01', '2026-05-15', 100)) {
 *       throw new RuntimeException('在庫不足');
 *   }
 */

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class InventoryService
{
    /**
     * 指定期間における特定部材の利用可能在庫を返す。
     *
     * @param int      $materialId            部材 ID
     * @param string   $startDate             貸出開始日 'YYYY-MM-DD'
     * @param string   $endDate               貸出終了日 'YYYY-MM-DD'
     * @param int|null $excludeReservationId  自分自身を除外したい場合の予約 ID
     *                                        (予約編集時の「自分の引当数」を二重計上しないため)
     * @return int 利用可能数(0 を下回る場合も理論上はあり得る → クランプしない)
     */
    public function getAvailable(
        int $materialId,
        string $startDate,
        string $endDate,
        ?int $excludeReservationId = null
    ): int {
        $row = Database::getInstance()->fetch(
            'SELECT
                m.total_stock,
                COALESCE(SUM(COALESCE(ri.approved_quantity, ri.quantity)), 0) AS allocated
             FROM materials m
             LEFT JOIN reservation_items ri ON ri.material_id = m.id
             LEFT JOIN reservations r       ON r.id = ri.reservation_id
                AND r.status IN ("pending", "approved", "lending")
                AND r.end_date   >= ?
                AND r.start_date <= ?
                AND (? IS NULL OR r.id != ?)
             WHERE m.id = ?
             GROUP BY m.id, m.total_stock',
            [$startDate, $endDate, $excludeReservationId, $excludeReservationId, $materialId]
        );

        if ($row === false) {
            return 0;
        }
        return (int) $row['total_stock'] - (int) $row['allocated'];
    }

    /**
     * 全有効部材の利用可能在庫を一括取得する(在庫一覧 / Ajax 表示用)。
     *
     * @return array<int, array{
     *   id:int, name:string, code:?string, category:?string, unit:string,
     *   total_stock:int, allocated:int, available:int, default_price_per_day:int,
     *   image_path:?string
     * }>
     */
    public function getAllAvailable(string $startDate, string $endDate): array
    {
        $rows = Database::getInstance()->fetchAll(
            'SELECT
                m.id, m.name, m.code, m.category, m.unit,
                m.image_path, m.total_stock, m.default_price_per_day,
                COALESCE(SUM(COALESCE(ri.approved_quantity, ri.quantity)), 0) AS allocated
             FROM materials m
             LEFT JOIN reservation_items ri ON ri.material_id = m.id
             LEFT JOIN reservations r       ON r.id = ri.reservation_id
                AND r.status IN ("pending", "approved", "lending")
                AND r.end_date   >= ?
                AND r.start_date <= ?
             WHERE m.is_active = 1
             GROUP BY m.id, m.name, m.code, m.category, m.unit, m.image_path, m.total_stock, m.default_price_per_day
             ORDER BY m.category, m.name',
            [$startDate, $endDate]
        );

        return array_map(static function (array $r): array {
            $total = (int) $r['total_stock'];
            $alloc = (int) $r['allocated'];
            return [
                'id'                    => (int) $r['id'],
                'name'                  => (string) $r['name'],
                'code'                  => $r['code'] !== null ? (string) $r['code'] : null,
                'category'              => $r['category'] !== null ? (string) $r['category'] : null,
                'unit'                  => (string) $r['unit'],
                'total_stock'           => $total,
                'allocated'             => $alloc,
                'available'             => $total - $alloc,
                'default_price_per_day' => (int) $r['default_price_per_day'],
                'image_path'            => $r['image_path'] !== null ? (string) $r['image_path'] : null,
            ];
        }, $rows);
    }

    /**
     * 「いま現在」の在庫利用状況を部材ごとに集計する(管理画面の利用状況一覧用)。
     *
     * 集計内容:
     *   - currently_lent       : 実際に出庫中(reservations.status='lending')の lending_items 合計
     *   - currently_allocated  : 今日が予約期間中 かつ 承認済/申請中(まだ未出庫)の数量
     *   - upcoming_reserved    : 開始日が今日より未来の承認済/申請中 数量
     *   - available_now        : total_stock − currently_lent − currently_allocated
     *   - utilization_pct      : (currently_lent + currently_allocated) / total_stock * 100
     *
     * @return array<int, array{
     *   id:int, name:string, code:?string, category:?string, unit:string, image_path:?string,
     *   total_stock:int, currently_lent:int, currently_allocated:int, upcoming_reserved:int,
     *   available_now:int, utilization_pct:int, active_reservation_count:int
     * }>
     */
    public function getCurrentUtilization(): array
    {
        $today = date('Y-m-d');
        $rows = Database::getInstance()->fetchAll(
            'SELECT
                m.id, m.name, m.code, m.category, m.unit, m.image_path, m.total_stock,
                COALESCE((
                    SELECT SUM(li.quantity)
                    FROM lending_items li
                    JOIN lending_records lr ON lr.id = li.lending_record_id
                    JOIN reservations r     ON r.id = lr.reservation_id
                    WHERE li.material_id = m.id
                      AND r.status = "lending"
                ), 0) AS currently_lent,
                COALESCE((
                    SELECT SUM(COALESCE(ri.approved_quantity, ri.quantity))
                    FROM reservation_items ri
                    JOIN reservations r ON r.id = ri.reservation_id
                    WHERE ri.material_id = m.id
                      AND r.status IN ("pending","approved")
                      AND r.start_date <= ?
                      AND r.end_date   >= ?
                ), 0) AS currently_allocated,
                COALESCE((
                    SELECT SUM(COALESCE(ri.approved_quantity, ri.quantity))
                    FROM reservation_items ri
                    JOIN reservations r ON r.id = ri.reservation_id
                    WHERE ri.material_id = m.id
                      AND r.status IN ("pending","approved")
                      AND r.start_date > ?
                ), 0) AS upcoming_reserved,
                COALESCE((
                    SELECT COUNT(DISTINCT r.id)
                    FROM reservation_items ri
                    JOIN reservations r ON r.id = ri.reservation_id
                    WHERE ri.material_id = m.id
                      AND r.status IN ("pending","approved","lending")
                      AND r.end_date >= ?
                ), 0) AS active_reservation_count
             FROM materials m
             WHERE m.is_active = 1
             ORDER BY m.category, m.name',
            [$today, $today, $today, $today]
        );

        return array_map(static function (array $r): array {
            $total = (int) $r['total_stock'];
            $lent  = (int) $r['currently_lent'];
            $alloc = (int) $r['currently_allocated'];
            $upcoming = (int) $r['upcoming_reserved'];
            $available = $total - $lent - $alloc;
            $util = $total > 0 ? (int) round(($lent + $alloc) / $total * 100) : 0;
            return [
                'id'                       => (int) $r['id'],
                'name'                     => (string) $r['name'],
                'code'                     => $r['code'] !== null ? (string) $r['code'] : null,
                'category'                 => $r['category'] !== null ? (string) $r['category'] : null,
                'unit'                     => (string) $r['unit'],
                'image_path'               => $r['image_path'] !== null ? (string) $r['image_path'] : null,
                'total_stock'              => $total,
                'currently_lent'           => $lent,
                'currently_allocated'      => $alloc,
                'upcoming_reserved'        => $upcoming,
                'available_now'            => $available,
                'utilization_pct'          => $util,
                'active_reservation_count' => (int) $r['active_reservation_count'],
            ];
        }, $rows);
    }

    /**
     * 部材ごとに「現在貸出中の予約」一覧を返す(管理画面の「誰に何個」モーダル/詳細用)。
     *
     * @return array<int, array{
     *   reservation_id:int, reservation_no:string, customer_name:string, site_name:?string,
     *   quantity:int, start_date:string, end_date:string, lending_no:?string, lent_at:?string
     * }>
     */
    public function getActiveLendings(int $materialId): array
    {
        return Database::getInstance()->fetchAll(
            'SELECT r.id AS reservation_id, r.reservation_no,
                    c.company_name AS customer_name, s.name AS site_name,
                    li.quantity, r.start_date, r.end_date,
                    lr.lending_no, lr.lent_at
             FROM lending_items li
             JOIN lending_records lr ON lr.id = li.lending_record_id
             JOIN reservations r     ON r.id = lr.reservation_id
             JOIN customers c        ON c.id = r.customer_id
             LEFT JOIN sites s       ON s.id = r.site_id
             WHERE li.material_id = ?
               AND r.status = "lending"
             ORDER BY r.end_date ASC, r.id ASC',
            [$materialId]
        );
    }

    /**
     * 指定数量を確保できるかをチェックする(Controller の承認判定で使用)。
     *
     * 注意: この判定はアトミックではない。承認処理では呼び出し元で
     *       BEGIN → SELECT FOR UPDATE → このメソッド → UPDATE → COMMIT
     *       のフローを取り、競合を防止すること(PD-2025-001 §4.1)。
     */
    public function checkAvailable(
        int $materialId,
        string $startDate,
        string $endDate,
        int $quantity,
        ?int $excludeReservationId = null
    ): bool {
        return $this->getAvailable($materialId, $startDate, $endDate, $excludeReservationId) >= $quantity;
    }
}
