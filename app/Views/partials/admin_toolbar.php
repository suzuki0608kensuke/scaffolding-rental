<?php
/**
 * 管理画面共通ツールバー
 *
 * 各管理画面の <body> 直下で require する。
 *   require APP_PATH . '/Views/partials/admin_toolbar.php';
 *
 * 左端: 戻るボタン(ブラウザ履歴 or /admin にフォールバック)
 * 右側: 管理系主要ページへの直リンク
 * 現在の URL に応じてアクティブ表示。
 */
declare(strict_types=1);

use App\Core\Auth;

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$me = Auth::getUser() ?? [];

// パスワード再発行申請の未対応件数(失敗しても無視)
$pendingPwResets = 0;
try {
    if (class_exists(\App\Models\PasswordResetRequest::class)) {
        $pendingPwResets = \App\Models\PasswordResetRequest::countPending();
    }
} catch (\Throwable $e) { /* テーブル未作成等は無視 */ }

function _admin_toolbar_active(string $current, string $target): string {
    if ($target === '/admin') {
        return $current === '/admin' ? ' active' : '';
    }
    return str_starts_with($current, $target) ? ' active' : '';
}
?>
<style>
.atoolbar {
    background: #111827;
    border-bottom: 1px solid #1f2937;
    padding: 10px 20px;
    position: sticky; top: 0; z-index: 90;
    box-shadow: 0 2px 8px rgba(0,0,0,.25);
}
.atoolbar-inner {
    max-width: 1200px; margin: 0 auto;
    display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
}
.atoolbar .btn-back {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 8px 14px; background: rgba(255,255,255,.08); color: #f9fafb;
    border: 1px solid rgba(255,255,255,.15); border-radius: 8px;
    font-size: 13px; font-weight: 600; cursor: pointer;
    transition: all .15s;
    font-family: inherit;
}
.atoolbar .btn-back:hover { background: rgba(255,255,255,.16); border-color: rgba(255,255,255,.3); }
.atoolbar .sep {
    width: 1px; height: 20px; background: rgba(255,255,255,.2);
}
.atoolbar .nav-jump {
    display: flex; gap: 4px; flex-wrap: wrap; flex: 1;
}
.atoolbar .nav-jump a {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 8px 12px; border-radius: 8px; text-decoration: none;
    color: #cbd5e1; font-size: 13px; font-weight: 500;
    transition: all .15s;
}
.atoolbar .nav-jump a:hover { background: rgba(255,255,255,.1); color: #fff; text-decoration: none; }
.atoolbar .nav-jump a.active {
    background: #2563EB; color: #fff; font-weight: 700;
    box-shadow: 0 2px 8px rgba(37,99,235,.4);
}
.atoolbar .nav-jump a .pw-badge {
    background: #DC2626; color: #fff; font-size: 10px; font-weight: 800;
    padding: 1px 6px; border-radius: 999px; margin-left: 4px;
    box-shadow: 0 0 0 2px rgba(220,38,38,.25);
}
.atoolbar .hint {
    font-size: 11px; color: #6b7280;
    margin-left: auto;
}
@media(max-width:640px){
    .atoolbar .hint { display:none; }
    .atoolbar .nav-jump a { padding: 6px 10px; font-size: 12px; }
}
</style>
<div class="atoolbar">
  <div class="atoolbar-inner">
    <button type="button" class="btn-back"
            onclick="if (history.length > 1) history.back(); else location.href='/admin';"
            title="前のページに戻る">
      ← 戻る
    </button>
    <span class="sep"></span>
    <nav class="nav-jump" aria-label="管理クイックナビ">
      <a href="/admin"                             class="<?= trim(_admin_toolbar_active($currentPath, '/admin')) ?>">📊 ダッシュボード</a>
      <a href="/admin/inventory"                   class="<?= trim(_admin_toolbar_active($currentPath, '/admin/inventory')) ?>">📈 在庫利用状況</a>
      <a href="/admin/reservations?status=pending" class="<?= trim(_admin_toolbar_active($currentPath, '/admin/reservations')) ?>">📋 予約一覧</a>
      <a href="/admin/picking"                     class="<?= trim(_admin_toolbar_active($currentPath, '/admin/picking')) ?>">🚚 ピッキング</a>
      <?php
        // 「📝 発注」は新規発注ページへ直結。/admin/inbound/create と /admin/orders 配下でアクティブ
        $orderActive = preg_match('#^/admin/(orders|inbound/create)#', $currentPath) ? ' active' : '';
      ?>
      <a href="/admin/orders" class="<?= trim($orderActive) ?>" title="仕入先への新規発注">📝 発注</a>
      <a href="/admin/inbound"                     class="<?= trim(_admin_toolbar_active($currentPath, '/admin/inbound')) ?>" title="商品到着後の入荷確認・履歴">📥 入荷</a>
      <a href="/admin/supplier-invoices"           class="<?= trim(_admin_toolbar_active($currentPath, '/admin/supplier-invoices')) ?>">📃 仕入請求</a>
      <a href="/admin/password-resets"             class="<?= trim(_admin_toolbar_active($currentPath, '/admin/password-resets')) ?>">🔐 PW申請<?php if ($pendingPwResets > 0): ?><span class="pw-badge"><?= $pendingPwResets ?></span><?php endif; ?></a>
      <?php if (($me['role'] ?? '') === 'admin'): ?>
      <a href="/admin/logs"                        class="<?= trim(_admin_toolbar_active($currentPath, '/admin/logs')) ?>" title="監査ログ(admin のみ)">📜 ログ</a>
      <?php endif; ?>
      <?php
        // マスタ系(部材/仕入先/顧客/自社)はハブ画面に集約。配下ページでもアクティブ表示
        $masterActive = preg_match('#^/admin/(masters|materials|suppliers|customers|company)#', $currentPath) ? ' active' : '';
      ?>
      <a href="/admin/masters" class="<?= trim($masterActive) ?>" title="部材マスタ・仕入先マスタ・自社マスタ">⚙ マスタ管理</a>
    </nav>
    <span class="hint">※ 「戻る」は前のページへ、メニューは別ページへ移動</span>
  </div>
</div>
