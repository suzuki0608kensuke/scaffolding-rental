<?php
/**
 * Admin / InventoryController — 在庫利用状況一覧(管理画面)
 *
 *   GET /admin/inventory                 全部材の利用状況一覧
 *   GET /admin/inventory/{id}/lendings   ある部材の現在貸出中 一覧(モーダル/ページ)
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Models\Material;
use App\Services\InventoryService;

class InventoryController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['staff', 'admin']);
        $svc = new InventoryService();
        $rows = $svc->getCurrentUtilization();

        // カテゴリ別集計(チップ用)
        $catCounts = [];
        foreach ($rows as $r) {
            $c = $r['category'] ?? '—';
            $catCounts[$c] = ($catCounts[$c] ?? 0) + 1;
        }
        ksort($catCounts);

        // 全体サマリ
        $sumTotal = 0; $sumLent = 0; $sumAlloc = 0;
        foreach ($rows as $r) {
            $sumTotal += $r['total_stock'];
            $sumLent  += $r['currently_lent'];
            $sumAlloc += $r['currently_allocated'];
        }
        $overallUtil = $sumTotal > 0 ? (int) round(($sumLent + $sumAlloc) / $sumTotal * 100) : 0;

        $this->view('admin/inventory/index', [
            'rows'         => $rows,
            'catCounts'    => $catCounts,
            'currentCat'   => (string) Request::get('cat', ''),
            'sumTotal'     => $sumTotal,
            'sumLent'      => $sumLent,
            'sumAlloc'     => $sumAlloc,
            'overallUtil'  => $overallUtil,
        ]);
    }

    public function lendings(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $material = Material::findById($id);
        if ($material === null) {
            http_response_code(404);
            echo '<h1>404 Not Found</h1>';
            exit;
        }
        $svc = new InventoryService();
        $this->view('admin/inventory/lendings', [
            'material' => $material,
            'lendings' => $svc->getActiveLendings($id),
        ]);
    }
}
