<?php
/**
 * Customer / QuoteController — 見積作成 3 ステップウィザード(C-05)
 *
 *   STEP1 GET  /quotes/create        期間入力
 *   STEP1 POST /quotes/create/step1  期間バリデーション → STEP2 へ
 *   STEP2 GET  /quotes/create/step2  部材選択(在庫表示付き)
 *   STEP2 POST /quotes/create/step2  数量バリデーション → STEP3 へ
 *   STEP3 GET  /quotes/create/step3  料金プレビュー(STEP1〜6 適用結果)
 *
 * ウィザード途中の入力は Session::set('_quote_draft', ...) に保持する。
 * 確定送信は手順14 (ReservationController::create) が担当。
 */

declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Models\Material;
use App\Services\InventoryService;
use App\Services\PdfService;
use App\Services\PriceCalculator;

class QuoteController extends Controller
{
    public const SESSION_KEY = '_quote_draft';

    public function createStep1(): void
    {
        Auth::requireRole('customer');
        $draft = (array) Session::get(self::SESSION_KEY, []);
        $this->view('customer/quotes/create_step1', [
            'start_date' => (string) ($draft['start_date'] ?? date('Y-m-d', strtotime('+3 day'))),
            'end_date'   => (string) ($draft['end_date']   ?? date('Y-m-d', strtotime('+10 day'))),
            'error'      => Session::getFlash('error'),
        ]);
    }

    public function postStep1(): void
    {
        Auth::requireRole('customer');
        $this->verifyCsrf();

        $start = (string) Request::post('start_date', '');
        $end   = (string) Request::post('end_date',   '');

        if (!$this->isValidDate($start) || !$this->isValidDate($end)) {
            $this->bounceStep1('日付を正しく入力してください。');
        }
        if ($start > $end) {
            $this->bounceStep1('開始日は終了日以前を指定してください。');
        }
        if ($start < date('Y-m-d')) {
            $this->bounceStep1('開始日は本日以降を指定してください。');
        }

        $draft = (array) Session::get(self::SESSION_KEY, []);
        $draft['start_date'] = $start;
        $draft['end_date']   = $end;
        Session::set(self::SESSION_KEY, $draft);

        $this->redirect('/quotes/create/step2');
    }

    public function createStep2(): void
    {
        Auth::requireRole('customer');
        $draft = (array) Session::get(self::SESSION_KEY, []);
        if (empty($draft['start_date']) || empty($draft['end_date'])) {
            $this->redirect('/quotes/create');
        }

        $stock = (new InventoryService())->getAllAvailable($draft['start_date'], $draft['end_date']);

        $this->view('customer/quotes/create_step2', [
            'start_date'    => (string) $draft['start_date'],
            'end_date'      => (string) $draft['end_date'],
            'stock'         => $stock,
            'selected'      => (array) ($draft['items'] ?? []),
            // テスト中は一律 ¥5,000。本番では距離ベースの自動計算に置き換える(BD-2025-001 §4 STEP5)
            'transport_fee' => (int) ($draft['transport_fee'] ?? 5000),
            'error'         => Session::getFlash('error'),
        ]);
    }

    public function postStep2(): void
    {
        Auth::requireRole('customer');
        $this->verifyCsrf();

        $draft = (array) Session::get(self::SESSION_KEY, []);
        if (empty($draft['start_date']) || empty($draft['end_date'])) {
            $this->redirect('/quotes/create');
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
            $available = $svc->getAvailable($materialId, $draft['start_date'], $draft['end_date']);
            if ($available < $qty) {
                Session::flash('error', "部材 ID {$materialId} の在庫が不足しています(要求 {$qty} / 利用可能 {$available})");
                $this->redirect('/quotes/create/step2');
            }
            $items[$materialId] = $qty;
        }

        if ($items === []) {
            Session::flash('error', '部材を1つ以上選択してください。');
            $this->redirect('/quotes/create/step2');
        }

        $draft['items']         = $items;
        $draft['transport_fee'] = max(0, (int) Request::post('transport_fee', 0));
        Session::set(self::SESSION_KEY, $draft);

        $this->redirect('/quotes/create/step3');
    }

    public function createStep3(): void
    {
        Auth::requireRole('customer');
        $draft = (array) Session::get(self::SESSION_KEY, []);
        if (empty($draft['items'])) {
            $this->redirect('/quotes/create/step2');
        }

        $user = Auth::getUser();
        $items = [];
        $materials = [];
        foreach ((array) $draft['items'] as $mid => $qty) {
            $items[] = ['material_id' => (int) $mid, 'quantity' => (int) $qty];
            $materials[(int) $mid] = Material::findById((int) $mid);
        }

        $result = (new PriceCalculator())->calculate(
            $items,
            (string) $draft['start_date'],
            (string) $draft['end_date'],
            (int) ($draft['transport_fee'] ?? 0),
            (int) ($user['customer_id'] ?? 0)
        );

        $this->view('customer/quotes/create_step3', [
            'draft'     => $draft,
            'result'    => $result,
            'materials' => $materials,
        ]);
    }

    /**
     * GET /quotes/preview — ドラフトの見積書をブラウザでプレビュー表示
     *   セッションのドラフトから PDF 用テンプレを HTML として出力する。
     *   DB 保存はしない(閲覧のみ)。
     */
    public function previewDraft(): void
    {
        Auth::requireRole('customer');
        $data = $this->buildDraftPdfData();
        if ($data === null) {
            Session::flash('error', '見積ドラフトがありません。最初から作成してください。');
            $this->redirect('/quotes/create');
        }
        [$quote, $items, $reservation] = $data;

        header('Content-Type: text/html; charset=utf-8');
        // PDF テンプレを HTML として出力(画面内で見積書の見た目を確認)
        require VIEW_PATH . '/admin/quotes/pdf.php';
    }

    /**
     * GET /quotes/download — ドラフトの見積書を PDF としてダウンロード
     *   DB 保存はしない。ファイル名は Q-draft-YYYYMMDD-HHMMSS.pdf。
     */
    public function downloadDraft(): void
    {
        Auth::requireRole('customer');
        $data = $this->buildDraftPdfData();
        if ($data === null) {
            Session::flash('error', '見積ドラフトがありません。');
            $this->redirect('/quotes/create');
        }
        [$quote, $items, $reservation] = $data;

        ob_start();
        require VIEW_PATH . '/admin/quotes/pdf.php';
        $html = (string) ob_get_clean();

        $pdfService = new PdfService();
        $savedPath  = $pdfService->generate($html, (string) $quote['document_no']);
        $pdfService->sendFile($savedPath, $quote['document_no'] . '.pdf');
    }

    /**
     * セッションのドラフトと顧客情報から PDF テンプレに必要な配列を組み立てる。
     *
     * @return array{0:array,1:list<array>,2:array}|null  [$quote, $items, $reservation] または null(ドラフト無)
     */
    private function buildDraftPdfData(): ?array
    {
        $draft = (array) Session::get(self::SESSION_KEY, []);
        if (empty($draft['items']) || empty($draft['start_date']) || empty($draft['end_date'])) {
            return null;
        }

        $user     = Auth::getUser();
        $customer = Database::getInstance()->fetch(
            'SELECT id, company_name FROM customers WHERE id = ?',
            [(int) ($user['customer_id'] ?? 0)]
        ) ?: ['company_name' => (string) ($user['name'] ?? '')];

        // 料金計算(STEP1〜6 を通す)
        $calcItems = [];
        $materials = [];
        foreach ((array) $draft['items'] as $mid => $qty) {
            $calcItems[] = ['material_id' => (int) $mid, 'quantity' => (int) $qty];
            $materials[(int) $mid] = Material::findById((int) $mid);
        }
        $calc = (new PriceCalculator())->calculate(
            $calcItems,
            (string) $draft['start_date'],
            (string) $draft['end_date'],
            (int) ($draft['transport_fee'] ?? 0),
            (int) ($user['customer_id'] ?? 0)
        );

        // 仮の書類番号(保存しないため日時ベース)
        $documentNo = 'Q-draft-' . date('Ymd-His');

        $quote = [
            'document_no'   => $documentNo,
            'type'          => 'quote',
            'issued_date'   => date('Y-m-d'),
            'valid_until'   => date('Y-m-d', strtotime('+30 day')),
            'subtotal'      => (int) $calc['subtotal'],
            'transport_fee' => (int) $calc['transport_fee'],
            'extra_charge'  => 0,
            'tax_rate'      => (float) $calc['tax_rate'],
            'tax_amount'    => (int) $calc['tax_amount'],
            'total_amount'  => (int) $calc['total_amount'],
            'note'          => '※ この見積書はドラフト(試算)です。正式な予約は「予約申請へ進む」からお進みください。',
        ];

        $items = [];
        foreach ($calc['items'] as $it) {
            $m = $materials[$it['material_id']] ?? null;
            $items[] = [
                'item_name'     => (string) ($m['name'] ?? ('材ID:' . $it['material_id'])),
                'quantity'      => (int) $it['quantity'],
                'unit'          => (string) ($m['unit'] ?? ''),
                'price_per_day' => (int) $it['price_per_day'],
                'days'          => (int) $calc['days'],
                'amount'        => (int) $it['amount'],
            ];
        }

        $reservation = [
            'reservation_no' => '(未発番 / 仮見積)',
            'company_name'   => (string) ($customer['company_name'] ?? ''),
            'site_name'      => '(現場未定)',
            'start_date'     => (string) $draft['start_date'],
            'end_date'       => (string) $draft['end_date'],
        ];

        return [$quote, $items, $reservation];
    }

    private function isValidDate(string $date): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        [$y, $m, $d] = array_map('intval', explode('-', $date));
        return checkdate($m, $d, $y);
    }

    private function bounceStep1(string $msg): never
    {
        Session::flash('error', $msg);
        $this->redirect('/quotes/create');
    }
}
