<?php
/**
 * Admin / CompanyController — 自社マスタ編集(常に id=1 の単一レコード)
 */
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Models\CompanySetting;
use App\Services\LogService;

class CompanyController extends Controller
{
    public function show(): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->view('admin/company/edit', [
            'company' => CompanySetting::get(),
            'success' => Session::getFlash('success'),
        ]);
    }

    public function update(): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();

        $data = [
            'name'                    => trim((string) Request::post('name', '')),
            'name_kana'               => trim((string) Request::post('name_kana', '')) ?: null,
            'postal_code'             => trim((string) Request::post('postal_code', '')) ?: null,
            'address'                 => trim((string) Request::post('address', '')) ?: null,
            'phone'                   => trim((string) Request::post('phone', '')) ?: null,
            'fax'                     => trim((string) Request::post('fax', '')) ?: null,
            'email'                   => trim((string) Request::post('email', '')) ?: null,
            'representative_name'     => trim((string) Request::post('representative_name', '')) ?: null,
            'tax_registration_number' => trim((string) Request::post('tax_registration_number', '')) ?: null,
            'bank_name'               => trim((string) Request::post('bank_name', '')) ?: null,
            'bank_branch'             => trim((string) Request::post('bank_branch', '')) ?: null,
            'bank_account_type'       => trim((string) Request::post('bank_account_type', '普通')) ?: '普通',
            'bank_account_number'     => trim((string) Request::post('bank_account_number', '')) ?: null,
            'bank_account_holder'     => trim((string) Request::post('bank_account_holder', '')) ?: null,
            'note'                    => trim((string) Request::post('note', '')) ?: null,
        ];

        if ($data['name'] === '') {
            Session::flash('error', '自社名は必須です。');
            $this->redirect('/admin/company');
        }

        CompanySetting::update($data);
        (new LogService())->record('company.update', 'company_settings', 1, null, $data);
        Session::flash('success', '自社情報を更新しました。');
        $this->redirect('/admin/company');
    }
}
