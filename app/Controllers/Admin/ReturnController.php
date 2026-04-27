<?php
/**
 * Admin / ReturnController — 返却登録 (A-06)
 *
 *   GET  /admin/reservations/{id}/return   返却登録フォーム
 *   POST /admin/reservations/{id}/return   返却記録 + 状態 + 追加料金
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Models\Reservation;
use App\Models\ReturnRecord;
use App\Services\LogService;
use RuntimeException;
use Throwable;

class ReturnController extends Controller
{
    public function showForm(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);

        $reservation = Reservation::findById($id);
        if ($reservation === null || $reservation['status'] !== Reservation::STATUS_LENDING) {
            Session::flash('error', '貸出中の予約のみ返却登録できます。');
            $this->redirect('/admin/reservations/' . $id);
        }
        $items = Reservation::findItems($id);

        $this->view('admin/returns/create', [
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

        $returnedAt  = (string) Request::post('returned_at', '');
        $damageNote  = (string) Request::post('damage_note', '');
        $note        = (string) Request::post('note', '');
        $quantities  = (array)  Request::post('quantities', []);
        $conditions  = (array)  Request::post('conditions', []);
        $extras      = (array)  Request::post('extra_charges', []);

        if ($returnedAt === '') {
            Session::flash('error', '返却日を入力してください。');
            $this->redirect('/admin/reservations/' . $id . '/return');
        }

        $items = Reservation::findItems($id);
        $returnItems = [];
        $totalExtra = 0;

        foreach ($items as $it) {
            $itemId = (int) $it['id'];
            $qty    = isset($quantities[$itemId]) ? (int) $quantities[$itemId] : (int) ($it['approved_quantity'] ?? $it['quantity']);
            if ($qty <= 0) {
                continue;
            }
            $cond  = (string) ($conditions[$itemId] ?? 'good');
            if (!in_array($cond, ['good', 'damaged', 'lost'], true)) {
                $cond = 'good';
            }
            $extra = max(0, (int) ($extras[$itemId] ?? 0));
            $totalExtra += $extra;

            $returnItems[] = [
                'material_id'    => (int) $it['material_id'],
                'quantity'       => $qty,
                'item_condition' => $cond,
                'extra_charge'   => $extra,
            ];
        }
        if ($returnItems === []) {
            Session::flash('error', '返却する部材がありません。');
            $this->redirect('/admin/reservations/' . $id . '/return');
        }

        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $reservation = $db->fetch(
                'SELECT * FROM reservations WHERE id = ? AND status = "lending" FOR UPDATE',
                [$id]
            );
            if ($reservation === false) {
                throw new RuntimeException('予約が貸出中ではありません。');
            }

            ReturnRecord::create(
                [
                    'reservation_id' => $id,
                    'returned_at'    => $returnedAt . ' ' . date('H:i:s'),
                    'received_by'    => (int) Auth::getUser()['id'],
                    'extra_charge'   => $totalExtra,
                    'damage_note'    => $damageNote !== '' ? $damageNote : null,
                    'note'           => $note       !== '' ? $note       : null,
                ],
                $returnItems
            );

            Reservation::updateStatus($id, Reservation::STATUS_RETURNED);
            Reservation::setActualEndDate($id, $returnedAt);

            $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            Session::flash('error', $e->getMessage());
            $this->redirect('/admin/reservations/' . $id . '/return');
        }

        (new LogService())->record('reservation.return', 'reservations', $id, null, [
            'returned_at' => $returnedAt,
            'extra_charge' => $totalExtra,
        ]);
        Session::flash('success', '返却を登録しました。請求書発行に進めます。');
        $this->redirect('/admin/reservations/' . $id);
    }
}
