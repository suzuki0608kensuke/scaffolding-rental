<?php
/**
 * 顧客ポータル共通ツールバー
 *
 * 各顧客ページの <body> 直下に require して埋め込む。
 *   require APP_PATH . '/Views/partials/customer_toolbar.php';
 *
 * 左端: 戻るボタン(ブラウザ履歴 or ホームにフォールバック)
 * 右側: 主要ページへの直リンク(ホーム/在庫/見積/予約)
 * 現在の URL に応じてアクティブ表示。
 */
declare(strict_types=1);

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

function _customer_toolbar_active(string $current, string $target): string {
    if ($target === '/') {
        return $current === '/' ? ' active' : '';
    }
    return str_starts_with($current, $target) ? ' active' : '';
}
?>
<style>
.ctoolbar {
    background: #fff;
    border-bottom: 1px solid #e2e8f0;
    padding: 10px 20px;
    position: sticky; top: 0; z-index: 90;
    box-shadow: 0 1px 3px rgba(0,0,0,.04);
}
.ctoolbar-inner {
    max-width: 1200px; margin: 0 auto;
    display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
}
.ctoolbar .btn-back {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 8px 14px; background: #f1f5f9; color: #0f172a;
    border: 1px solid #e2e8f0; border-radius: 8px;
    font-size: 13px; font-weight: 600; cursor: pointer;
    transition: all .15s;
    font-family: inherit;
}
.ctoolbar .btn-back:hover { background: #e2e8f0; border-color: #cbd5e1; }
.ctoolbar .sep {
    width: 1px; height: 20px; background: #e2e8f0;
}
.ctoolbar .nav-jump {
    display: flex; gap: 4px; flex-wrap: wrap; flex: 1;
}
.ctoolbar .nav-jump a {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 8px 12px; border-radius: 8px; text-decoration: none;
    color: #475569; font-size: 13px; font-weight: 500;
    transition: all .15s;
}
.ctoolbar .nav-jump a:hover { background: #f1f5f9; color: #2563EB; text-decoration: none; }
.ctoolbar .nav-jump a.active {
    background: #dbeafe; color: #1e40af; font-weight: 700;
}
.ctoolbar .hint {
    font-size: 11px; color: #94a3b8;
    margin-left: auto;
}
@media(max-width:640px){
    .ctoolbar .hint { display:none; }
    .ctoolbar .nav-jump a { padding: 6px 10px; font-size: 12px; }
}
</style>
<div class="ctoolbar">
  <div class="ctoolbar-inner">
    <button type="button" class="btn-back"
            onclick="if (history.length > 1) history.back(); else location.href='/';"
            title="前のページに戻る">
      ← 戻る
    </button>
    <span class="sep"></span>
    <nav class="nav-jump" aria-label="クイックナビ">
      <a href="/"              class="<?= trim(_customer_toolbar_active($currentPath, '/')) ?>">🏠 ホーム</a>
      <a href="/inventory"     class="<?= trim(_customer_toolbar_active($currentPath, '/inventory')) ?>">📦 在庫確認</a>
      <a href="/quotes/create" class="<?= trim(_customer_toolbar_active($currentPath, '/quotes')) ?>">📝 見積作成</a>
      <a href="/reservations"  class="<?= trim(_customer_toolbar_active($currentPath, '/reservations')) ?>">📋 予約一覧</a>
    </nav>
    <span class="hint">※ 「戻る」は前のページへ、メニューは別ページへ移動</span>
  </div>
</div>
