<?php
/**
 * Admin / CustomerController — 顧客マスタ管理
 *
 *   GET  /admin/customers                  一覧
 *   GET  /admin/customers/create           新規登録フォーム
 *   POST /admin/customers                  新規登録
 *   GET  /admin/customers/{id}             顧客詳細(現場一覧 + 取引履歴サマリ)
 *   GET  /admin/customers/{id}/edit        編集フォーム
 *   POST /admin/customers/{id}/edit        更新
 *   POST /admin/customers/{id}/delete      論理削除
 *
 *   現場(sites):
 *   POST /admin/customers/{id}/sites                       現場追加
 *   POST /admin/customers/{id}/sites/{siteId}/edit         現場編集
 *   POST /admin/customers/{id}/sites/{siteId}/delete       現場無効化
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Models\Customer;
use App\Models\Site;
use App\Services\LogService;

class CustomerController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->view('admin/customers/index', [
            'customers' => Customer::findAll(),
            'success'   => Session::getFlash('success'),
            'error'     => Session::getFlash('error'),
        ]);
    }

    public function showCreate(): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->view('admin/customers/form', [
            'mode'     => 'create',
            'customer' => null,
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
            Session::flash('_old', $data);
            $this->redirect('/admin/customers/create');
        }
        $newId = Customer::create($data);
        (new LogService())->record('customer.create', 'customers', $newId, null, $data);
        Session::flash('success', "顧客「{$data['company_name']}」を登録しました。");
        $this->redirect('/admin/customers/' . $newId);
    }

    public function show(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $customer = Customer::findById($id);
        if ($customer === null) $this->notFound();
        $this->view('admin/customers/show', [
            'customer' => $customer,
            'sites'    => Site::findAllByCustomer($id),
            'success'  => Session::getFlash('success'),
            'error'    => Session::getFlash('error'),
            'reservationCount' => Customer::reservationCount($id),
        ]);
    }

    public function showEdit(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $customer = Customer::findById($id);
        if ($customer === null) $this->notFound();
        $this->view('admin/customers/form', [
            'mode'             => 'edit',
            'customer'         => $customer,
            'reservationCount' => Customer::reservationCount($id),
            'old'              => (array) Session::getFlash('_old', []),
            'error'            => Session::getFlash('error'),
        ]);
    }

    public function update(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();
        $customer = Customer::findById($id);
        if ($customer === null) $this->notFound();

        $data = $this->collectFormData();
        $data['is_active'] = (int) Request::post('is_active', 1) === 1 ? 1 : 0;
        $err = $this->validate($data);
        if ($err !== null) {
            Session::flash('error', $err);
            Session::flash('_old', $data);
            $this->redirect('/admin/customers/' . $id . '/edit');
        }
        Customer::update($id, $data);
        (new LogService())->record('customer.update', 'customers', $id, $customer, $data);
        Session::flash('success', "顧客「{$data['company_name']}」を更新しました。");
        $this->redirect('/admin/customers/' . $id);
    }

    public function delete(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();
        $customer = Customer::findById($id);
        if ($customer === null) $this->notFound();
        Customer::softDelete($id);
        (new LogService())->record('customer.delete', 'customers', $id, $customer, null);
        Session::flash('success', "顧客「{$customer['company_name']}」を無効化しました。");
        $this->redirect('/admin/customers');
    }

    // ------------------------------------------------------------------
    // 現場(sites)管理
    // ------------------------------------------------------------------

    public function addSite(int $customerId): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();
        $customer = Customer::findById($customerId);
        if ($customer === null) $this->notFound();

        $name = trim((string) Request::post('name', ''));
        if ($name === '') {
            Session::flash('error', '現場名は必須です。');
            $this->redirect('/admin/customers/' . $customerId);
        }
        $newId = Site::create(
            $customerId,
            $name,
            trim((string) Request::post('postal_code', '')) ?: null,
            trim((string) Request::post('address', '')) ?: null,
            trim((string) Request::post('contact_name', '')) ?: null,
            trim((string) Request::post('contact_phone', '')) ?: null,
            trim((string) Request::post('note', '')) ?: null
        );
        (new LogService())->record('site.create', 'sites', $newId, null,
            ['customer_id' => $customerId, 'name' => $name]);
        Session::flash('success', "現場「{$name}」を追加しました。");
        $this->redirect('/admin/customers/' . $customerId);
    }

    public function updateSite(int $customerId, int $siteId): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();

        $site = Site::findById($siteId);
        if ($site === null || (int) $site['customer_id'] !== $customerId) {
            Session::flash('error', '現場が見つかりません。');
            $this->redirect('/admin/customers/' . $customerId);
        }
        $name = trim((string) Request::post('name', ''));
        if ($name === '') {
            Session::flash('error', '現場名は必須です。');
            $this->redirect('/admin/customers/' . $customerId);
        }
        Site::update($siteId, [
            'name'          => $name,
            'postal_code'   => trim((string) Request::post('postal_code', '')) ?: null,
            'address'       => trim((string) Request::post('address', '')) ?: null,
            'contact_name'  => trim((string) Request::post('contact_name', '')) ?: null,
            'contact_phone' => trim((string) Request::post('contact_phone', '')) ?: null,
            'note'          => trim((string) Request::post('note', '')) ?: null,
            'is_active'     => (int) Request::post('is_active', 1) === 1 ? 1 : 0,
        ]);
        (new LogService())->record('site.update', 'sites', $siteId, $site, ['name' => $name]);
        Session::flash('success', "現場「{$name}」を更新しました。");
        $this->redirect('/admin/customers/' . $customerId);
    }

    public function deleteSite(int $customerId, int $siteId): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();
        $site = Site::findById($siteId);
        if ($site === null || (int) $site['customer_id'] !== $customerId) {
            Session::flash('error', '現場が見つかりません。');
            $this->redirect('/admin/customers/' . $customerId);
        }
        Site::softDelete($siteId);
        (new LogService())->record('site.delete', 'sites', $siteId, $site, null);
        Session::flash('success', "現場「{$site['name']}」を無効化しました。");
        $this->redirect('/admin/customers/' . $customerId);
    }

    // ------------------------------------------------------------------
    // private
    // ------------------------------------------------------------------

    private function collectFormData(): array
    {
        $creditLimit = trim((string) Request::post('credit_limit', ''));
        return [
            'company_name'  => trim((string) Request::post('company_name', '')),
            'company_kana'  => trim((string) Request::post('company_kana', '')) ?: null,
            'postal_code'   => trim((string) Request::post('postal_code', '')) ?: null,
            'address'       => trim((string) Request::post('address', '')) ?: null,
            'phone'         => trim((string) Request::post('phone', '')) ?: null,
            'fax'           => trim((string) Request::post('fax', '')) ?: null,
            'email'         => trim((string) Request::post('email', '')) ?: null,
            'credit_limit'  => $creditLimit !== '' ? (int) $creditLimit : null,
            'payment_terms' => trim((string) Request::post('payment_terms', '')) ?: null,
            'note'          => trim((string) Request::post('note', '')) ?: null,
        ];
    }

    private function validate(array $data): ?string
    {
        if ($data['company_name'] === '') return '会社名は必須です。';
        if (mb_strlen($data['company_name']) > 200) return '会社名は200文字以内で入力してください。';
        if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return 'メールアドレスの形式が不正です。';
        }
        return null;
    }

    private function notFound(): never
    {
        http_response_code(404);
        echo '<h1>404 Not Found</h1><p>顧客が見つかりません。</p>';
        exit;
    }
}
