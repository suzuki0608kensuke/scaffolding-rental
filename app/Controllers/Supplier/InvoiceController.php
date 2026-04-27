<?php
/**
 * Supplier / InvoiceController — 仕入先側 請求書 一覧/作成/詳細
 *
 *   GET  /supplier/invoices              一覧
 *   GET  /supplier/invoices/create       新規作成フォーム(?from_order=ID で受注からプリフィル)
 *   POST /supplier/invoices              登録(supplier_id はセッションから固定)
 *   GET  /supplier/invoices/{id}         詳細
 *
 * 仕入先は自分の supplier_id 分のみ操作可能。発行後の取消/支払は自社管理者が実施。
 */

declare(strict_types=1);

namespace App\Controllers\Supplier;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Models\InboundRecord;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Services\LogService;
use Throwable;

class InvoiceController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('supplier');
        $sid = (int) Auth::supplierId();
        $status = (string) Request::get('status', '');

        $this->view('supplier/invoices/index', [
            'invoices' => SupplierInvoice::findRecentBySupplier($sid, $status !== '' ? $status : null, 200),
            'counts'   => SupplierInvoice::countByStatusForSupplier($sid),
            'status'   => $status,
            'success'  => Session::getFlash('success'),
            'error'    => Session::getFlash('error'),
        ]);
    }

    public function showCreate(): void
    {
        Auth::requireRole('supplier');
        $sid = (int) Auth::supplierId();
        $supplier = Supplier::findById($sid);

        // ?from_order=ID から明細をプリフィル
        $prefillItems = [];
        $sourceOrder = null;
        $fromOrderId = (int) Request::get('from_order', 0);
        if ($fromOrderId > 0) {
            $order = InboundRecord::findById($fromOrderId);
            if ($order !== null && (int) ($order['supplier_id'] ?? 0) === $sid) {
                $sourceOrder = $order;
                foreach (InboundRecord::findItems($fromOrderId) as $it) {
                    $prefillItems[] = [
                        'description' => trim(($it['material_code'] ?? '') . ' ' . $it['material_name']),
                        'quantity'    => (int) $it['quantity'],
                        'unit_price'  => (int) $it['unit_price'],
                        'inbound_record_id' => $fromOrderId,
                    ];
                }
            }
        }

        $this->view('supplier/invoices/create', [
            'supplier'     => $supplier,
            'today'        => date('Y-m-d'),
            'prefillItems' => $prefillItems,
            'sourceOrder'  => $sourceOrder,
            'error'        => Session::getFlash('error'),
            'old'          => (array) Session::getFlash('_old', []),
        ]);
    }

    public function create(): void
    {
        Auth::requireRole('supplier');
        $this->verifyCsrf();
        $sid = (int) Auth::supplierId();

        $invoiceNo  = trim((string) Request::post('invoice_no', ''));
        $issuedDate = (string) Request::post('issued_date', '');
        $taxRate    = (float) Request::post('tax_rate', 10.0);
        $note       = trim((string) Request::post('note', ''));
        $descs      = (array) Request::post('description', []);
        $qtys       = (array) Request::post('quantity', []);
        $prices     = (array) Request::post('unit_price', []);
        $inboundIds = (array) Request::post('inbound_record_id', []);

        if ($issuedDate === '') $this->bounce('発行日を入力してください。');

        $supplier = Supplier::findById($sid);
        if ($supplier === null) $this->bounce('仕入先情報が取得できません。');

        $items = [];
        $subtotal = 0;
        foreach ($descs as $idx => $desc) {
            $desc = trim((string) $desc);
            $qty   = (int) ($qtys[$idx] ?? 0);
            $price = (int) ($prices[$idx] ?? 0);
            if ($desc === '' || $qty <= 0) continue;
            $amount = $qty * $price;
            $subtotal += $amount;
            $items[] = [
                'inbound_record_id' => !empty($inboundIds[$idx]) ? (int) $inboundIds[$idx] : null,
                'description'       => $desc,
                'quantity'          => $qty,
                'unit_price'        => $price,
                'amount'            => $amount,
            ];
        }
        if ($items === []) $this->bounce('明細を1行以上入力してください。');

        $taxAmount   = (int) floor($subtotal * $taxRate / 100);
        $totalAmount = $subtotal + $taxAmount;
        $dueDate     = SupplierInvoice::calculateDueDate($issuedDate, $supplier);

        $data = [
            'supplier_id'  => $sid,
            'invoice_no'   => $invoiceNo !== '' ? $invoiceNo : null,
            'issued_date'  => $issuedDate,
            'due_date'     => $dueDate,
            'subtotal'     => $subtotal,
            'tax_rate'     => $taxRate,
            'tax_amount'   => $taxAmount,
            'total_amount' => $totalAmount,
            'note'         => $note !== '' ? $note : null,
        ];

        try {
            $newId = SupplierInvoice::create($data, $items);
        } catch (Throwable $e) {
            $this->bounce('請求書登録に失敗: ' . $e->getMessage());
        }

        (new LogService())->record('supplier_invoice.create_by_supplier', 'supplier_invoices', $newId, null, $data);
        Session::flash('success', "請求書を発行しました(入金期日: {$dueDate})。お取引先様のご入金をお待ちください。");
        $this->redirect('/supplier/invoices/' . $newId);
    }

    public function show(int $id): void
    {
        Auth::requireRole('supplier');
        $sid = (int) Auth::supplierId();

        $invoice = SupplierInvoice::findById($id);
        if ($invoice === null || (int) ($invoice['supplier_id'] ?? 0) !== $sid) {
            $this->notFound();
        }

        $this->view('supplier/invoices/show', [
            'invoice' => $invoice,
            'items'   => SupplierInvoice::findItems($id),
            'success' => Session::getFlash('success'),
            'error'   => Session::getFlash('error'),
        ]);
    }

    private function bounce(string $msg): never
    {
        Session::flash('error', $msg);
        Session::flash('_old', $_POST);
        $this->redirect('/supplier/invoices/create');
    }

    private function notFound(): never
    {
        http_response_code(404);
        echo '<h1>404 Not Found</h1>';
        exit;
    }
}
