<?php
/**
 * Customer / ReservationController — 予約申請 (C-08) / 一覧 (C-09) / 詳細 (C-10)
 *
 *   GET  /reservations/create    現場情報入力(STEP4)
 *   POST /reservations           Reservation + Quote を1トランザクションで作成
 *   GET  /reservations           顧客自身の予約一覧
 *   GET  /reservations/{id}      予約詳細
 */

declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Controllers\Controller;
use App\Controllers\Customer\QuoteController;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Models\Material;
use App\Models\Quote;
use App\Models\Reservation;
use App\Models\Site;
use App\Services\LogService;
use App\Services\PriceCalculator;
use Throwable;

class ReservationController extends Controller
{
    /** GET /reservations/create — 現場情報入力(ウィザードSTEP4) */
    public function showCreate(): void
    {
        Auth::requireRole('customer');
        $draft = (array) Session::get(QuoteController::SESSION_KEY, []);
        if (empty($draft['items']) || empty($draft['start_date'])) {
            Session::flash('error', 'まず見積を作成してください。');
            $this->redirect('/quotes/create');
        }

        $user = Auth::getUser();
        $sites = Site::findByCustomer((int) $user['customer_id']);

        $this->view('customer/reservations/create', [
            'draft' => $draft,
            'sites' => $sites,
            'error' => Session::getFlash('error'),
        ]);
    }

    /** POST /reservations — 予約 + 見積を作成して送信 */
    public function create(): void
    {
        Auth::requireRole('customer');
        $this->verifyCsrf();

        $user = Auth::getUser();
        $draft = (array) Session::get(QuoteController::SESSION_KEY, []);
        if (empty($draft['items']) || empty($draft['start_date'])) {
            Session::flash('error', 'セッションが切れました。最初からやり直してください。');
            $this->redirect('/quotes/create');
        }

        if (Request::post('confirm') !== '1') {
            Session::flash('error', '内容を確認してチェックを入れてください。');
            $this->redirect('/reservations/create');
        }

        // 現場の決定 (既存選択 or 新規入力)
        $siteId = null;
        $siteIdInput = (string) Request::post('site_id', '');
        $newSiteName = (string) Request::post('new_site_name', '');

        if ($siteIdInput !== '' && $siteIdInput !== 'new') {
            $siteId = (int) $siteIdInput;
        } elseif ($newSiteName !== '') {
            $siteId = Site::create(
                (int) $user['customer_id'],
                $newSiteName,
                (string) Request::post('new_site_postal') ?: null,
                (string) Request::post('new_site_address') ?: null,
                (string) Request::post('new_site_contact_name') ?: null,
                (string) Request::post('new_site_contact_phone') ?: null
            );
        } else {
            Session::flash('error', '現場を選択するか、新しい現場を入力してください。');
            $this->redirect('/reservations/create');
        }

        // 価格再計算 → reservation + quote を作成
        $items = [];
        $materials = [];
        foreach ((array) $draft['items'] as $mid => $qty) {
            $items[] = ['material_id' => (int) $mid, 'quantity' => (int) $qty];
            $materials[(int) $mid] = Material::findById((int) $mid);
        }
        $calc = (new PriceCalculator())->calculate(
            $items,
            (string) $draft['start_date'],
            (string) $draft['end_date'],
            (int) ($draft['transport_fee'] ?? 0),
            (int) $user['customer_id']
        );

        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $reservationId = Reservation::create(
                [
                    'customer_id'   => (int) $user['customer_id'],
                    'site_id'       => $siteId,
                    'requested_by'  => (int) $user['id'],
                    'start_date'    => (string) $draft['start_date'],
                    'end_date'      => (string) $draft['end_date'],
                    'transport_fee' => (int) ($draft['transport_fee'] ?? 0),
                    'note'          => (string) Request::post('note', '') ?: null,
                ],
                array_map(static fn(array $it): array => [
                    'material_id'   => $it['material_id'],
                    'quantity'      => $it['quantity'],
                    'price_per_day' => $it['price_per_day'],
                ], $calc['items'])
            );

            // 見積書を併せて発行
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
            Quote::create(
                [
                    'type'           => Quote::TYPE_QUOTE,
                    'reservation_id' => $reservationId,
                    'issued_by'      => (int) $user['id'],
                    'issued_date'    => date('Y-m-d'),
                    'valid_until'    => date('Y-m-d', strtotime('+30 day')),
                    'subtotal'       => (int) $calc['subtotal'],
                    'transport_fee'  => (int) $calc['transport_fee'],
                    'tax_rate'       => (float) $calc['tax_rate'],
                    'tax_amount'     => (int) $calc['tax_amount'],
                    'total_amount'   => (int) $calc['total_amount'],
                    'applied_rules'  => $calc['applied_rules'],
                ],
                $quoteItems
            );

            $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }

        (new LogService())->record('reservation.create', 'reservations', $reservationId);

        Session::delete(QuoteController::SESSION_KEY);
        Session::flash('success', '予約申請を受け付けました。承認結果をお待ちください。');
        $this->redirect('/reservations/' . $reservationId);
    }

    /** GET /reservations — 予約一覧 (C-09) */
    public function index(): void
    {
        Auth::requireRole('customer');
        $user = Auth::getUser();
        $status = (string) Request::get('status', '');

        $reservations = Reservation::findByCustomer(
            (int) $user['customer_id'],
            $status !== '' ? $status : null
        );

        $this->view('customer/reservations/index', [
            'reservations' => $reservations,
            'status_filter' => $status,
            'success' => Session::getFlash('success'),
        ]);
    }

    /** GET /reservations/{id} — 予約詳細 (C-10) */
    public function show(int $id): void
    {
        Auth::requireRole('customer');
        $user = Auth::getUser();

        $reservation = Reservation::findOwned($id, (int) $user['customer_id']);
        if ($reservation === null) {
            http_response_code(404);
            require APP_PATH . '/Views/errors/403.php';
            exit;
        }
        $items  = Reservation::findItems($id);
        $quotes = Quote::findByReservation($id);

        $this->view('customer/reservations/show', [
            'reservation' => $reservation,
            'items'       => $items,
            'quotes'      => $quotes,
            'success'     => Session::getFlash('success'),
        ]);
    }
}
