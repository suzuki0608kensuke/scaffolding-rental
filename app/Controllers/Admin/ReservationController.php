<?php
/**
 * Admin / ReservationController — 予約承認/却下 (A-04 / A-APPROVE) ★最重要
 *
 *   GET  /admin/reservations              一覧 (フィルタ可)
 *   GET  /admin/reservations/{id}         詳細・承認画面
 *   POST /admin/reservations/{id}/approve 承認 (★ FOR UPDATE + 在庫再チェック)
 *   POST /admin/reservations/{id}/reject  却下
 *
 * 承認フローは PD-2025-001 §4.1 通り:
 *   BEGIN → SELECT FOR UPDATE → 全部材の在庫再チェック → UPDATE → COMMIT
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Models\Quote;
use App\Models\Reservation;
use App\Services\InventoryService;
use App\Services\LogService;
use App\Services\MailService;
use RuntimeException;
use Throwable;

class ReservationController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['staff', 'admin']);
        $status = (string) Request::get('status', 'pending');
        $reservations = Reservation::findByStatus($status, 100);

        $this->view('admin/reservations/index', [
            'reservations'  => $reservations,
            'status_filter' => $status,
        ]);
    }

    /**
     * GET /admin/reservations/gantt
     *   ガントチャート表示。?from=YYYY-MM-DD&days=N&status=...
     *   既定: 今日の前7日 〜 60日後(計68日)
     */
    public function gantt(): void
    {
        Auth::requireRole(['staff', 'admin']);

        // 期間パラメータ
        $today = new \DateTimeImmutable('today');
        $fromStr = (string) Request::get('from', '');
        $days    = max(14, min(180, (int) Request::get('days', 60)));   // 14〜180日

        try {
            $from = $fromStr !== '' ? new \DateTimeImmutable($fromStr) : $today->modify('-7 days');
        } catch (\Throwable $e) {
            $from = $today->modify('-7 days');
        }
        $to = $from->modify('+' . ($days - 1) . ' days');

        $statusFilter = (string) Request::get('status', 'active');
        // active=pending+approved+lending / all / 個別ステータス
        $sf = $statusFilter === 'all' ? null : $statusFilter;

        $reservations = Reservation::findInDateRange(
            $from->format('Y-m-d'),
            $to->format('Y-m-d'),
            $sf
        );

        $this->view('admin/reservations/gantt', [
            'reservations' => $reservations,
            'rangeFrom'    => $from,
            'rangeTo'      => $to,
            'days'         => $days,
            'today'        => $today,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function show(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);

        $reservation = Reservation::findById($id);
        if ($reservation === null) {
            http_response_code(404);
            require APP_PATH . '/Views/errors/403.php';
            exit;
        }
        $items  = Reservation::findItems($id);
        $quotes = Quote::findByReservation($id);

        // 各部材の現時点在庫を表示用に取得
        $svc = new InventoryService();
        $stockInfo = [];
        foreach ($items as $it) {
            $stockInfo[(int) $it['material_id']] = $svc->getAvailable(
                (int) $it['material_id'],
                (string) $reservation['start_date'],
                (string) $reservation['end_date'],
                $id // 自分自身を除外
            );
        }

        $this->view('admin/reservations/show', [
            'reservation' => $reservation,
            'items'       => $items,
            'quotes'      => $quotes,
            'stockInfo'   => $stockInfo,
            'error'       => Session::getFlash('error'),
            'success'     => Session::getFlash('success'),
        ]);
    }

    /** ★ POST /admin/reservations/{id}/approve — 承認(排他制御あり) */
    public function approve(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();

        $approverId = (int) Auth::getUser()['id'];
        $approvedQuantities = (array) Request::post('approved_quantity', []);

        $db = Database::getInstance();
        $svc = new InventoryService();
        $db->beginTransaction();
        try {
            // (1) 排他ロック取得
            $reservation = $db->fetch(
                'SELECT * FROM reservations WHERE id = ? AND status = "pending" FOR UPDATE',
                [$id]
            );
            if ($reservation === false) {
                throw new RuntimeException('予約が見つからないか、すでに処理済みです。');
            }

            // (2) 全明細の在庫を再チェックし、approved_quantity を確定
            $items = $db->fetchAll(
                'SELECT id, material_id, quantity FROM reservation_items WHERE reservation_id = ?',
                [$id]
            );
            foreach ($items as $it) {
                $itemId  = (int) $it['id'];
                $matId   = (int) $it['material_id'];
                $reqQty  = (int) $it['quantity'];
                $approve = isset($approvedQuantities[$itemId]) ? (int) $approvedQuantities[$itemId] : $reqQty;

                if ($approve <= 0) {
                    throw new RuntimeException("確定数量は1以上を指定してください(部材ID {$matId})。");
                }
                $available = $svc->getAvailable(
                    $matId,
                    (string) $reservation['start_date'],
                    (string) $reservation['end_date'],
                    $id
                );
                if ($available < $approve) {
                    throw new RuntimeException("在庫不足: 部材ID {$matId} (要求 {$approve} / 利用可能 {$available})");
                }
                Reservation::setApprovedQuantity($itemId, $approve);
            }

            // (3) ステータス更新
            Reservation::updateStatus($id, Reservation::STATUS_APPROVED, $approverId);

            $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            Session::flash('error', $e->getMessage());
            $this->redirect('/admin/reservations/' . $id);
        }

        // (4) 監査ログ + (5) メール通知
        (new LogService())->record(
            'reservation.approve',
            'reservations',
            $id,
            null,
            ['status' => 'approved', 'approved_by' => $approverId]
        );
        $this->notifyApproval($id);

        Session::flash('success', '予約を承認しました。顧客に通知メールを送信しました。');
        $this->redirect('/admin/reservations/' . $id);
    }

    /** POST /admin/reservations/{id}/reject — 却下 */
    public function reject(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();

        $reason = trim((string) Request::post('reason', ''));
        if ($reason === '') {
            Session::flash('error', '却下理由を入力してください。');
            $this->redirect('/admin/reservations/' . $id);
        }

        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $reservation = $db->fetch(
                'SELECT * FROM reservations WHERE id = ? AND status = "pending" FOR UPDATE',
                [$id]
            );
            if ($reservation === false) {
                throw new RuntimeException('予約が見つからないか、すでに処理済みです。');
            }
            Reservation::updateStatus(
                $id,
                Reservation::STATUS_REJECTED,
                (int) Auth::getUser()['id'],
                $reason
            );
            $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            Session::flash('error', $e->getMessage());
            $this->redirect('/admin/reservations/' . $id);
        }

        (new LogService())->record(
            'reservation.reject',
            'reservations',
            $id,
            null,
            ['status' => 'rejected', 'reason' => $reason]
        );
        $this->notifyRejection($id, $reason);

        Session::flash('success', '予約を却下しました。');
        $this->redirect('/admin/reservations/' . $id);
    }

    private function notifyApproval(int $reservationId): void
    {
        $row = Database::getInstance()->fetch(
            'SELECT r.*, c.company_name, c.email
             FROM reservations r
             JOIN customers c ON c.id = r.customer_id
             WHERE r.id = ?',
            [$reservationId]
        );
        if ($row !== false && !empty($row['email'])) {
            (new MailService())->sendApprovalMail($row, $row);
        }
    }

    private function notifyRejection(int $reservationId, string $reason): void
    {
        $row = Database::getInstance()->fetch(
            'SELECT r.*, c.company_name, c.email
             FROM reservations r
             JOIN customers c ON c.id = r.customer_id
             WHERE r.id = ?',
            [$reservationId]
        );
        if ($row !== false && !empty($row['email'])) {
            (new MailService())->sendRejectionMail($row, $row, $reason);
        }
    }
}
