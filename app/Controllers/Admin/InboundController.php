<?php
/**
 * Admin / InboundController — 入荷管理
 *
 *   GET  /admin/inbound          一覧
 *   GET  /admin/inbound/create   新規入荷登録(部材選択 + 数量・単価)
 *   POST /admin/inbound          入荷確定 (在庫加算 + material_stocks 履歴)
 *   GET  /admin/inbound/{id}     入荷詳細
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Models\InboundRecord;
use App\Models\Material;
use App\Models\Supplier;
use App\Services\LogService;
use RuntimeException;

class InboundController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['staff', 'admin']);
        // 既定は「ordered(入荷待ち)」= 確認すべきものを優先表示。?status=all で全件、?status=received 等で個別フィルタ
        $statusFilter = (string) Request::get('status', 'ordered');
        if ($statusFilter === 'all') $statusFilter = '';
        $records = InboundRecord::findRecent(100, $statusFilter !== '' ? $statusFilter : null);
        $this->view('admin/inbound/index', [
            'records'      => $records,
            'counts'       => InboundRecord::countByStatus(),
            'statusFilter' => $statusFilter,
            'success'      => Session::getFlash('success'),
            'error'        => Session::getFlash('error'),
        ]);
    }

    public function showCreate(): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->view('admin/inbound/create', [
            'suppliers'         => Supplier::findAllActive(),
            'materials'         => Material::findAllActive(),
            'today'             => date('Y-m-d'),
            'prefillSupplierId' => null,
            'prefillMaterialId' => null,
            'prefillUnitPrice'  => null,
            'error'             => Session::getFlash('error'),
        ]);
    }

    public function create(): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();

        $supplierIdRaw = (string) Request::post('supplier_id', '');
        $supplierId    = $supplierIdRaw === '' ? null : (int) $supplierIdRaw;
        $receivedAt    = (string) Request::post('received_at', '');
        $note          = (string) Request::post('note', '');
        $materialIds   = (array)  Request::post('material_id',  []);
        $quantities    = (array)  Request::post('quantity',     []);
        $unitPrices    = (array)  Request::post('unit_price',   []);
        $itemNotes     = (array)  Request::post('item_note',    []);

        if ($receivedAt === '') {
            $this->bounce('入荷日を入力してください。');
        }

        $items = [];
        foreach ($materialIds as $idx => $mid) {
            $mid = (int) $mid;
            $qty = (int) ($quantities[$idx] ?? 0);
            if ($mid <= 0 || $qty <= 0) continue;
            $items[] = [
                'material_id' => $mid,
                'quantity'    => $qty,
                'unit_price'  => max(0, (int) ($unitPrices[$idx] ?? 0)),
                'note'        => trim((string) ($itemNotes[$idx] ?? '')) ?: null,
            ];
        }

        if ($items === []) {
            $this->bounce('入荷部材を1つ以上入力してください(数量 > 0)。');
        }

        try {
            $newId = InboundRecord::create(
                [
                    'supplier_id'      => $supplierId,
                    'expected_arrival' => $receivedAt,
                    'received_by'      => (int) Auth::getUser()['id'],
                    'note'             => $note !== '' ? $note : null,
                ],
                $items
            );
            // 仕入先 × 部材の「最終発注日時」を更新(参考情報)
            if ($supplierId !== null) {
                foreach ($items as $it) {
                    \App\Models\SupplierMaterial::touchLastOrdered($supplierId, (int) $it['material_id']);
                }
            }
        } catch (RuntimeException $e) {
            $this->bounce('入荷登録に失敗しました: ' . $e->getMessage());
        }

        (new LogService())->record('inbound.create', 'inbound_records', $newId, null, [
            'supplier_id' => $supplierId,
            'item_count'  => count($items),
        ]);
        Session::flash('success', '発注を登録しました。商品到着後「入荷確認」を行うと在庫が反映されます。');
        $this->redirect('/admin/inbound/' . $newId);
    }

    /** POST /admin/inbound/{id}/confirm — 入荷確認(在庫加算) */
    public function confirm(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();
        try {
            InboundRecord::confirmReceive($id, (int) Auth::getUser()['id']);
        } catch (\Throwable $e) {
            Session::flash('error', '入荷確認に失敗しました: ' . $e->getMessage());
            $this->redirect('/admin/inbound/' . $id);
        }
        (new \App\Services\LogService())->record('inbound.confirm', 'inbound_records', $id);
        Session::flash('success', '入荷を確認しました。在庫が加算されました。');
        $this->redirect('/admin/inbound/' . $id);
    }

    /** POST /admin/inbound/{id}/unlock — 案件ロック解除(admin のみ) */
    public function unlock(int $id): void
    {
        Auth::requireRole('admin');
        $this->verifyCsrf();
        $reason = trim((string) Request::post('reason', ''));
        if ($reason === '') {
            Session::flash('error', 'ロック解除には理由の入力が必須です。');
            $this->redirect('/admin/inbound/' . $id);
        }
        $rec = InboundRecord::findById($id);
        if ($rec === null) $this->bounce('対象の入荷記録が見つかりません。');
        if ((int)($rec['is_locked'] ?? 0) === 0) {
            Session::flash('error', 'この案件はロック中ではありません。');
            $this->redirect('/admin/inbound/' . $id);
        }
        InboundRecord::unlock($id, (int) Auth::getUser()['id'], $reason);
        (new \App\Services\LogService())->record('inbound.unlock', 'inbound_records', $id, $rec, ['reason' => $reason]);
        Session::flash('success', '🔓 案件のロックを解除しました(理由: ' . $reason . ')');
        $this->redirect('/admin/inbound/' . $id);
    }

    /** POST /admin/inbound/{id}/lock — 案件を手動ロック(admin のみ) */
    public function lock(int $id): void
    {
        Auth::requireRole('admin');
        $this->verifyCsrf();
        $reason = trim((string) Request::post('reason', '')) ?: '管理者による手動ロック';
        $rec = InboundRecord::findById($id);
        if ($rec === null) $this->bounce('対象の入荷記録が見つかりません。');
        if ((int)($rec['is_locked'] ?? 0) === 1) {
            Session::flash('error', 'この案件は既にロック中です。');
            $this->redirect('/admin/inbound/' . $id);
        }
        InboundRecord::lock($id, (int) Auth::getUser()['id'], $reason);
        (new \App\Services\LogService())->record('inbound.lock', 'inbound_records', $id, $rec, ['reason' => $reason]);
        Session::flash('success', '🔒 案件をロックしました。');
        $this->redirect('/admin/inbound/' . $id);
    }

    /** POST /admin/inbound/{id}/cancel — 発注取消(ordered のみ) */
    public function cancel(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();
        try {
            InboundRecord::cancel($id);
        } catch (\Throwable $e) {
            Session::flash('error', '取消に失敗しました: ' . $e->getMessage());
            $this->redirect('/admin/inbound/' . $id);
        }
        (new \App\Services\LogService())->record('inbound.cancel', 'inbound_records', $id);
        Session::flash('success', '発注を取り消しました。');
        $this->redirect('/admin/inbound');
    }

    public function show(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $record = InboundRecord::findById($id);
        if ($record === null) {
            http_response_code(404);
            echo '<h1>404 Not Found</h1><p>入荷記録が見つかりません。</p>';
            exit;
        }
        $this->view('admin/inbound/show', [
            'record'  => $record,
            'items'   => InboundRecord::findItems($id),
            'success' => Session::getFlash('success'),
        ]);
    }

    private function bounce(string $msg): never
    {
        Session::flash('error', $msg);
        $this->redirect('/admin/inbound/create');
    }
}
