<?php
/**
 * Admin / LendingController — 貸出登録 (A-05)
 *
 *   GET  /admin/reservations/{id}/lend   貸出登録フォーム
 *   POST /admin/reservations/{id}/lend   実貸出記録を作成 → status=lending
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Models\LendingRecord;
use App\Models\Reservation;
use App\Services\LogService;
use RuntimeException;
use Throwable;

class LendingController extends Controller
{
    public function showForm(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);

        $reservation = Reservation::findById($id);
        if ($reservation === null || $reservation['status'] !== Reservation::STATUS_APPROVED) {
            Session::flash('error', '承認済みの予約のみ貸出登録できます。');
            $this->redirect('/admin/reservations/' . $id);
        }
        $items = Reservation::findItems($id);

        $this->view('admin/lending/create', [
            'reservation' => $reservation,
            'items'       => $items,
            'today'       => date('Y-m-d'),
            'error'       => Session::getFlash('error'),
        ]);
    }

    public function create(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();

        $lentDate     = (string) Request::post('lent_at', '');
        $receiverName = (string) Request::post('receiver_name', '');
        $vehicleNo    = (string) Request::post('vehicle_no', '');
        $note         = (string) Request::post('note', '');
        $quantities   = (array)  Request::post('quantities', []);

        if ($lentDate === '') {
            Session::flash('error', '貸出日を入力してください。');
            $this->redirect('/admin/reservations/' . $id . '/lend');
        }

        $items = Reservation::findItems($id);
        $lendItems = [];
        foreach ($items as $it) {
            $itemId = (int) $it['id'];
            $qty    = isset($quantities[$itemId]) ? (int) $quantities[$itemId] : (int) ($it['approved_quantity'] ?? $it['quantity']);
            if ($qty <= 0) {
                continue;
            }
            $lendItems[] = [
                'material_id' => (int) $it['material_id'],
                'quantity'    => $qty,
            ];
        }
        if ($lendItems === []) {
            Session::flash('error', '貸出する部材がありません。');
            $this->redirect('/admin/reservations/' . $id . '/lend');
        }

        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $reservation = $db->fetch(
                'SELECT * FROM reservations WHERE id = ? AND status = "approved" FOR UPDATE',
                [$id]
            );
            if ($reservation === false) {
                throw new RuntimeException('予約が承認済みではありません。');
            }

            LendingRecord::create(
                [
                    'reservation_id' => $id,
                    'lent_at'        => $lentDate . ' ' . date('H:i:s'),
                    'lent_by'        => (int) Auth::getUser()['id'],
                    'receiver_name'  => $receiverName !== '' ? $receiverName : null,
                    'vehicle_no'     => $vehicleNo    !== '' ? $vehicleNo    : null,
                    'note'           => $note         !== '' ? $note         : null,
                ],
                $lendItems
            );

            Reservation::updateStatus($id, Reservation::STATUS_LENDING);
            Reservation::setActualStartDate($id, $lentDate);

            $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            Session::flash('error', $e->getMessage());
            $this->redirect('/admin/reservations/' . $id . '/lend');
        }

        (new LogService())->record('reservation.lend', 'reservations', $id, null, ['lent_at' => $lentDate]);
        Session::flash('success', '貸出を登録しました。');
        $this->redirect('/admin/reservations/' . $id);
    }
}
