<?php
/**
 * Customer 共通レイアウト
 *
 * 使い方: Controller から view(path, data, 'customer') で第3引数に 'customer' を指定すると
 * このレイアウトに $content が埋め込まれる。
 *
 * 子ビュー側で:
 *   - $pageTitle(省略可): <title> と h1
 *   - $activeNav(省略可): 'home' | 'inventory' | 'quotes' | 'reservations' などでナビ強調
 */
declare(strict_types=1);

/** @var string $content    子 View から出力された HTML */
/** @var string $pageTitle  省略可 */
/** @var string $activeNav  省略可 */

use App\Core\Auth;
$user   = Auth::isLoggedIn() ? Auth::getUser() : null;
$title  = $pageTitle ?? '足場レンタル管理システム';
$active = $activeNav ?? '';
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | 足場レンタル</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{
  margin:0;font-family:"Noto Sans JP","Hiragino Sans","Yu Gothic UI",sans-serif;
  background:#f1f5f9;color:#0f172a;min-height:100vh;display:flex;flex-direction:column;
}
a{color:#2563EB;text-decoration:none}
a:hover{text-decoration:underline}
button{font-family:inherit}

/* ─── ヘッダー ─── */
.site-header{
  background:linear-gradient(135deg,#2563EB 0%,#1e40af 100%);
  color:#fff;box-shadow:0 2px 8px rgba(30,64,175,.15);
}
.site-header-inner{
  max-width:1200px;margin:0 auto;padding:14px 20px;
  display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;
}
.brand{display:flex;align-items:center;gap:10px;font-weight:700;font-size:18px;color:#fff;text-decoration:none}
.brand .icon{font-size:24px}
.nav{display:flex;gap:4px;align-items:center}
.nav a{
  color:rgba(255,255,255,.85);padding:8px 14px;border-radius:8px;font-size:14px;
  display:inline-flex;align-items:center;gap:6px;text-decoration:none;transition:background .15s;
}
.nav a:hover{background:rgba(255,255,255,.15);color:#fff;text-decoration:none}
.nav a.active{background:rgba(255,255,255,.2);color:#fff;font-weight:600}
.user-menu{display:flex;align-items:center;gap:10px;font-size:13px}
.user-menu .name{font-weight:600}
.user-menu .email{color:rgba(255,255,255,.75);font-size:12px}
.user-menu button{
  background:rgba(255,255,255,.1);color:#fff;border:1px solid rgba(255,255,255,.25);
  padding:6px 12px;border-radius:6px;font-size:12px;cursor:pointer;transition:background .15s;
}
.user-menu button:hover{background:rgba(255,255,255,.2)}
.user-menu form{margin:0}

/* ─── メイン ─── */
.page{flex:1;max-width:1200px;margin:0 auto;padding:24px 20px;width:100%}

/* ─── フッター ─── */
.site-footer{
  background:#fff;border-top:1px solid #e2e8f0;
  padding:16px 20px;text-align:center;font-size:12px;color:#64748b;
}

@media(max-width:720px){
  .site-header-inner{padding:10px 16px}
  .nav{flex-wrap:wrap}
  .nav a{padding:6px 10px;font-size:13px}
  .user-menu .email{display:none}
}
</style>
</head>
<body>

<header class="site-header">
  <div class="site-header-inner">
    <a href="/" class="brand"><span class="icon">🏗</span>足場レンタル</a>

    <?php if ($user !== null && ($user['role'] ?? '') === 'customer'): ?>
      <nav class="nav">
        <a href="/"              class="<?= $active === 'home'         ? 'active' : '' ?>">🏠 ホーム</a>
        <a href="/inventory"     class="<?= $active === 'inventory'    ? 'active' : '' ?>">📦 在庫確認</a>
        <a href="/quotes/create" class="<?= $active === 'quotes'       ? 'active' : '' ?>">📝 見積作成</a>
        <a href="/reservations"  class="<?= $active === 'reservations' ? 'active' : '' ?>">📋 予約一覧</a>
      </nav>
      <div class="user-menu">
        <div>
          <div class="name"><?= e($user['name']) ?></div>
          <div class="email"><?= e($user['email']) ?></div>
        </div>
        <form method="POST" action="/logout"><?= csrf_field() ?><button type="submit">ログアウト</button></form>
      </div>
    <?php else: ?>
      <div class="user-menu">
        <a href="/login" style="color:#fff;font-weight:600;">🔐 ログイン</a>
      </div>
    <?php endif; ?>
  </div>
</header>

<main class="page">
<?= $content ?>
</main>

<footer class="site-footer">
  &copy; <?= date('Y') ?> 足場レンタル管理システム
</footer>

</body>
</html>
