<?php
/** Admin ダッシュボード (A-02) — リニューアル版 */
declare(strict_types=1);
/** @var array $user */
/** @var array $stats */
/** @var array $pending */
/** @var array $lending */

$hour = (int) date('H');
$greeting = $hour < 5 ? 'お疲れさまです' : ($hour < 11 ? 'おはようございます' : ($hour < 18 ? 'こんにちは' : 'お疲れさまです'));

$statusColors = [
    'pending'  => ['#fef3c7', '#92400e'],
    'approved' => ['#dcfce7', '#166534'],
    'lending'  => ['#dbeafe', '#1e40af'],
    'returned' => ['#e5e7eb', '#374151'],
    'rejected' => ['#fee2e2', '#991b1b'],
    'cancelled'=> ['#f3f4f6', '#6b7280'],
];
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>管理ダッシュボード | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{
  font-family:"Noto Sans JP","Hiragino Sans","Yu Gothic UI",sans-serif;
  background:#f8fafc;margin:0;color:#1e293b;min-height:100vh;
}

/* ─── Hero ヘッダー(明るいトーン) ─── */
.hero{
  background:
    radial-gradient(circle at 20% 20%, rgba(59,130,246,.12) 0%, transparent 40%),
    radial-gradient(circle at 80% 80%, rgba(147,51,234,.08) 0%, transparent 40%),
    linear-gradient(135deg,#eff6ff 0%,#f8fafc 100%);
  color:#1e293b;padding:28px 24px 40px;position:relative;overflow:hidden;
  border-bottom:1px solid #e2e8f0;
}
.hero-inner{max-width:1200px;margin:0 auto;display:flex;justify-content:space-between;align-items:flex-start;gap:24px;flex-wrap:wrap}
.hero h1{margin:0 0 6px;font-size:26px;font-weight:700;letter-spacing:-.02em;color:#0f172a}
.hero .sub{margin:0;font-size:13px;color:#64748b}
.hero .sub strong{color:#ea580c}
.hero .role-badge{display:inline-block;background:#dbeafe;color:#1e40af;font-size:11px;font-weight:700;padding:3px 10px;border-radius:999px;margin-left:8px;letter-spacing:.05em;text-transform:uppercase}
.user-chip{
  background:#fff;border:1px solid #e2e8f0;
  border-radius:12px;padding:10px 14px;display:flex;align-items:center;gap:12px;
  font-size:13px;
}
.user-chip .avatar{
  width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#93c5fd,#c4b5fd);
  display:flex;align-items:center;justify-content:center;font-weight:700;font-size:16px;color:#fff;
}
.user-chip .meta .name{font-weight:600;color:#0f172a}
.user-chip .meta .email{color:#94a3b8;font-size:11px}
.user-chip button{
  background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;
  padding:6px 12px;border-radius:6px;cursor:pointer;font-size:12px;font-family:inherit;
  transition:all .15s;
}
.user-chip button:hover{background:#fee2e2;border-color:#fecaca;color:#b91c1c}
.user-chip form{margin:0}

/* ─── メイン ─── */
main{max-width:1200px;margin:0 auto 48px;padding:24px;position:relative;z-index:1}
.section-title{
  font-size:13px;font-weight:700;color:#475569;margin:24px 0 12px;
  display:flex;align-items:center;gap:8px;letter-spacing:.08em;text-transform:uppercase;
}
.section-title .dot{width:6px;height:6px;border-radius:50%;background:#3b82f6}
.section-title:first-of-type{margin-top:0}

/* ─── KPI カード(白ベース) ─── */
.kpi-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:8px}
@media(max-width:900px){.kpi-grid{grid-template-columns:repeat(2,1fr)}}
.kpi{
  background:#fff;border-radius:12px;padding:18px;position:relative;overflow:hidden;
  box-shadow:0 1px 3px rgba(0,0,0,.04);
  border:1px solid #e2e8f0;
  transition:transform .15s,box-shadow .15s,border-color .15s;
  text-decoration:none;color:inherit;display:block;cursor:pointer;
}
.kpi:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(0,0,0,.08);border-color:#93c5fd;text-decoration:none}
.kpi:hover .value{color:#1d4ed8}
.kpi.disabled{cursor:default;opacity:.85}
.kpi.disabled:hover{transform:none;box-shadow:0 1px 3px rgba(0,0,0,.04);border-color:#e2e8f0}
.kpi.disabled:hover .value{color:#0f172a}
.kpi .emoji{position:absolute;top:14px;right:14px;font-size:26px;opacity:.4}
.kpi .label{font-size:11px;color:#64748b;font-weight:600;margin-bottom:4px;letter-spacing:.05em}
.kpi .value{font-size:28px;font-weight:800;color:#0f172a;line-height:1}
.kpi .unit{font-size:12px;color:#94a3b8;margin-left:4px;font-weight:500}
.kpi .bar{position:absolute;bottom:0;left:0;right:0;height:3px;opacity:.8}
.kpi-pending  .bar{background:#fbbf24}
.kpi-approved .bar{background:#34d399}
.kpi-lending  .bar{background:#60a5fa}
.kpi-returned .bar{background:#cbd5e1}
.kpi.urgent{border-color:#fbbf24;animation:urgent-pulse 2.8s ease-in-out infinite}
@keyframes urgent-pulse{0%,100%{box-shadow:0 1px 3px rgba(0,0,0,.04)}50%{box-shadow:0 4px 16px rgba(251,191,36,.25)}}

/* ─── タイルメニュー(明るめパステル) ─── */
.tiles{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:4px}
@media(max-width:900px){.tiles{grid-template-columns:repeat(2,1fr)}}
@media(max-width:480px){.tiles{grid-template-columns:1fr}}
.tile{
  position:relative;padding:20px 18px;border-radius:12px;text-decoration:none;
  display:flex;flex-direction:column;gap:6px;min-height:120px;overflow:hidden;
  transition:transform .15s,box-shadow .15s;cursor:pointer;
  border:1px solid transparent;
}
.tile:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(0,0,0,.08);text-decoration:none}
.tile .tile-icon{font-size:32px;line-height:1}
.tile .tile-title{font-size:14px;font-weight:700;margin:0}
.tile .tile-desc{font-size:11px;opacity:.75;line-height:1.4;margin:0}
.tile .tile-badge{
  position:absolute;top:10px;right:10px;background:rgba(255,255,255,.7);
  padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;
}
/* 明るいパステル背景 + 濃いテキストで可読性を確保 */
.tile.pink    {background:#fce7f3;color:#9d174d;border-color:#f9a8d4}
.tile.blue    {background:#dbeafe;color:#1e40af;border-color:#93c5fd}
.tile.orange  {background:#ffedd5;color:#9a3412;border-color:#fdba74}
.tile.green   {background:#d1fae5;color:#065f46;border-color:#6ee7b7}
.tile.purple  {background:#ede9fe;color:#5b21b6;border-color:#c4b5fd}
.tile.teal    {background:#ccfbf1;color:#115e59;border-color:#5eead4}
.tile.red     {background:#fee2e2;color:#991b1b;border-color:#fca5a5}
.tile.gray    {background:#f1f5f9;color:#334155;border-color:#cbd5e1}

/* ─── アクティビティ 2 カラム ─── */
.activity{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:16px}
@media(max-width:900px){.activity{grid-template-columns:1fr}}
.panel{
  background:#fff;border-radius:14px;overflow:hidden;
  box-shadow:0 10px 30px rgba(0,0,0,.08);
}
.panel-header{
  padding:16px 20px;border-bottom:1px solid #f1f5f9;
  display:flex;justify-content:space-between;align-items:center;
}
.panel-header h3{margin:0;font-size:14px;font-weight:700;color:#0f172a;display:flex;align-items:center;gap:6px}
.panel-header .count{font-size:12px;color:#64748b;font-weight:600}
.item{
  display:flex;align-items:center;padding:14px 20px;border-bottom:1px solid #f8fafc;
  text-decoration:none;color:inherit;transition:background .12s;gap:10px;
}
.item:last-child{border-bottom:0}
.item:hover{background:#f8fafc;text-decoration:none}
.item .no{font-family:"SF Mono",Consolas,monospace;font-size:12px;color:#475569;min-width:110px}
.item .customer{font-weight:600;font-size:13px;color:#0f172a;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.item .dates{font-size:11px;color:#94a3b8;white-space:nowrap}
.item .arrow{color:#cbd5e1;font-size:14px;margin-left:4px}
.badge{display:inline-block;padding:2px 8px;border-radius:999px;font-size:10px;font-weight:700}
.empty{padding:40px 20px;text-align:center;color:#94a3b8;font-size:13px}
.panel-footer{padding:10px 20px;text-align:center;border-top:1px solid #f1f5f9}
.panel-footer a{font-size:12px;color:#2563EB;font-weight:600;text-decoration:none}
.panel-footer a:hover{text-decoration:underline}
</style></head><body>

<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>

<!-- Hero -->
<div class="hero">
  <div class="hero-inner">
    <div>
      <h1><?= e($greeting) ?>、<?= e($user['name']) ?> さん<span class="role-badge"><?= e($user['role']) ?></span></h1>
      <p class="sub">本日 <?= e(date('Y年n月j日 (D)')) ?> / 承認待ち <strong><?= (int)$stats['pending'] ?> 件</strong> をご確認ください</p>
    </div>
    <div class="user-chip">
      <div class="avatar"><?= e(mb_substr($user['name'], 0, 1)) ?></div>
      <div class="meta">
        <div class="name"><?= e($user['name']) ?></div>
        <div class="email"><?= e($user['email']) ?></div>
      </div>
      <form method="POST" action="/admin/logout"><?= csrf_field() ?><button type="submit">ログアウト</button></form>
    </div>
  </div>
</div>

<main>

  <!-- KPI(予約ステータス統計)クリックで該当一覧へ -->
  <h2 class="section-title"><span class="dot"></span>予約ステータス</h2>
  <div class="kpi-grid">
    <a class="kpi kpi-pending <?= $stats['pending'] > 0 ? 'urgent' : '' ?>" href="/admin/reservations?status=pending" title="承認待ちの予約一覧へ">
      <span class="emoji">⏳</span>
      <div class="label">承認待ち</div>
      <div class="value"><?= (int)$stats['pending'] ?><span class="unit">件</span></div>
      <div class="bar"></div>
    </a>
    <a class="kpi kpi-approved" href="/admin/reservations?status=approved" title="承認済の予約一覧へ">
      <span class="emoji">✅</span>
      <div class="label">承認済</div>
      <div class="value"><?= (int)$stats['approved'] ?><span class="unit">件</span></div>
      <div class="bar"></div>
    </a>
    <a class="kpi kpi-lending" href="/admin/reservations?status=lending" title="貸出中の予約一覧へ">
      <span class="emoji">🚚</span>
      <div class="label">貸出中</div>
      <div class="value"><?= (int)$stats['lending'] ?><span class="unit">件</span></div>
      <div class="bar"></div>
    </a>
    <a class="kpi kpi-returned" href="/admin/reservations?status=returned" title="返却済の予約一覧へ">
      <span class="emoji">📥</span>
      <div class="label">返却済</div>
      <div class="value"><?= (int)$stats['returned'] ?><span class="unit">件</span></div>
      <div class="bar"></div>
    </a>
  </div>

  <!-- KPI(業務・マスタ統計)クリックで該当一覧へ -->
  <h2 class="section-title"><span class="dot"></span>本日の業務 / マスタ</h2>
  <div class="kpi-grid">
    <a class="kpi kpi-lending" href="/admin/reservations?status=approved" title="本日搬出予定の予約(承認済一覧)へ">
      <span class="emoji">📤</span>
      <div class="label">本日の搬出予定</div>
      <div class="value"><?= (int)$stats['today_lending'] ?><span class="unit">件</span></div>
      <div class="bar"></div>
    </a>
    <a class="kpi kpi-approved" href="/admin/reservations?status=lending" title="本日返却予定の予約(貸出中一覧)へ">
      <span class="emoji">📦</span>
      <div class="label">本日の返却予定</div>
      <div class="value"><?= (int)$stats['today_return'] ?><span class="unit">件</span></div>
      <div class="bar"></div>
    </a>
    <a class="kpi kpi-returned" href="/admin/materials" title="部材マスタへ">
      <span class="emoji">🧱</span>
      <div class="label">登録部材</div>
      <div class="value"><?= (int)$stats['materials'] ?><span class="unit">種</span></div>
      <div class="bar"></div>
    </a>
    <div class="kpi kpi-returned disabled" title="顧客管理は Phase 2 で実装予定">
      <span class="emoji">🏢</span>
      <div class="label">登録顧客</div>
      <div class="value"><?= (int)$stats['customers'] ?><span class="unit">社</span></div>
      <div class="bar"></div>
    </div>
  </div>

  <!-- タイルメニュー -->
  <h2 class="section-title"><span class="dot"></span>クイックアクション</h2>
  <div class="tiles">
    <a href="/admin/reservations?status=pending" class="tile pink">
      <?php if ($stats['pending'] > 0): ?><span class="tile-badge"><?= (int)$stats['pending'] ?></span><?php endif; ?>
      <span class="tile-icon">⏳</span>
      <h3 class="tile-title">承認待ち</h3>
      <p class="tile-desc">予約申請を確認して承認/却下</p>
    </a>
    <a href="/admin/reservations" class="tile blue">
      <span class="tile-icon">📋</span>
      <h3 class="tile-title">予約一覧</h3>
      <p class="tile-desc">全予約の検索・管理</p>
    </a>
    <a href="/admin/picking" class="tile orange">
      <span class="tile-icon">🚚</span>
      <h3 class="tile-title">倉庫ピッキング</h3>
      <p class="tile-desc">本日の集荷予定・現場別出荷リスト</p>
    </a>
    <a href="/admin/reservations?status=lending" class="tile green">
      <span class="tile-icon">📥</span>
      <h3 class="tile-title">返却登録</h3>
      <p class="tile-desc">貸出中の予約から返却処理</p>
    </a>
    <a href="/admin/reservations?status=returned" class="tile purple">
      <span class="tile-icon">💰</span>
      <h3 class="tile-title">請求書発行</h3>
      <p class="tile-desc">返却済み予約から請求書を作成</p>
    </a>
    <a href="/admin/materials" class="tile teal">
      <span class="tile-icon">📦</span>
      <h3 class="tile-title">部材マスタ</h3>
      <p class="tile-desc">部材の登録・在庫調整</p>
    </a>
    <a href="/admin/inbound" class="tile gray">
      <span class="tile-icon">📥</span>
      <h3 class="tile-title">入荷管理</h3>
      <p class="tile-desc">仕入入荷の登録と履歴</p>
    </a>
    <a href="/admin/suppliers" class="tile blue">
      <span class="tile-icon">🏢</span>
      <h3 class="tile-title">仕入先マスタ</h3>
      <p class="tile-desc">仕入先の登録・管理</p>
    </a>
  </div>

  <!-- 直近アクティビティ -->
  <div class="activity">
    <!-- 承認待ち -->
    <div class="panel">
      <div class="panel-header">
        <h3>⏳ 承認待ち(直近 5 件)</h3>
        <span class="count"><?= (int)$stats['pending'] ?> 件</span>
      </div>
      <?php if (empty($pending)): ?>
        <div class="empty">承認待ちの予約はありません ✓</div>
      <?php else: ?>
        <?php foreach ($pending as $r):
          [$bg,$fg] = $statusColors['pending']; ?>
          <a class="item" href="/admin/reservations/<?= (int)$r['id'] ?>">
            <span class="badge" style="background:<?= e($bg) ?>;color:<?= e($fg) ?>;">申請中</span>
            <span class="no"><?= e($r['reservation_no']) ?></span>
            <span class="customer"><?= e($r['company_name']) ?></span>
            <span class="dates"><?= e(substr($r['start_date'],5)) ?>〜<?= e(substr($r['end_date'],5)) ?></span>
            <span class="arrow">→</span>
          </a>
        <?php endforeach; ?>
        <div class="panel-footer">
          <a href="/admin/reservations?status=pending">承認待ち一覧を見る →</a>
        </div>
      <?php endif; ?>
    </div>

    <!-- 貸出中 -->
    <div class="panel">
      <div class="panel-header">
        <h3>🚚 貸出中(直近 5 件)</h3>
        <span class="count"><?= (int)$stats['lending'] ?> 件</span>
      </div>
      <?php if (empty($lending)): ?>
        <div class="empty">貸出中の予約はありません</div>
      <?php else: ?>
        <?php foreach ($lending as $r):
          [$bg,$fg] = $statusColors['lending']; ?>
          <a class="item" href="/admin/reservations/<?= (int)$r['id'] ?>">
            <span class="badge" style="background:<?= e($bg) ?>;color:<?= e($fg) ?>;">貸出中</span>
            <span class="no"><?= e($r['reservation_no']) ?></span>
            <span class="customer"><?= e($r['company_name']) ?></span>
            <span class="dates">返却予定 <?= e(substr($r['end_date'],5)) ?></span>
            <span class="arrow">→</span>
          </a>
        <?php endforeach; ?>
        <div class="panel-footer">
          <a href="/admin/reservations?status=lending">貸出中一覧を見る →</a>
        </div>
      <?php endif; ?>
    </div>
  </div>

</main>
<?php require APP_PATH . '/Views/partials/dashboard_layout_switcher.php'; ?>
</body></html>
