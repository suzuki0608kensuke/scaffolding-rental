<?php
/**
 * Admin / OrderController — 発注(仕入先への注文)専用画面
 *
 *   GET /admin/orders         発注一覧(status='ordered' のみ・大きな新規発注ボタン)
 *
 * 注: 発注の作成・取消・入荷確認は InboundController が処理する(同一テーブル)。
 *     当 Controller は「発注の業務UI」を入荷とは分離して提供するための薄いラッパ。
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Models\InboundRecord;

class OrderController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['staff', 'admin']);
        // 発注専用画面: 発注済(入荷待ち)のみ表示。入荷確認・履歴は /admin/inbound 側で扱う
        $orderedRecords = InboundRecord::findRecent(100, 'ordered');
        $counts         = InboundRecord::countByStatus();

        $this->view('admin/orders/index', [
            'orderedRecords' => $orderedRecords,
            'counts'         => $counts,
        ]);
    }
}
