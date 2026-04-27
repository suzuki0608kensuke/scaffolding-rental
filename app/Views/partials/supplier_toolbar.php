<?php
/**
 * 仕入先ポータル共通ツールバー
 *   各画面の <body> 直下で require する。
 *   require APP_PATH . '/Views/partials/supplier_toolbar.php';
 */
declare(strict_types=1);

use App\Core\Auth;

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$me = Auth::getUser() ?? [];

if (!function_exists('_supplier_toolbar_active')) {
    function _supplier_toolbar_active(string $current, string $target): string {
        if ($target === '/supplier') {
            return $current === '/supplier' ? ' active' : '';
        }
        return str_starts_with($current, $target) ? ' active' : '';
    }
}
?>
<style>
.stoolbar{background:#0f766e;border-bottom:1px solid #115e59;padding:10px 20px;
  position:sticky;top:0;z-index:90;box-shadow:0 2px 8px rgba(0,0,0,.25)}
.stoolbar-inner{max-width:1200px;margin:0 auto;display:flex;align-items:center;
  gap:12px;flex-wrap:wrap}
.stoolbar .brand{font-weight:800;color:#fff;font-size:14px;letter-spacing:.05em}
.stoolbar .brand small{font-weight:500;color:#a7f3d0;margin-left:6px;font-size:11px}
.stoolbar .sep{width:1px;height:20px;background:rgba(255,255,255,.2)}
.stoolbar .nav-jump{display:flex;gap:4px;flex-wrap:wrap;flex:1}
.stoolbar .nav-jump a{display:inline-flex;align-items:center;gap:4px;padding:8px 12px;
  border-radius:8px;text-decoration:none;color:#d1fae5;font-size:13px;font-weight:500;
  transition:all .15s}
.stoolbar .nav-jump a:hover{background:rgba(255,255,255,.15);color:#fff;text-decoration:none}
.stoolbar .nav-jump a.active{background:#fff;color:#0f766e;font-weight:700;
  box-shadow:0 2px 8px rgba(0,0,0,.2)}
.stoolbar .me{font-size:12px;color:#d1fae5;display:flex;align-items:center;gap:8px}
.stoolbar .me strong{color:#fff}
.stoolbar form{margin:0}
.stoolbar .btn-logout{background:rgba(255,255,255,.1);color:#fff;border:1px solid rgba(255,255,255,.25);
  padding:6px 12px;border-radius:6px;font-size:12px;font-weight:600;cursor:pointer;
  font-family:inherit}
.stoolbar .btn-logout:hover{background:rgba(255,255,255,.2)}
@media(max-width:640px){
  .stoolbar .me{display:none}
  .stoolbar .nav-jump a{padding:6px 10px;font-size:12px}
}
</style>
<div class="stoolbar">
  <div class="stoolbar-inner">
    <span class="brand">🏢 仕入先ポータル<small>SUPPLIER</small></span>
    <span class="sep"></span>
    <nav class="nav-jump" aria-label="仕入先ナビ">
      <a href="/supplier"          class="<?= trim(_supplier_toolbar_active($currentPath, '/supplier')) ?>">🏠 ホーム</a>
      <a href="/supplier/orders"   class="<?= trim(_supplier_toolbar_active($currentPath, '/supplier/orders')) ?>">📥 受注一覧</a>
      <a href="/supplier/invoices" class="<?= trim(_supplier_toolbar_active($currentPath, '/supplier/invoices')) ?>">📃 請求書</a>
    </nav>
    <?php if (!empty($me)): ?>
      <span class="me"><strong><?= e($me['name'] ?? '') ?></strong> 様</span>
      <form method="POST" action="/supplier/logout">
        <?= csrf_field() ?>
        <button type="submit" class="btn-logout">ログアウト</button>
      </form>
    <?php endif; ?>
  </div>
</div>
