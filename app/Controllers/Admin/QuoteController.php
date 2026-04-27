<?php
/**
 * Admin / QuoteController — 請求書発行 (A-13)
 *
 *   GET  /admin/reservations/{id}/invoice  請求内容確認画面
 *   POST /admin/reservations/{id}/invoice  invoice 行を作成 + PDF 生成 + メール送信
 *   GET  /admin/quotes/{id}/pdf            PDF ダウンロード
 *
 * 設計方針: 請求書発行後の金額変更は不可(設計の絶対不変条件)。
 *           税率は発行時点の値をスナップショット保存。
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Models\Material;
use App\Models\Quote;
use App\Models\Reservation;
use App\Services\LogService;
use App\Services\MailService;
use App\Services\PdfService;
use App\Services\PriceCalculator;
use RuntimeException;
use Throwable;

class QuoteController extends Controller
{
    public function showInvoiceForm(int $reservationId): void
    {
        Auth::requireRole(['staff', 'admin']);

        $reservation = Reservation::findById($reservationId);
        if ($reservation === null) {
            http_response_code(404);
            require APP_PATH . '/Views/errors/403.php';
            exit;
        }
        if ($reservation['status'] !== Reservation::STATUS_RETURNED) {
            Session::flash('error', '返却済みの予約のみ請求書を発行できます。');
            $this->redirect('/admin/reservations/' . $reservationId);
        }

        // 既存の見積を参考に、現時点の料金を再計算
        $items = Reservation::findItems($reservationId);
        $calcItems = [];
        foreach ($items as $it) {
            $calcItems[] = [
                'material_id'   => (int) $it['material_id'],
                'quantity'      => (int) ($it['approved_quantity'] ?? $it['quantity']),
                'price_per_day' => (int) $it['price_per_day'],
            ];
        }
        $calc = (new PriceCalculator())->calculate(
            $calcItems,
            (string) $reservation['start_date'],
            (string) $reservation['end_date'],
            (int) $reservation['transport_fee'],
            (int) $reservation['customer_id']
        );

        $this->view('admin/quotes/invoice_create', [
            'reservation' => $reservation,
            'items'       => $items,
            'calc'        => $calc,
            'error'       => Session::getFlash('error'),
        ]);
    }

    public function issueInvoice(int $reservationId): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();

        $reservation = Reservation::findById($reservationId);
        if ($reservation === null || $reservation['status'] !== Reservation::STATUS_RETURNED) {
            Session::flash('error', '請求書を発行できる状態ではありません。');
            $this->redirect('/admin/reservations/' . $reservationId);
        }

        $items = Reservation::findItems($reservationId);
        $calcItems = [];
        $materials = [];
        foreach ($items as $it) {
            $mid = (int) $it['material_id'];
            $calcItems[] = [
                'material_id'   => $mid,
                'quantity'      => (int) ($it['approved_quantity'] ?? $it['quantity']),
                'price_per_day' => (int) $it['price_per_day'],
            ];
            $materials[$mid] = Material::findById($mid);
        }
        $calc = (new PriceCalculator())->calculate(
            $calcItems,
            (string) $reservation['start_date'],
            (string) $reservation['end_date'],
            (int) $reservation['transport_fee'],
            (int) $reservation['customer_id']
        );

        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $quoteItems = [];
            $sort = 0;
            foreach ($calc['items'] as $it) {
                $m = $materials[$it['material_id']] ?? null;
                $quoteItems[] = [
                    'material_id'   => $it['material_id'],
                    'item_name'     => (string) ($m['name'] ?? ('材ID:' . $it['material_id'])),
                    'quantity'      => $it['quantity'],
                    'unit'          => $m['unit'] ?? null,
                    'price_per_day' => $it['price_per_day'],
                    'days'          => $calc['days'],
                    'discount_rate' => 0,
                    'amount'        => $it['amount'],
                    'sort_order'    => $sort++,
                ];
            }
            $quoteId = Quote::create(
                [
                    'type'           => Quote::TYPE_INVOICE,
                    'reservation_id' => $reservationId,
                    'issued_by'      => (int) Auth::getUser()['id'],
                    'issued_date'    => date('Y-m-d'),
                    'subtotal'       => (int) $calc['subtotal'],
                    'transport_fee'  => (int) $calc['transport_fee'],
                    'tax_rate'       => (float) $calc['tax_rate'],
                    'tax_amount'     => (int) $calc['tax_amount'],
                    'total_amount'   => (int) $calc['total_amount'],
                    'applied_rules'  => $calc['applied_rules'],
                ],
                $quoteItems
            );

            // PDF 生成 → quotes.pdf_path に保存
            $quoteRow = Quote::findById($quoteId);
            $quoteItemsRow = Quote::findItems($quoteId);
            $html = $this->renderPdfHtml($quoteRow, $quoteItemsRow, $reservation);
            $pdfPath = (new PdfService())->generate($html, (string) $quoteRow['document_no']);
            Quote::setPdfPath($quoteId, $pdfPath);

            $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            Session::flash('error', '請求書発行に失敗しました: ' . $e->getMessage());
            $this->redirect('/admin/reservations/' . $reservationId . '/invoice');
        }

        (new LogService())->record('quote.issue_invoice', 'quotes', $quoteId);

        // 顧客へメール送信(SES 実装は Phase 3。現状は log に出力)
        if (!empty($reservation['customer_id'])) {
            $cust = Database::getInstance()->fetch(
                'SELECT email, company_name FROM customers WHERE id = ?',
                [$reservation['customer_id']]
            );
            if ($cust !== false && !empty($cust['email'])) {
                (new MailService())->send(
                    (string) $cust['email'],
                    '【足場レンタル】請求書発行のお知らせ',
                    sprintf(
                        "%s 様\n\n予約 %s の請求書 %s を発行しました(税込 ¥%s)。",
                        $cust['company_name'] ?? '',
                        $reservation['reservation_no'],
                        $quoteRow['document_no'],
                        number_format((int) $quoteRow['total_amount'])
                    )
                );
            }
        }

        Session::flash('success', '請求書を発行しました。');
        $this->redirect('/admin/quotes/' . $quoteId . '/pdf');
    }

    public function downloadPdf(int $quoteId): void
    {
        Auth::requireRole(['staff', 'admin']);

        $quote = Quote::findById($quoteId);
        if ($quote === null || empty($quote['pdf_path']) || !is_file((string) $quote['pdf_path'])) {
            http_response_code(404);
            exit('PDF が見つかりません');
        }

        $isPdf = str_ends_with((string) $quote['pdf_path'], '.pdf');
        $filename = (string) $quote['document_no'] . ($isPdf ? '.pdf' : '.html');
        (new PdfService())->sendFile((string) $quote['pdf_path'], $filename);
    }

    private function renderPdfHtml(array $quote, array $items, array $reservation): string
    {
        ob_start();
        require VIEW_PATH . '/admin/quotes/pdf.php';
        return (string) ob_get_clean();
    }
}
