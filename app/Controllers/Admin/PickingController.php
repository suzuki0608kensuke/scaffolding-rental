<?php
/**
 * Admin / PickingController — 倉庫スタッフ向けピッキング画面
 *
 *   GET /admin/picking         本日(または指定範囲)の集荷予定
 *
 * 画面の用途:
 *   - 「今日どの部材を何個出せばよいか」を上部に集計表示(ロケ走り用)
 *   - 「どの現場に何を持っていくか」を下部に現場別カードで表示(積込み用)
 *   - そのまま [貸出登録へ] ボタンで搬出記録に遷移
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;

class PickingController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['staff', 'admin']);

        $range = (string) Request::get('range', 'today');
        [$start, $end, $rangeLabel] = $this->resolveRange($range);

        $reservations = $this->fetchApproved($start, $end);
        $totals       = $this->aggregateItems($reservations);

        $this->view('admin/picking/index', [
            'range'        => $range,
            'rangeLabel'   => $rangeLabel,
            'reservations' => $reservations,
            'totals'       => $totals,
            'routeUrl'     => self::buildRouteUrl($reservations),
        ]);
    }

    /**
     * @return array{0:?string,1:?string,2:string} [startDate, endDate, label]
     */
    private function resolveRange(string $range): array
    {
        $today    = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        switch ($range) {
            case 'tomorrow':
                return [$tomorrow, $tomorrow, '明日(' . $tomorrow . ')'];
            case 'week':
                return [$today, date('Y-m-d', strtotime('+7 days')), '今後7日間'];
            case 'all':
                return [null, null, 'すべての承認済'];
            case 'today':
            default:
                return [$today, $today, '本日(' . $today . ')'];
        }
    }

    private function fetchApproved(?string $startDate, ?string $endDate): array
    {
        $sql = 'SELECT r.*, c.company_name, c.phone AS customer_phone,
                       s.name AS site_name, s.address AS site_address,
                       s.contact_name AS site_contact_name, s.contact_phone AS site_contact_phone
                FROM reservations r
                JOIN customers c ON c.id = r.customer_id
                LEFT JOIN sites s ON s.id = r.site_id
                WHERE r.status = "approved"';
        $params = [];
        if ($startDate !== null && $endDate !== null) {
            $sql .= ' AND r.start_date BETWEEN ? AND ?';
            $params = [$startDate, $endDate];
        }
        $sql .= ' ORDER BY r.start_date ASC, r.id ASC';

        $reservations = Database::getInstance()->fetchAll($sql, $params);

        foreach ($reservations as &$r) {
            // 部材情報取得(置き場所順 → ピッキング動線最適化)
            $r['items'] = Database::getInstance()->fetchAll(
                'SELECT ri.id, ri.material_id, ri.quantity, ri.approved_quantity,
                        m.name AS material_name, m.code AS material_code,
                        m.category, m.unit, m.storage_location, m.image_path
                 FROM reservation_items ri
                 JOIN materials m ON m.id = ri.material_id
                 WHERE ri.reservation_id = ?
                 ORDER BY m.storage_location, m.category, m.name',
                [$r['id']]
            );
        }
        unset($r);

        return $reservations;
    }

    /**
     * 表示中の予約の現場住所から Google マップ ルート URL を組み立てる。
     * 出発地は環境変数 WAREHOUSE_ADDRESS(なければ汎用文字列)。
     */
    public static function buildRouteUrl(array $reservations): ?string
    {
        $addresses = [];
        foreach ($reservations as $r) {
            $addr = trim((string) ($r['site_address'] ?? ''));
            if ($addr !== '') {
                $addresses[] = $addr;
            }
        }
        if ($addresses === []) {
            return null;
        }
        $origin = (string) ($_ENV['WAREHOUSE_ADDRESS'] ?? '東京都千代田区千代田1-1');
        $destination = array_pop($addresses);
        $url = 'https://www.google.com/maps/dir/?api=1'
             . '&origin='      . urlencode($origin)
             . '&destination=' . urlencode($destination)
             . '&travelmode=driving';
        if ($addresses !== []) {
            $url .= '&waypoints=' . urlencode(implode('|', $addresses));
        }
        return $url;
    }

    /**
     * 表示中の予約全体で、部材ごとに必要数を合算する。
     * @return array<int, array{material_id:int, name:string, code:?string, category:?string, unit:string, qty:int, breakdown:list<array{no:string,qty:int}>}>
     */
    private function aggregateItems(array $reservations): array
    {
        $totals = [];
        foreach ($reservations as $r) {
            foreach ($r['items'] as $it) {
                $mid = (int) $it['material_id'];
                $qty = (int) ($it['approved_quantity'] ?? $it['quantity']);
                if (!isset($totals[$mid])) {
                    $totals[$mid] = [
                        'material_id' => $mid,
                        'name'        => (string) $it['material_name'],
                        'code'        => $it['material_code'] !== null ? (string) $it['material_code'] : null,
                        'category'    => $it['category']      !== null ? (string) $it['category']     : null,
                        'unit'        => (string) $it['unit'],
                        'qty'         => 0,
                        'breakdown'   => [],
                    ];
                }
                $totals[$mid]['qty'] += $qty;
                $totals[$mid]['breakdown'][] = [
                    'no'  => (string) $r['reservation_no'],
                    'qty' => $qty,
                ];
            }
        }
        uasort($totals, static fn(array $a, array $b): int =>
            strcmp(($a['category'] ?? '') . $a['name'], ($b['category'] ?? '') . $b['name']));
        return array_values($totals);
    }
}
