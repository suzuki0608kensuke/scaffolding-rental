<?php
/** Customer ゲスト(未ログイン)向けランディング */
declare(strict_types=1);
/** @var array $dbStatus */
/** @var bool  $isDev */
?>
<style>
.hero-guest{
  background:linear-gradient(135deg,#2563EB 0%,#1e40af 50%,#1e3a8a 100%);
  color:#fff;border-radius:16px;padding:48px 32px;margin-bottom:24px;text-align:center;
  box-shadow:0 10px 30px rgba(30,64,175,.2);
}
.hero-guest h1{margin:0 0 12px;font-size:32px;font-weight:800}
.hero-guest p{margin:0 0 24px;font-size:16px;opacity:.95}
.hero-guest .buttons a{
  display:inline-block;padding:14px 28px;background:#fff;color:#2563EB;
  border-radius:10px;font-weight:700;font-size:15px;margin:4px;
  box-shadow:0 4px 12px rgba(0,0,0,.15);transition:transform .15s;text-decoration:none;
}
.hero-guest .buttons a:hover{transform:translateY(-2px);text-decoration:none}
.hero-guest .buttons a.secondary{background:rgba(255,255,255,.1);color:#fff;border:2px solid rgba(255,255,255,.4)}

.features{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px}
@media(max-width:720px){.features{grid-template-columns:1fr}}
.feature{background:#fff;padding:24px;border-radius:12px;box-shadow:0 1px 3px rgba(0,0,0,.05);text-align:center}
.feature .icon{font-size:40px;margin-bottom:8px}
.feature h3{margin:0 0 6px;font-size:15px;color:#0f172a}
.feature p{margin:0;font-size:13px;color:#64748b;line-height:1.5}

.status-bar{font-size:12px;color:#64748b;text-align:center;margin-bottom:16px}
.status-ok{color:#16A34A}
.status-ng{color:#DC2626}

.dev-panel{
  background:#fffbeb;border:2px dashed #f59e0b;border-radius:12px;padding:20px;margin-top:24px;
}
.dev-panel h3{margin:0 0 8px;font-size:14px;color:#92400e}
.dev-panel p{margin:0 0 12px;font-size:12px;color:#78350f}
.dev-panel .btns{display:flex;gap:8px;flex-wrap:wrap}
.dev-panel a{
  display:inline-block;padding:10px 18px;border-radius:8px;color:#fff;
  text-decoration:none;font-size:13px;font-weight:600;
}
.dev-panel a:hover{opacity:.9;text-decoration:none}
.dev-panel a.dev-customer{background:#2563EB}
.dev-panel a.dev-staff{background:#6b7280}
.dev-panel a.dev-admin{background:#1f2937}
</style>

<!-- Hero -->
<section class="hero-guest">
  <h1>🏗 足場レンタル管理システム</h1>
  <p>在庫確認から予約、貸出・返却までオンラインで完結</p>
  <div class="buttons">
    <a href="/login">🔐 顧客ログイン</a>
    <a href="/admin/login" class="secondary">🛡 管理画面</a>
  </div>
</section>

<!-- Features -->
<section class="features">
  <div class="feature">
    <div class="icon">📦</div>
    <h3>リアルタイム在庫確認</h3>
    <p>期間を指定すると、その期間に利用可能な部材数が瞬時に表示されます。</p>
  </div>
  <div class="feature">
    <div class="icon">📝</div>
    <h3>見積・予約申請</h3>
    <p>必要な部材を選ぶだけで料金を自動計算。そのまま予約申請もできます。</p>
  </div>
  <div class="feature">
    <div class="icon">📋</div>
    <h3>履歴管理</h3>
    <p>過去の予約・見積・請求書を一覧で確認。PDF で再ダウンロード可能。</p>
  </div>
</section>

<!-- Status -->
<p class="status-bar">
  <?php if ($dbStatus['ok']): ?>
    <span class="status-ok">● システム稼働中 (MySQL <?= e($dbStatus['version']) ?>)</span>
  <?php else: ?>
    <span class="status-ng">● DB接続エラー: <?= e($dbStatus['error']) ?></span>
  <?php endif; ?>
</p>

<!-- Dev login -->
<?php if ($isDev): ?>
<section class="dev-panel">
  <h3>🛠 開発用クイックログイン(本番では非表示)</h3>
  <p>テスト用のワンクリックログイン。パスワード入力不要で入れます。</p>
  <div class="btns">
    <a href="/dev/as-customer" class="dev-customer">👤 顧客で入る</a>
    <a href="/dev/as-staff"    class="dev-staff">🧑‍💼 担当者で入る</a>
    <a href="/dev/as-admin"    class="dev-admin">🛡 管理者で入る</a>
  </div>
</section>
<?php endif; ?>
