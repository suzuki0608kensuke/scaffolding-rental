<?php
/**
 * Admin / SupplierController — 仕入先マスタ管理
 *
 *   GET  /admin/suppliers              一覧
 *   GET  /admin/suppliers/create       新規登録フォーム
 *   POST /admin/suppliers              新規登録
 *   GET  /admin/suppliers/{id}/edit    編集フォーム
 *   POST /admin/suppliers/{id}/edit    更新
 *   POST /admin/suppliers/{id}/delete  論理削除
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Models\Material;
use App\Models\Supplier;
use App\Models\SupplierMaterial;
use App\Models\User;
use App\Services\LogService;

class SupplierController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->view('admin/suppliers/index', [
            'suppliers' => Supplier::findAll(),
            'success'   => Session::getFlash('success'),
        ]);
    }

    public function showCreate(): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->view('admin/suppliers/form', [
            'mode'     => 'create',
            'supplier' => null,
            'old'      => (array) Session::getFlash('_old', []),
            'error'    => Session::getFlash('error'),
        ]);
    }

    public function create(): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();
        $data = $this->collectFormData();
        $err  = $this->validate($data);
        if ($err !== null) {
            Session::flash('error', $err);
            Session::flash('_old', array_merge($data, [
                'user_name'  => (string) Request::post('user_name', ''),
                'user_email' => (string) Request::post('user_email', ''),
            ]));
            $this->redirect('/admin/suppliers/create');
        }

        // 仕入先ポータル ID 同時発行(任意)
        $issueUser = (int) Request::post('issue_user', 0) === 1;
        $userName  = trim((string) Request::post('user_name', ''));
        $userEmail = trim((string) Request::post('user_email', ''));
        if ($issueUser) {
            if ($userName === '' || $userEmail === '' || !filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
                Session::flash('error', '専用 ID 同時発行を選択した場合、担当者名と有効なメールアドレスが必要です。');
                Session::flash('_old', array_merge($data, [
                    'user_name' => $userName, 'user_email' => $userEmail,
                ]));
                $this->redirect('/admin/suppliers/create');
            }
            if (User::emailExists($userEmail)) {
                Session::flash('error', "メールアドレス {$userEmail} は既に使用されています。");
                Session::flash('_old', array_merge($data, [
                    'user_name' => $userName, 'user_email' => $userEmail,
                ]));
                $this->redirect('/admin/suppliers/create');
            }
        }

        $newId = Supplier::create($data);
        (new LogService())->record('supplier.create', 'suppliers', $newId, null, $data);

        if ($issueUser) {
            $password = self::randomPassword(12);
            $userId = User::createForSupplier($newId, $userName, $userEmail, $password);
            (new LogService())->record('supplier_user.create', 'users', $userId, null,
                ['supplier_id' => $newId, 'email' => $userEmail]);
            Session::flash('success',
                "仕入先「{$data['name']}」と専用ポータル ID「{$userEmail}」を登録しました。");
            Session::flash('new_password', ['email' => $userEmail, 'password' => $password]);
            $this->redirect('/admin/suppliers/' . $newId);
        }

        Session::flash('success', "仕入先「{$data['name']}」を登録しました。");
        $this->redirect('/admin/suppliers/' . $newId);
    }

    public function showEdit(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $supplier = Supplier::findById($id);
        if ($supplier === null) $this->notFound();
        $this->view('admin/suppliers/form', [
            'mode'           => 'edit',
            'supplier'       => $supplier,
            'materialCount'  => Supplier::materialCount($id),
            'inboundCount'   => Supplier::inboundCount($id),
            'isAdmin'        => (Auth::getUser()['role'] ?? '') === 'admin',
            'old'            => (array) Session::getFlash('_old', []),
            'error'          => Session::getFlash('error'),
        ]);
    }

    public function update(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();
        $supplier = Supplier::findById($id);
        if ($supplier === null) $this->notFound();
        $data = $this->collectFormData();
        $data['is_active'] = (int) Request::post('is_active', 1) === 1 ? 1 : 0;
        $err = $this->validate($data);
        if ($err !== null) {
            Session::flash('error', $err);
            Session::flash('_old', $data);
            $this->redirect('/admin/suppliers/' . $id . '/edit');
        }
        Supplier::update($id, $data);
        (new LogService())->record('supplier.update', 'suppliers', $id, $supplier, $data);
        Session::flash('success', "仕入先「{$data['name']}」を更新しました。");
        $this->redirect('/admin/suppliers');
    }

    public function delete(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();
        $supplier = Supplier::findById($id);
        if ($supplier === null) $this->notFound();
        Supplier::softDelete($id);
        (new LogService())->record('supplier.delete', 'suppliers', $id, $supplier, null);
        Session::flash('success', "仕入先「{$supplier['name']}」を無効化しました。");
        $this->redirect('/admin/suppliers');
    }

    /**
     * POST /admin/suppliers/{id}/hard-delete — 物理削除(完全削除)
     *
     * 安全策:
     *  - admin ロールのみ実行可(staff には不可)
     *  - 確認用に POST パラメータ 'confirm_name' に正確な仕入先名を要求
     *  - 取扱部材マッピングは CASCADE で同時削除される(明示警告)
     *  - 過去の入荷履歴は残る(supplier_id が NULL になる)
     */
    public function hardDelete(int $id): void
    {
        Auth::requireRole('admin');           // ★ admin のみ
        $this->verifyCsrf();

        $supplier = Supplier::findById($id);
        if ($supplier === null) $this->notFound();

        // 確認用入力: 仕入先名を正確に入力させる
        $confirmName = trim((string) Request::post('confirm_name', ''));
        if ($confirmName !== (string) $supplier['name']) {
            Session::flash('error',
                '完全削除を中止しました。確認入力欄に仕入先名「' . $supplier['name'] . '」を正確に入力してください。');
            $this->redirect('/admin/suppliers/' . $id . '/edit');
        }

        $materialCount = Supplier::materialCount($id);
        $inboundCount  = Supplier::inboundCount($id);

        Supplier::hardDelete($id);

        (new LogService())->record('supplier.hard_delete', 'suppliers', $id, $supplier, [
            'cascaded_supplier_materials' => $materialCount,
            'orphaned_inbound_records'    => $inboundCount,
        ]);

        Session::flash('success',
            "仕入先「{$supplier['name']}」を完全削除しました。"
            . "(取扱部材 {$materialCount} 件を同時削除、過去の入荷 {$inboundCount} 件は仕入先名なしで残存)");
        $this->redirect('/admin/suppliers');
    }

    /** GET /admin/suppliers/{id} — 仕入先詳細(取扱部材一覧) */
    public function show(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $supplier = Supplier::findById($id);
        if ($supplier === null) $this->notFound();

        $materials = SupplierMaterial::findMaterialsBySupplier($id);

        // 「未取扱」の部材リスト(追加ドロップダウン用)
        $registeredIds = array_column($materials, 'material_id');
        $allMaterials = array_filter(
            Material::findAllActive(),
            static fn(array $m): bool => !in_array((int) $m['id'], array_map('intval', $registeredIds), true)
        );

        $this->view('admin/suppliers/show', [
            'supplier'     => $supplier,
            'materials'    => $materials,
            'allMaterials' => array_values($allMaterials),
            'portalUsers'  => User::findBySupplierId($id),
            'newPassword'  => Session::getFlash('new_password'),
            'success'      => Session::getFlash('success'),
            'error'        => Session::getFlash('error'),
        ]);
    }

    /** POST /admin/suppliers/{id}/users — 仕入先ポータル用ユーザーを新規発行 */
    public function addUser(int $supplierId): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();

        $supplier = Supplier::findById($supplierId);
        if ($supplier === null) $this->notFound();

        $name  = trim((string) Request::post('name', ''));
        $email = trim((string) Request::post('email', ''));
        $genPw = (int) Request::post('generate_password', 1) === 1;
        $rawPw = (string) Request::post('password', '');

        if ($name === '')  $this->bounceShow($supplierId, '担当者名を入力してください。');
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->bounceShow($supplierId, 'メールアドレスの形式が不正です。');
        }
        if (User::emailExists($email)) {
            $this->bounceShow($supplierId, 'このメールアドレスは既に登録されています。');
        }

        $password = $genPw ? self::randomPassword(12) : $rawPw;
        if (mb_strlen($password) < 8) {
            $this->bounceShow($supplierId, 'パスワードは8文字以上必要です。');
        }

        $newId = User::createForSupplier($supplierId, $name, $email, $password);
        (new LogService())->record('supplier_user.create', 'users', $newId, null,
            ['supplier_id' => $supplierId, 'email' => $email]);

        Session::flash('success', "仕入先ポータルユーザー「{$email}」を発行しました。");
        if ($genPw) {
            Session::flash('new_password', ['email' => $email, 'password' => $password]);
        }
        $this->redirect('/admin/suppliers/' . $supplierId);
    }

    /** POST /admin/suppliers/{id}/users/{userId}/reset-password */
    public function resetUserPassword(int $supplierId, int $userId): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();

        $user = User::findById($userId);
        if ($user === null || (int)($user['supplier_id'] ?? 0) !== $supplierId) {
            $this->bounceShow($supplierId, '対象ユーザーが見つかりません。');
        }
        $newPw = self::randomPassword(12);
        User::resetPassword($userId, $newPw);
        (new LogService())->record('supplier_user.reset_password', 'users', $userId, null,
            ['supplier_id' => $supplierId]);

        Session::flash('success', "「{$user['email']}」のパスワードを再発行しました。");
        Session::flash('new_password', ['email' => $user['email'], 'password' => $newPw]);
        $this->redirect('/admin/suppliers/' . $supplierId);
    }

    /** POST /admin/suppliers/{id}/users/{userId}/toggle */
    public function toggleUser(int $supplierId, int $userId): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();

        $user = User::findById($userId);
        if ($user === null || (int)($user['supplier_id'] ?? 0) !== $supplierId) {
            $this->bounceShow($supplierId, '対象ユーザーが見つかりません。');
        }
        $newActive = ((int)($user['is_active'] ?? 1)) === 1 ? false : true;
        User::setActive($userId, $newActive);
        (new LogService())->record('supplier_user.toggle', 'users', $userId, $user,
            ['is_active' => $newActive ? 1 : 0]);

        Session::flash('success', "「{$user['email']}」を" . ($newActive ? '有効化' : '無効化') . 'しました。');
        $this->redirect('/admin/suppliers/' . $supplierId);
    }

    private static function randomPassword(int $len): string
    {
        $alphabet = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $max = strlen($alphabet) - 1;
        $out = '';
        for ($i = 0; $i < $len; $i++) $out .= $alphabet[random_int(0, $max)];
        return $out;
    }

    private function bounceShow(int $supplierId, string $msg): never
    {
        Session::flash('error', $msg);
        $this->redirect('/admin/suppliers/' . $supplierId);
    }

    /** POST /admin/suppliers/{id}/materials — 取扱部材を追加 */
    public function addMaterial(int $supplierId): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();

        $materialId = (int) Request::post('material_id', 0);
        if ($materialId <= 0) {
            Session::flash('error', '部材を選択してください。');
            $this->redirect('/admin/suppliers/' . $supplierId);
        }
        if (SupplierMaterial::findBySupplierAndMaterial($supplierId, $materialId) !== null) {
            Session::flash('error', 'この部材は既に取扱登録されています(編集してください)。');
            $this->redirect('/admin/suppliers/' . $supplierId);
        }

        SupplierMaterial::create([
            'supplier_id'    => $supplierId,
            'material_id'    => $materialId,
            'supplier_code'  => trim((string) Request::post('supplier_code', '')) ?: null,
            'unit_price'     => max(0, (int) Request::post('unit_price', 0)),
            'lead_time_days' => Request::post('lead_time_days') !== '' ? (int) Request::post('lead_time_days') : null,
            'min_order_qty'  => Request::post('min_order_qty')  !== '' ? (int) Request::post('min_order_qty')  : null,
            'is_preferred'   => (int) Request::post('is_preferred', 0) === 1 ? 1 : 0,
            'note'           => trim((string) Request::post('note', '')) ?: null,
        ]);

        Session::flash('success', '取扱部材を追加しました。');
        $this->redirect('/admin/suppliers/' . $supplierId);
    }

    /** POST /admin/suppliers/{id}/materials/{smId}/edit — 取扱部材編集 */
    public function updateMaterial(int $supplierId, int $smId): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();

        $sm = SupplierMaterial::findById($smId);
        if ($sm === null || (int) $sm['supplier_id'] !== $supplierId) {
            Session::flash('error', '取扱情報が見つかりません。');
            $this->redirect('/admin/suppliers/' . $supplierId);
        }

        SupplierMaterial::update($smId, [
            'material_id'    => (int) $sm['material_id'],   // 推奨フラグの排他制御に必要
            'supplier_code'  => trim((string) Request::post('supplier_code', '')) ?: null,
            'unit_price'     => max(0, (int) Request::post('unit_price', 0)),
            'lead_time_days' => Request::post('lead_time_days') !== '' ? (int) Request::post('lead_time_days') : null,
            'min_order_qty'  => Request::post('min_order_qty')  !== '' ? (int) Request::post('min_order_qty')  : null,
            'is_preferred'   => (int) Request::post('is_preferred', 0) === 1 ? 1 : 0,
            'note'           => trim((string) Request::post('note', '')) ?: null,
        ]);

        Session::flash('success', '取扱部材を更新しました。');
        $this->redirect('/admin/suppliers/' . $supplierId);
    }

    /** POST /admin/suppliers/{id}/materials/{smId}/delete — 取扱部材削除 */
    public function deleteMaterial(int $supplierId, int $smId): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();
        SupplierMaterial::delete($smId);
        Session::flash('success', '取扱部材を削除しました。');
        $this->redirect('/admin/suppliers/' . $supplierId);
    }

    private function collectFormData(): array
    {
        $method = (string) Request::post('payment_method', 'closing_date');
        if (!in_array($method, ['per_transaction', 'closing_date'], true)) $method = 'closing_date';
        return [
            'name'                 => trim((string) Request::post('name', '')),
            'name_kana'            => trim((string) Request::post('name_kana', '')) ?: null,
            'postal_code'          => trim((string) Request::post('postal_code', '')) ?: null,
            'address'              => trim((string) Request::post('address', '')) ?: null,
            'phone'                => trim((string) Request::post('phone', '')) ?: null,
            'fax'                  => trim((string) Request::post('fax', '')) ?: null,
            'email'                => trim((string) Request::post('email', '')) ?: null,
            'contact_name'         => trim((string) Request::post('contact_name', '')) ?: null,
            'payment_terms'        => trim((string) Request::post('payment_terms', '')) ?: null,
            'payment_method'       => $method,
            'closing_day'          => Request::post('closing_day') !== '' ? (int) Request::post('closing_day') : null,
            'payment_offset_month' => Request::post('payment_offset_month') !== '' ? (int) Request::post('payment_offset_month') : null,
            'payment_day'          => Request::post('payment_day') !== '' ? (int) Request::post('payment_day') : null,
            'note'                 => trim((string) Request::post('note', '')) ?: null,
        ];
    }

    private function validate(array $data): ?string
    {
        if ($data['name'] === '') return '仕入先名は必須です。';
        if (mb_strlen($data['name']) > 200) return '仕入先名は200文字以内で入力してください。';
        if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return 'メールアドレスの形式が不正です。';
        }
        return null;
    }

    private function notFound(): never
    {
        http_response_code(404);
        echo '<h1>404 Not Found</h1><p>仕入先が見つかりません。</p>';
        exit;
    }
}
