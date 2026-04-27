<?php
/**
 * Customer / InventoryController — 在庫確認(C-04)
 *
 * 役割:
 *   - GET  /inventory          画面表示(期間指定 + 数量入力 + 確定ボタン)
 *   - GET  /inventory/check    Ajax API。指定期間の利用可能在庫を JSON で返す
 *   - POST /inventory/confirm  選択した数量を見積ドラフトに保存 → 料金確認へ進む
 *
 * 認可: customer ロールのみ(社内スタッフは管理画面側を使う)
 */

declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Services\InventoryService;

class InventoryController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('customer');
        $this->view('customer/inventory/index', [
            'error' => Session::getFlash('error'),
        ]);
    }

    public function check(): void
    {
        Auth::requireRole('customer');

        $start = (string) Request::get('start', '');
        $end   = (string) Request::get('end', '');

        if (!$this->isValidDate($start) || !$this->isValidDate($end)) {
            $this->jsonError('日付は YYYY-MM-DD の形式で指定してください。');
        }
        if ($start > $end) {
            $this->jsonError('開始日は終了日以前を指定してください。');
        }

        $service = new InventoryService();
        $rows    = $service->getAllAvailable($start, $end);

        $this->json([
            'success' => true,
            'period'  => ['start' => $start, 'end' => $end],
            'data'    => $rows,
        ]);
    }

    /**
     * POST /inventory/confirm
     * 在庫確認画面で入力した内容(期間 + 数量)を見積ドラフトに保存し
     * /quotes/create/step3(料金確認)へリダイレクトする。
     */
    public function confirm(): void
    {
        Auth::requireRole('customer');
        $this->verifyCsrf();

        $start = (string) Request::post('start', '');
        $end   = (string) Request::post('end', '');

        if (!$this->isValidDate($start) || !$this->isValidDate($end)) {
            $this->bounce('日付を正しく入力してください。');
        }
        if ($start > $end) {
            $this->bounce('開始日は終了日以前を指定してください。');
        }
        if ($start < date('Y-m-d')) {
            $this->bounce('開始日は本日以降を指定してください。');
        }

        $quantities = (array) Request::post('quantities', []);
        $svc = new InventoryService();
        $items = [];

        foreach ($quantities as $materialId => $qty) {
            $materialId = (int) $materialId;
            $qty        = (int) $qty;
            if ($qty <= 0) {
                continue;
            }
            $available = $svc->getAvailable($materialId, $start, $end);
            if ($available < $qty) {
                $this->bounce("部材 ID {$materialId} の在庫が不足しています(要求 {$qty} / 利用可能 {$available})");
            }
            $items[$materialId] = $qty;
        }

        if ($items === []) {
            $this->bounce('部材を1つ以上選択してください。');
        }

        $transportFee = max(0, (int) Request::post('transport_fee', 0));

        // 見積ウィザード(QuoteController)と同じセッションキーに格納
        // → /quotes/create/step3 でそのまま料金計算される
        Session::set(QuoteController::SESSION_KEY, [
            'start_date'    => $start,
            'end_date'      => $end,
            'items'         => $items,
            'transport_fee' => $transportFee,
        ]);

        $this->redirect('/quotes/create/step3');
    }

    private function bounce(string $message): never
    {
        Session::flash('error', $message);
        $this->redirect('/inventory');
    }

    private function isValidDate(string $date): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        [$y, $m, $d] = array_map('intval', explode('-', $date));
        return checkdate($m, $d, $y);
    }
}
