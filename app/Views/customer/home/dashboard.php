<?php
/** Customer ホームダッシュボード(C-03) */
declare(strict_types=1);
/** @var array $user */
/** @var array $stats  pending/approved/lending/all 件数 */
/** @var array $recent 最近の予約 最大5件 */

$statusLabel = [
    'pending' => ['申請中', '#fef3c7', '#92400e'],
    'approved' => ['承認済', '#dcfce7', '#166534'],
    'rejected' => ['却下',   '#fee2e2', '#991b1b'],
    'lending'  => ['貸出中', '#dbeafe', '#1e40af'],
    'returned' => ['返却済', '#e5e7eb', '#374151'],
    'cancelled'=> ['取消',   '#f3f4f6', '#6b7280'],
];
$hour = (int) date('H');
$greeting = $hour < 5 ? 'こんばんは' : ($hour < 11 ? 'おはようございます' : ($hour < 18 ? 'こんにちは' : 'こんばんは'));
?>
<style>
.hero{background:linear-gradient(135deg,#dbeafe 0%,#eff6ff 100%);border-radius:16px;padding:32px;margin-bottom:24px;box-shadow:0 1px 3px rgba(0,0,0,.04)}
.hero h1{margin:0 0 8px;font-size:28px;font-weight:700;color:#1e3a8a}
.hero p{margin:0;color:#475569;font-size:15px}
.hero .big-cta{margin-top:20px}
.hero .big-cta a{display:inline-block;padding:14px 28px;background:#2563EB;color:#fff;border-radius:10px;font-weight:700;font-size:15px;box-shadow:0 4px 12px rgba(37,99,235,.3);transition:transform .15s}
.hero .big-cta a:hover{transform:translateY(-2px);text-decoration:none}
.hero .big-cta a:not(:first-child){background:#fff;color:#2563EB;margin-left:8px;border:2px solid #2563EB;box-shadow:none}

.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:24px}
@media(max-width:720px){.stats{grid-template-columns:repeat(2,1fr)}}
.stat{
  background:#fff;padding:20px;border-radius:12px;box-shadow:0 1px 3px rgba(0,0,0,.05);
  position:relative;overflow:hidden;
  text-decoration:none;color:inherit;display:block;cursor:pointer;
  transition:transform .15s,box-shadow .15s;
}
.stat:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(0,0,0,.08);text-decoration:none}
.stat:hover .value{color:#1d4ed8}
.stat .icon{position:absolute;top:12px;right:12px;font-size:32px;opacity:.15}
.stat .label{font-size:13px;color:#64748b;font-weight:600;margin-bottom:6px}
.stat .value{font-size:30px;font-weight:800;color:#0f172a;transition:color .15s}
.stat .unit{font-size:14px;color:#94a3b8;margin-left:4px}
.stat-pending  { border-left:4px solid #f59e0b }
.stat-approved { border-left:4px solid #10b981 }
.stat-lending  { border-left:4px solid #3b82f6 }
.stat-all      { border-left:4px solid #6366f1 }

.menu-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px}
@media(max-width:720px){.menu-grid{grid-template-columns:1fr}}
.menu-card{
  display:block;background:#fff;padding:24px;border-radius:12px;
  box-shadow:0 1px 3px rgba(0,0,0,.05);text-decoration:none;color:inherit;
  transition:all .2s;border:1px solid transparent;
}
.menu-card:hover{transform:translateY(-3px);box-shadow:0 10px 20px rgba(0,0,0,.08);border-color:#2563EB;text-decoration:none}
.menu-card .icon-lg{font-size:40px;margin-bottom:12px}
.menu-card h3{margin:0 0 6px;font-size:16px;color:#0f172a}
.menu-card p{margin:0;font-size:13px;color:#64748b;line-height:1.5}

.section-title{font-size:16px;font-weight:700;color:#0f172a;margin:0 0 12px;display:flex;align-items:center;gap:8px}
.card{background:#fff;border-radius:12px;box-shadow:0 1px 3px rgba(0,0,0,.05);overflow:hidden;margin-bottom:24px}
.card .empty{text-align:center;color:#94a3b8;padding:40px 20px;font-size:14px}
.recent-list{padding:4px 0}
.recent-item{display:flex;align-items:center;padding:14px 20px;border-bottom:1px solid #f1f5f9;text-decoration:none;color:inherit;transition:background .15s}
.recent-item:last-child{border-bottom:0}
.recent-item:hover{background:#f8fafc;text-decoration:none}
.recent-item .no{font-family:monospace;font-size:13px;color:#475569;width:120px}
.recent-item .dates{flex:1;font-size:13px;color:#64748b}
.recent-item .site{font-size:13px;color:#0f172a;font-weight:600;margin:0 16px}
.badge{display:inline-block;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700}
.recent-item .arrow{color:#cbd5e1;margin-left:8px}
.view-all{padding:12px 20px;text-align:center;border-top:1px solid #f1f5f9}
.view-all a{font-size:13px;color:#2563EB;font-weight:600}
</style>

<!-- Hero -->
<section class="hero">
  <h1><?= e($greeting) ?>、<?= e($user['name']) ?> さん 👋</h1>
  <p>足場レンタル管理ポータルへようこそ。見積作成や予約の確認はメニューからどうぞ。</p>
  <div class="big-cta">
    <a href="/quotes/create">📝 見積を作成する</a>
    <a href="/reservations">📋 予約状況を見る</a>
  </div>
</section>

<!-- Stats — クリックで該当ステータスの予約一覧へ -->
<section class="stats">
  <a class="stat stat-pending" href="/reservations?status=pending" title="申請中の予約一覧へ">
    <span class="icon">⏳</span>
    <div class="label">承認待ち</div>
    <div class="value"><?= (int) $stats['pending'] ?><span class="unit">件</span></div>
  </a>
  <a class="stat stat-approved" href="/reservations?status=approved" title="承認済の予約一覧へ">
    <span class="icon">✅</span>
    <div class="label">承認済</div>
    <div class="value"><?= (int) $stats['approved'] ?><span class="unit">件</span></div>
  </a>
  <a class="stat stat-lending" href="/reservations?status=lending" title="貸出中の予約一覧へ">
    <span class="icon">🚚</span>
    <div class="label">貸出中</div>
    <div class="value"><?= (int) $stats['lending'] ?><span class="unit">件</span></div>
  </a>
  <a class="stat stat-all" href="/reservations" title="全予約一覧へ">
    <span class="icon">📊</span>
    <div class="label">累計予約</div>
    <div class="value"><?= (int) $stats['all'] ?><span class="unit">件</span></div>
  </a>
</section>

<!-- Menu grid -->
<h2 class="section-title">🧭 メニュー</h2>
<section class="menu-grid">
  <a href="/quotes/create" class="menu-card">
    <div class="icon-lg">📝</div>
    <h3>見積作成</h3>
    <p>期間 → 部材 → 料金確認の3ステップで見積書を作成。そのまま予約申請もできます。</p>
  </a>
  <a href="/inventory" class="menu-card">
    <div class="icon-lg">📦</div>
    <h3>在庫確認</h3>
    <p>指定期間の利用可能在庫を一覧で確認できます(閲覧のみ)。</p>
  </a>
  <a href="/reservations" class="menu-card">
    <div class="icon-lg">📋</div>
    <h3>予約一覧</h3>
    <p>過去の予約とステータス・カレンダーを確認できます。</p>
  </a>
</section>

<!-- Recent -->
<h2 class="section-title">🕐 最近の予約</h2>
<div class="card">
  <?php if (empty($recent)): ?>
    <div class="empty">
      予約はまだありません。<br>
      <a href="/inventory" style="font-weight:600;">在庫確認</a> から見積を作成してみましょう。
    </div>
  <?php else: ?>
    <div class="recent-list">
      <?php foreach ($recent as $r):
        $s = $statusLabel[$r['status']] ?? ['?', '#e5e7eb', '#374151']; ?>
        <a class="recent-item" href="/reservations/<?= (int) $r['id'] ?>">
          <span class="no"><?= e($r['reservation_no']) ?></span>
          <span class="badge" style="background:<?= e($s[1]) ?>;color:<?= e($s[2]) ?>;"><?= e($s[0]) ?></span>
          <span class="site"><?= e($r['site_name'] ?? '—') ?></span>
          <span class="dates"><?= e($r['start_date']) ?> 〜 <?= e($r['end_date']) ?></span>
          <span class="arrow">→</span>
        </a>
      <?php endforeach; ?>
    </div>
    <div class="view-all"><a href="/reservations">すべての予約を見る →</a></div>
  <?php endif; ?>
</div>
