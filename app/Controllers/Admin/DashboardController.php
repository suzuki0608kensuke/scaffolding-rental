<?php
/**
 * Admin / DashboardController — 管理ダッシュボード (A-02)
 *
 *   GET /admin   承認待ち件数 / 本日の作業 / 最近の予約 を一覧表示
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Models\Reservation;

class DashboardController extends Controller
{
    /** ダッシュボードのレイアウトパターン(a=標準カード / b=コンパクト / c=ビジュアル大) */
    private const VALID_LAYOUTS = ['a', 'b', 'c'];
    private const LAYOUT_COOKIE = 'dashboard_layout';

    public function index(): void
    {
        Auth::requireRole(['staff', 'admin']);

        // レイアウト選択: ?layout=a|b|c で切替 → cookie に保存(1年)
        // ※ 変数名は $dashLayout(view() メソッドの $layout 引数との衝突回避)
        $layoutParam = (string) Request::get('layout', '');
        if (in_array($layoutParam, self::VALID_LAYOUTS, true)) {
            setcookie(self::LAYOUT_COOKIE, $layoutParam, [
                'expires'  => time() + 86400 * 365,
                'path'     => '/',
                'samesite' => 'Lax',
                'httponly' => false,
            ]);
            $dashLayout = $layoutParam;
        } else {
            $dashLayout = $_COOKIE[self::LAYOUT_COOKIE] ?? 'a';
            if (!in_array($dashLayout, self::VALID_LAYOUTS, true)) $dashLayout = 'a';
        }

        $db = \App\Core\Database::getInstance();
        $todayWork = Reservation::countTodayWork();

        // KPI 集計(1 クエリで取得)
        $statusCounts = $db->fetchAll(
            'SELECT status, COUNT(*) AS c FROM reservations GROUP BY status'
        );
        $byStatus = [];
        foreach ($statusCounts as $row) {
            $byStatus[$row['status']] = (int) $row['c'];
        }

        $materialCount = (int) ($db->fetch('SELECT COUNT(*) AS c FROM materials WHERE is_active = 1')['c'] ?? 0);
        $customerCount = (int) ($db->fetch('SELECT COUNT(*) AS c FROM customers WHERE is_active = 1')['c'] ?? 0);

        $stats = [
            'pending'       => $byStatus['pending']   ?? 0,
            'approved'      => $byStatus['approved']  ?? 0,
            'lending'       => $byStatus['lending']   ?? 0,
            'returned'      => $byStatus['returned']  ?? 0,
            'today_lending' => $todayWork['lending'],
            'today_return'  => $todayWork['return'],
            'materials'     => $materialCount,
            'customers'     => $customerCount,
            'total'         => array_sum($byStatus),
        ];

        $pending = Reservation::findByStatus('pending', 5);
        $lending = Reservation::findByStatus('lending', 5);

        $this->view('admin/dashboard/index', [
            'user'       => Auth::getUser(),
            'stats'      => $stats,
            'pending'    => $pending,
            'lending'    => $lending,
            'dashLayout' => $dashLayout,
        ]);
    }
}
