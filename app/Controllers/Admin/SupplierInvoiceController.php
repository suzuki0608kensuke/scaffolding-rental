<?php
/**
 * Admin / SupplierInvoiceController — 仕入先請求書(支払管理)
 *
 *   GET  /admin/supplier-invoices              一覧 + ステータスフィルタ
 *   GET  /admin/supplier-invoices/{id}         詳細
 *   POST /admin/supplier-invoices/{id}/pay     支払い完了マーク(都度払い/締め日払い指定)
 *   POST /admin/supplier-invoices/{id}/cancel  取消
 *
 * ★ 請求書の「発行」は仕入先ポータル(/supplier/invoices/create)で行う。
 *   自社側はあくまで「受領した請求書の閲覧と支払処理」のみ実施する。
 */
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Models\SupplierInvoice;
use App\Services\LogService;

class SupplierInvoiceController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['staff', 'admin']);
        $status = (string) Request::get('status', '');
        $this->view('admin/supplier_invoices/index', [
            'invoices'     => SupplierInvoice::findRecent($status !== '' ? $status : null, 100),
            'counts'       => SupplierInvoice::countByStatus(),
            'overdue'      => SupplierInvoice::findOverdue(20),
            'statusFilter' => $status,
            'success'      => Session::getFlash('success'),
            'error'        => Session::getFlash('error'),
        ]);
    }

    public function show(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $invoice = SupplierInvoice::findById($id);
        if ($invoice === null) $this->notFound();
        $this->view('admin/supplier_invoices/show', [
            'invoice' => $invoice,
            'items'   => SupplierInvoice::findItems($id),
            'success' => Session::getFlash('success'),
            'error'   => Session::getFlash('error'),
        ]);
    }

    public function markPaid(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();
        $invoice = SupplierInvoice::findById($id);
        if ($invoice === null) $this->notFound();
        if ($invoice['status'] !== 'issued') {
            Session::flash('error', '未払いの請求書のみ支払処理できます(現状: ' . $invoice['status'] . ')');
            $this->redirect('/admin/supplier-invoices/' . $id);
        }
        $method = (string) Request::post('payment_method', 'per_transaction');
        if (!in_array($method, ['per_transaction', 'closing_date'], true)) {
            $method = 'per_transaction';
        }
        SupplierInvoice::markPaid($id, (int) Auth::getUser()['id'], $method);
        (new LogService())->record('supplier_invoice.paid', 'supplier_invoices', $id, $invoice, ['method' => $method]);
        $methodLabel = $method === 'per_transaction' ? '都度払い' : '締め日払い';
        Session::flash('success', "支払完了({$methodLabel})として記録しました。");
        $this->redirect('/admin/supplier-invoices/' . $id);
    }

    public function cancel(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();
        $invoice = SupplierInvoice::findById($id);
        if ($invoice === null) $this->notFound();
        SupplierInvoice::cancel($id);
        (new LogService())->record('supplier_invoice.cancel', 'supplier_invoices', $id, $invoice, null);
        Session::flash('success', '請求書を取消しました。');
        $this->redirect('/admin/supplier-invoices');
    }

    private function notFound(): never
    {
        http_response_code(404);
        echo '<h1>404 Not Found</h1>';
        exit;
    }
}
