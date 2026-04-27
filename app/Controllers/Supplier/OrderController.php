<?php
/**
 * Supplier / OrderController — 仕入先側の受注一覧・詳細
 *
 *   GET /supplier/orders         自社からの発注一覧(=仕入先から見ると「受注」)
 *   GET /supplier/orders/{id}    受注詳細
 *
 * 仕入先は閲覧のみ。入荷確認は自社管理者(/admin/inbound)で行う。
 */

declare(strict_types=1);

namespace App\Controllers\Supplier;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Models\InboundRecord;
use App\Models\Supplier;
use App\Services\LogService;

class OrderController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('supplier');
        $sid = (int) Auth::supplierId();
        $status = Request::get('status', '');

        $orders = InboundRecord::findRecentBySupplier($sid, is_string($status) ? $status : null, 200);
        $counts = InboundRecord::countByStatusForSupplier($sid);

        $this->view('supplier/orders/index', [
            'supplier' => Supplier::findById($sid),
            'orders'   => $orders,
            'counts'   => $counts,
            'status'   => is_string($status) ? $status : '',
            'success'  => Session::getFlash('success'),
            'error'    => Session::getFlash('error'),
        ]);
    }

    public function show(int $id): void
    {
        Auth::requireRole('supplier');
        $sid = (int) Auth::supplierId();

        $order = InboundRecord::findById($id);
        if ($order === null || (int) ($order['supplier_id'] ?? 0) !== $sid) {
            $this->notFound();
        }
        $items = InboundRecord::findItems($id);

        $this->view('supplier/orders/show', [
            'order'    => $order,
            'items'    => $items,
            'supplier' => Supplier::findById($sid),
            'success'  => Session::getFlash('success'),
            'error'    => Session::getFlash('error'),
        ]);
    }

    /** POST /supplier/orders/{id}/in-progress — 受注 → 対応中 */
    public function markInProgress(int $id): void
    {
        Auth::requireRole('supplier');
        $this->verifyCsrf();
        $this->authorizeOrder($id);
        try {
            InboundRecord::markInProgress($id);
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect('/supplier/orders/' . $id);
        }
        (new LogService())->record('supplier_order.in_progress', 'inbound_records', $id, null, null);
        Session::flash('success', '対応中に変更しました。出荷準備を進めてください。');
        $this->redirect('/supplier/orders/' . $id);
    }

    /** POST /supplier/orders/{id}/ship — 対応中(または受注)→ 出荷(=納品完了) */
    public function markShipped(int $id): void
    {
        Auth::requireRole('supplier');
        $this->verifyCsrf();
        $this->authorizeOrder($id);
        try {
            InboundRecord::markShipped($id);
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect('/supplier/orders/' . $id);
        }
        (new LogService())->record('supplier_order.shipped', 'inbound_records', $id, null, null);
        Session::flash('success', '🎉 出荷完了として記録しました。先方の受領をもって正式に納品完了となります。');
        $this->redirect('/supplier/orders/' . $id);
    }

    /** POST /supplier/orders/{id}/revert-to-received — 対応中 → 受注 へ戻す */
    public function revertToReceived(int $id): void
    {
        Auth::requireRole('supplier');
        $this->verifyCsrf();
        $this->authorizeOrder($id);
        try {
            InboundRecord::revertToReceived($id);
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect('/supplier/orders/' . $id);
        }
        (new LogService())->record('supplier_order.revert_to_received', 'inbound_records', $id, null, null);
        Session::flash('success', '「受注」状態に戻しました。');
        $this->redirect('/supplier/orders/' . $id);
    }

    /** POST /supplier/orders/{id}/revert-to-in-progress — 出荷 → 対応中 へ戻す */
    public function revertToInProgress(int $id): void
    {
        Auth::requireRole('supplier');
        $this->verifyCsrf();
        $this->authorizeOrder($id);
        try {
            InboundRecord::revertToInProgress($id);
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect('/supplier/orders/' . $id);
        }
        (new LogService())->record('supplier_order.revert_to_in_progress', 'inbound_records', $id, null, null);
        Session::flash('success', '「対応中」状態に戻しました。');
        $this->redirect('/supplier/orders/' . $id);
    }

    /** 自社のもの以外は触らせない */
    private function authorizeOrder(int $id): void
    {
        $sid = (int) Auth::supplierId();
        $order = InboundRecord::findById($id);
        if ($order === null || (int)($order['supplier_id'] ?? 0) !== $sid) {
            $this->notFound();
        }
    }

    private function notFound(): never
    {
        http_response_code(404);
        echo '<h1>404 Not Found</h1><p>該当の受注が見つかりません。</p>';
        exit;
    }
}
