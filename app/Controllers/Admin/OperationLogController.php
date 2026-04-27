<?php
/**
 * Admin / OperationLogController — 監査ログ閲覧(INSERT のみのテーブルを参照)
 *
 *   GET /admin/logs            一覧 + フィルタ(action, table, user, 日付範囲)
 *   GET /admin/logs/{id}       詳細(before/after JSON 整形表示)
 *
 * セキュリティ: 監査ログは admin のみ閲覧可。staff は不可(自身の操作が見られると改変動機を生むため)。
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Models\OperationLog;

class OperationLogController extends Controller
{
    private const PAGE_SIZE = 100;

    public function index(): void
    {
        Auth::requireRole('admin');

        $filters = [
            'action'       => trim((string) Request::get('action', '')),
            'target_table' => trim((string) Request::get('table', '')),
            'user_id'      => (int) Request::get('user_id', 0) ?: null,
            'from'         => trim((string) Request::get('from', '')),
            'to'           => trim((string) Request::get('to', '')),
        ];
        $page = max(1, (int) Request::get('page', 1));
        $offset = ($page - 1) * self::PAGE_SIZE;

        $total = OperationLog::countFiltered($filters);
        $logs  = OperationLog::findFiltered($filters, self::PAGE_SIZE, $offset);

        $this->view('admin/logs/index', [
            'logs'         => $logs,
            'total'        => $total,
            'page'         => $page,
            'pageSize'     => self::PAGE_SIZE,
            'totalPages'   => (int) max(1, ceil($total / self::PAGE_SIZE)),
            'filters'      => $filters,
            'actions'      => OperationLog::distinctActions(),
            'targetTables' => OperationLog::distinctTargetTables(),
        ]);
    }

    public function show(int $id): void
    {
        Auth::requireRole('admin');
        $log = OperationLog::findById($id);
        if ($log === null) {
            http_response_code(404);
            echo '<h1>404 Not Found</h1>';
            exit;
        }
        $this->view('admin/logs/show', ['log' => $log]);
    }
}
