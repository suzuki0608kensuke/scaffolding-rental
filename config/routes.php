<?php
/**
 * ルーティング定義
 *
 * 役割: 全 URL → Controller@action のマッピングを集約する。
 * App.php から require され、戻り値の関数に Router インスタンスが渡される。
 *
 * ハンドラ表記:
 *   - 'Customer\AuthController@showLogin' → App\Controllers\Customer\AuthController::showLogin()
 *   - 'Admin\ReservationController@approve' → App\Controllers\Admin\ReservationController::approve()
 *   - クロージャも可(暫定処理用)
 */

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Database;
use App\Core\Router;
use App\Core\Session;
use App\Models\User;

return function (Router $r): void {

    // =================================================================
    // 顧客ポータル
    // =================================================================
    $r->get('/', 'Customer\HomeController@index');

    // -----------------------------------------------------------------
    // 開発用クイックログイン: ワンクリックで指定ロールでログインする
    //   APP_ENV=production では 404 を返す(本番事故防止)
    //   /dev/as-customer  顧客でログイン → /
    //   /dev/as-staff     担当者でログイン → /admin
    //   /dev/as-admin     管理者でログイン → /admin
    // -----------------------------------------------------------------
    $devLogin = function (string $email, string $redirect): void {
        if (($_ENV['APP_ENV'] ?? 'local') === 'production') {
            http_response_code(404);
            echo '404 Not Found';
            return;
        }
        $user = User::findByEmail($email);
        if ($user === null) {
            http_response_code(500);
            echo "テストユーザー {$email} が DB にいません。"
                . "<br>seed_users.php を実行してください: "
                . "<code>docker compose exec php php database/seeds/seed_users.php</code>";
            return;
        }
        // 既ログインなら一旦破棄してから入り直す(ロール切替を確実にするため)
        if (Auth::isLoggedIn()) {
            Session::destroy();
        }
        // updateLastLogin して通常ログインと同じ流れに
        User::updateLastLogin((int) $user['id']);
        Auth::login($user);
        header('Location: ' . $redirect);
        exit;
    };
    $r->get('/dev/as-customer', fn() => $devLogin('customer@example.com', '/'));
    $r->get('/dev/as-staff',    fn() => $devLogin('staff@example.com',    '/admin'));
    $r->get('/dev/as-admin',    fn() => $devLogin('admin@example.com',    '/admin'));
    $r->get('/dev/as-supplier', fn() => $devLogin('ashiba@supplier.example.jp', '/supplier'));

    // 認証
    $r->get ('/login',  'Customer\AuthController@showLogin');
    $r->post('/login',  'Customer\AuthController@login');
    $r->post('/logout', 'Customer\AuthController@logout');

    // 在庫確認(閲覧のみ。見積作成は /quotes/create から行う)
    $r->get('/inventory',       'Customer\InventoryController@index');
    $r->get('/inventory/check', 'Customer\InventoryController@check');

    // 見積作成 3 ステップ
    $r->get ('/quotes/create',       'Customer\QuoteController@createStep1');
    $r->post('/quotes/create/step1', 'Customer\QuoteController@postStep1');
    $r->get ('/quotes/create/step2', 'Customer\QuoteController@createStep2');
    $r->post('/quotes/create/step2', 'Customer\QuoteController@postStep2');
    $r->get ('/quotes/create/step3', 'Customer\QuoteController@createStep3');

    // 見積書(ドラフト)のプレビュー / PDF ダウンロード
    $r->get ('/quotes/preview',      'Customer\QuoteController@previewDraft');
    $r->get ('/quotes/download',     'Customer\QuoteController@downloadDraft');

    // 予約申請 + 一覧 + 詳細
    $r->get ('/reservations/create', 'Customer\ReservationController@showCreate');
    $r->post('/reservations',        'Customer\ReservationController@create');
    $r->get ('/reservations',        'Customer\ReservationController@index');
    $r->get ('/reservations/{id}',   'Customer\ReservationController@show');

    // =================================================================
    // 管理画面
    // =================================================================

    // 認証
    $r->get ('/admin/login',  'Admin\AuthController@showLogin');
    $r->post('/admin/login',  'Admin\AuthController@login');
    $r->post('/admin/logout', 'Admin\AuthController@logout');

    // ダッシュボード
    $r->get('/admin', 'Admin\DashboardController@index');

    // 在庫利用状況(現在貸出/引当 一覧)
    $r->get('/admin/inventory',                 'Admin\InventoryController@index');
    $r->get('/admin/inventory/{id}/lendings',   'Admin\InventoryController@lendings');

    // マスタ管理ハブ(部材/仕入先/自社 の入口を1ページに集約)
    $r->get('/admin/masters',                   'Admin\MasterController@index');

    // 顧客マスタ管理
    $r->get ('/admin/customers',                            'Admin\CustomerController@index');
    $r->get ('/admin/customers/create',                     'Admin\CustomerController@showCreate');
    $r->post('/admin/customers',                            'Admin\CustomerController@create');
    $r->get ('/admin/customers/{id}',                       'Admin\CustomerController@show');
    $r->get ('/admin/customers/{id}/edit',                  'Admin\CustomerController@showEdit');
    $r->post('/admin/customers/{id}/edit',                  'Admin\CustomerController@update');
    $r->post('/admin/customers/{id}/delete',                'Admin\CustomerController@delete');

    // 現場(sites)管理(顧客詳細内)
    $r->post('/admin/customers/{id}/sites',                          'Admin\CustomerController@addSite');
    $r->post('/admin/customers/{id}/sites/{siteId}/edit',            'Admin\CustomerController@updateSite');
    $r->post('/admin/customers/{id}/sites/{siteId}/delete',          'Admin\CustomerController@deleteSite');

    // 予約 一覧 / ガント / 詳細 / 承認 / 却下
    $r->get ('/admin/reservations',                  'Admin\ReservationController@index');
    $r->get ('/admin/reservations/gantt',            'Admin\ReservationController@gantt');
    $r->get ('/admin/reservations/{id}',             'Admin\ReservationController@show');
    $r->post('/admin/reservations/{id}/approve',     'Admin\ReservationController@approve');
    $r->post('/admin/reservations/{id}/reject',      'Admin\ReservationController@reject');

    // 貸出 / 返却
    $r->get ('/admin/reservations/{id}/lend',        'Admin\LendingController@showForm');
    $r->post('/admin/reservations/{id}/lend',        'Admin\LendingController@create');
    $r->get ('/admin/reservations/{id}/return',      'Admin\ReturnController@showForm');
    $r->post('/admin/reservations/{id}/return',      'Admin\ReturnController@create');

    // 請求書発行 + PDF
    $r->get ('/admin/reservations/{id}/invoice',     'Admin\QuoteController@showInvoiceForm');
    $r->post('/admin/reservations/{id}/invoice',     'Admin\QuoteController@issueInvoice');
    $r->get ('/admin/quotes/{id}/pdf',               'Admin\QuoteController@downloadPdf');

    // 倉庫ピッキング(集荷予定一覧 + 現場別出荷リスト)
    $r->get('/admin/picking', 'Admin\PickingController@index');

    // 仕入先マスタ管理
    $r->get ('/admin/suppliers',              'Admin\SupplierController@index');
    $r->get ('/admin/suppliers/create',       'Admin\SupplierController@showCreate');
    $r->post('/admin/suppliers',              'Admin\SupplierController@create');
    $r->get ('/admin/suppliers/{id}/edit',    'Admin\SupplierController@showEdit');
    $r->post('/admin/suppliers/{id}/edit',    'Admin\SupplierController@update');
    $r->post('/admin/suppliers/{id}/delete',       'Admin\SupplierController@delete');
    // hard-delete(物理削除)は運用リスク回避のため UI/ルートから外しています。
    // 必要時は Supplier::hardDelete() を CLI または DB 直接で実行してください。
    // 仕入先詳細 + 取扱部材管理
    $r->get ('/admin/suppliers/{id}',                          'Admin\SupplierController@show');
    $r->post('/admin/suppliers/{id}/materials',                'Admin\SupplierController@addMaterial');
    $r->post('/admin/suppliers/{id}/materials/{smId}/edit',    'Admin\SupplierController@updateMaterial');
    $r->post('/admin/suppliers/{id}/materials/{smId}/delete',  'Admin\SupplierController@deleteMaterial');

    // 仕入先ポータルユーザー(専用 ID)管理
    $r->post('/admin/suppliers/{id}/users',                            'Admin\SupplierController@addUser');
    $r->post('/admin/suppliers/{id}/users/{userId}/reset-password',    'Admin\SupplierController@resetUserPassword');
    $r->post('/admin/suppliers/{id}/users/{userId}/toggle',            'Admin\SupplierController@toggleUser');

    // 自社マスタ
    $r->get ('/admin/company',  'Admin\CompanyController@show');
    $r->post('/admin/company',  'Admin\CompanyController@update');

    // 監査ログ閲覧(admin のみ)
    $r->get ('/admin/logs',                           'Admin\OperationLogController@index');
    $r->get ('/admin/logs/{id}',                      'Admin\OperationLogController@show');

    // 仕入先からのパスワードリセット申請
    $r->get ('/admin/password-resets',                'Admin\PasswordResetController@index');
    $r->post('/admin/password-resets/{id}/fulfill',   'Admin\PasswordResetController@fulfill');
    $r->post('/admin/password-resets/{id}/cancel',    'Admin\PasswordResetController@cancel');

    // 仕入先請求書(支払管理)— 請求書の発行は仕入先ポータル側のみ。自社は閲覧と支払処理のみ。
    $r->get ('/admin/supplier-invoices',                'Admin\SupplierInvoiceController@index');
    $r->get ('/admin/supplier-invoices/{id}',           'Admin\SupplierInvoiceController@show');
    $r->post('/admin/supplier-invoices/{id}/pay',       'Admin\SupplierInvoiceController@markPaid');
    $r->post('/admin/supplier-invoices/{id}/cancel',    'Admin\SupplierInvoiceController@cancel');

    // 発注専用画面(入荷から分離した業務UI。データは inbound_records と共有)
    $r->get ('/admin/orders',                    'Admin\OrderController@index');

    // 入荷管理(発注 → 入荷確認 の2段階)
    $r->get ('/admin/inbound',                   'Admin\InboundController@index');
    $r->get ('/admin/inbound/create',            'Admin\InboundController@showCreate');
    $r->post('/admin/inbound',                   'Admin\InboundController@create');
    $r->get ('/admin/inbound/{id}',              'Admin\InboundController@show');
    $r->post('/admin/inbound/{id}/confirm',      'Admin\InboundController@confirm');
    $r->post('/admin/inbound/{id}/cancel',       'Admin\InboundController@cancel');
    $r->post('/admin/inbound/{id}/lock',          'Admin\InboundController@lock');
    $r->post('/admin/inbound/{id}/unlock',        'Admin\InboundController@unlock');

    // 部材マスタ管理(A-07 / A-08)
    $r->get ('/admin/materials',                'Admin\MaterialController@index');
    $r->get ('/admin/materials/create',         'Admin\MaterialController@showCreate');
    $r->post('/admin/materials',                'Admin\MaterialController@create');
    $r->get ('/admin/materials/bulk-upload',    'Admin\MaterialController@showBulkUpload');
    $r->post('/admin/materials/bulk-upload',    'Admin\MaterialController@bulkUpload');
    $r->get ('/admin/materials/{id}/edit',      'Admin\MaterialController@showEdit');
    $r->post('/admin/materials/{id}/edit',      'Admin\MaterialController@update');
    $r->post('/admin/materials/{id}/delete',    'Admin\MaterialController@delete');

    // =================================================================
    // 仕入先ポータル(role=supplier 専用)
    // =================================================================
    // 認証
    $r->get ('/supplier/login',  'Supplier\AuthController@showLogin');
    $r->post('/supplier/login',  'Supplier\AuthController@login');
    $r->post('/supplier/logout', 'Supplier\AuthController@logout');

    // パスワード再発行 申請
    $r->get ('/supplier/forgot-password', 'Supplier\AuthController@showForgot');
    $r->post('/supplier/forgot-password', 'Supplier\AuthController@submitForgot');

    // ホーム
    $r->get ('/supplier',        'Supplier\HomeController@index');

    // 受注
    $r->get ('/supplier/orders',                   'Supplier\OrderController@index');
    $r->get ('/supplier/orders/{id}',              'Supplier\OrderController@show');
    $r->post('/supplier/orders/{id}/in-progress',         'Supplier\OrderController@markInProgress');
    $r->post('/supplier/orders/{id}/ship',                'Supplier\OrderController@markShipped');
    $r->post('/supplier/orders/{id}/revert-to-received',     'Supplier\OrderController@revertToReceived');
    $r->post('/supplier/orders/{id}/revert-to-in-progress',  'Supplier\OrderController@revertToInProgress');

    // 請求書
    $r->get ('/supplier/invoices',          'Supplier\InvoiceController@index');
    $r->get ('/supplier/invoices/create',   'Supplier\InvoiceController@showCreate');
    $r->post('/supplier/invoices',          'Supplier\InvoiceController@create');
    $r->get ('/supplier/invoices/{id}',     'Supplier\InvoiceController@show');

    // =================================================================
    // API(Ajax 用)
    // =================================================================
    $r->get('/api/postal', 'Api\PostalController@lookup');

    // =================================================================
    // 死活確認(本番でも残す)
    // =================================================================
    $r->get('/healthcheck', function (): void {
        header('Content-Type: text/plain; charset=utf-8');
        echo 'OK';
    });
};
