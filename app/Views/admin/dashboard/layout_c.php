<?php
/** Admin ダッシュボード レイアウト C(ビジュアル大・グラデーション・大きな数字) */
declare(strict_types=1);
/** @var array $user */
/** @var array $stats */
/** @var array $pending */
/** @var array $lending */
/** @var string $dashLayout */

$hour = (int) date('H');
$greeting = $hour < 5 ? 'お疲れさまです' : ($hour < 11 ? 'おはようございます' : ($hour < 18 ? 'こんにちは' : 'お疲れさまです'));

// 進行率(ダミー: 4ステータスの分布)
$total = max(1, $stats['pending'] + $stats['approved'] + $stats['lending'] + $stats['returned']);
$pct = [
    'pending'  => round($stats['pending']  / $total * 100),
    'approved' => round($stats['approved'] / $total * 100),
    'lending'  => round($stats['lending']  / $total * 100),
    'returned' => round($stats['returned'] / $total * 100),
];
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>ダッシュボード(ビジュアル) | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#fafbfc;margin:0;color:#1f2937;min-height:100vh}

/* Hero: 明るいグラデーション + 装飾円 */
.hero{position:relative;overflow:hidden;
  background:
    radial-gradient(circle at 12% 20%, rgba(251,191,36,.18) 0%, transparent 45%),
    radial-gradient(circle at 88% 90%, rgba(168,85,247,.15) 0%, transparent 45%),
    linear-gradient(135deg,#fef3c7 0%, #ffffff 35%, #fce7f3 100%);
  padding:36px 24px;border-bottom:1px solid #f1f5f9}
.hero-inner{max-width:1300px;margin:0 auto;display:flex;justify-content:space-between;align-items:flex-start;gap:24px;flex-wrap:wrap;position:relative;z-index:1}
.hero h1{margin:0 0 8px;font-size:32px;font-weight:800;letter-spacing:-.02em;color:#0f172a}
.hero .sub{margin:0;font-size:14px;color:#475569}
.hero .sub strong{color:#dc2626;font-weight:800}
.user-pill{background:#fff;border:1px solid #e2e8f0;border-radius:999px;padding:8px 16px;
  display:flex;align-items:center;gap:10px;font-size:13px;color:#0f172a;
  box-shadow:0 4px 12px rgba(0,0,0,.06)}
.user-pill .av{width:36px;height:36px;border-radius:50%;
  background:linear-gradient(135deg,#fbbf24,#ec4899);
  display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:15px}
.user-pill button{background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;
  padding:6px 12px;border-radius:999px;font-size:12px;font-family:inherit;cursor:pointer;margin-left:6px;
  transition:all .12s}
.user-pill button:hover{background:#fee2e2;color:#b91c1c;border-color:#fecaca}
.user-pill form{margin:0}

main{max-width:1300px;margin:0 auto;padding:32px 24px 80px}

/* 大きな KPI(4枚並び・パステルグラデ) */
.big-kpi{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;margin-bottom:28px}
@media(max-width:1100px){.big-kpi{grid-template-columns:repeat(2,1fr)}}
.big{border-radius:18px;padding:24px;position:relative;overflow:hidden;
  text-decoration:none;transition:all .2s;
  border:1px solid transparent;
  box-shadow:0 4px 16px rgba(0,0,0,.04), inset 0 1px 0 rgba(255,255,255,.6)}
.big:hover{transform:translateY(-3px);box-shadow:0 12px 28px rgba(0,0,0,.10);text-decoration:none}
.big.pending {background:linear-gradient(135deg,#fef3c7 0%,#fde68a 100%); color:#78350f}
.big.approved{background:linear-gradient(135deg,#d1fae5 0%,#a7f3d0 100%); color:#065f46}
.big.lending {background:linear-gradient(135deg,#dbeafe 0%,#bfdbfe 100%); color:#1e3a8a}
.big.returned{background:linear-gradient(135deg,#e2e8f0 0%,#cbd5e1 100%); color:#334155}
.big:hover.pending {color:#78350f}
.big:hover.approved{color:#065f46}
.big:hover.lending {color:#1e3a8a}
.big:hover.returned{color:#334155}
.big .ico{font-size:38px;margin-bottom:6px;line-height:1}
.big .lbl{font-size:13px;font-weight:700;letter-spacing:.05em;opacity:.85}
.big .num{font-size:64px;font-weight:900;line-height:1;margin:8px 0;letter-spacing:-.04em;
  font-variant-numeric:tabular-nums}
.big .desc{font-size:12px;opacity:.75}
.big .pct{position:absolute;top:18px;right:18px;font-size:11px;font-weight:800;
  background:rgba(255,255,255,.7);padding:4px 10px;border-radius:999px}

/* ステータス進行率バー */
.flow-bar{background:#fff;border:1px solid #e2e8f0;
  border-radius:14px;padding:20px;margin-bottom:24px;
  box-shadow:0 2px 6px rgba(0,0,0,.03)}
.flow-bar h3{margin:0 0 14px;font-size:13px;color:#475569;font-weight:700;
  letter-spacing:.08em;text-transform:uppercase}
.flow{display:flex;height:42px;border-radius:10px;overflow:hidden;background:#f1f5f9}
.flow .seg{display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:800;color:#fff;
  transition:flex .3s;min-width:60px;text-shadow:0 1px 2px rgba(0,0,0,.2)}
.flow .seg.pending {background:linear-gradient(135deg,#fbbf24,#f59e0b)}
.flow .seg.approved{background:linear-gradient(135deg,#22c55e,#16a34a)}
.flow .seg.lending {background:linear-gradient(135deg,#60a5fa,#2563eb)}
.flow .seg.returned{background:linear-gradient(135deg,#94a3b8,#64748b)}
.flow-leg{display:flex;gap:18px;margin-top:10px;flex-wrap:wrap;font-size:12px;color:#475569;font-weight:600}
.flow-leg .dot{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:5px;vertical-align:middle}

/* セカンダリ KPI(白カード+カラーボーダー) */
.sec-kpi{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:28px}
@media(max-width:900px){.sec-kpi{grid-template-columns:repeat(2,1fr)}}
.sec{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px;
  text-decoration:none;color:#0f172a;transition:all .15s;border-left:5px solid #cbd5e1;
  box-shadow:0 1px 3px rgba(0,0,0,.04)}
.sec:hover{transform:translateY(-2px);box-shadow:0 6px 16px rgba(0,0,0,.08);text-decoration:none;color:#0f172a}
.sec.lent  {border-left-color:#a855f7}
.sec.ret   {border-left-color:#06b6d4}
.sec.mat   {border-left-color:#10b981}
.sec.cust  {border-left-color:#ec4899}
.sec .lbl{font-size:11px;color:#64748b;font-weight:700;letter-spacing:.03em}
.sec .num{font-size:26px;font-weight:800;margin-top:2px;color:#0f172a}
.sec .ico{font-size:22px;float:right;opacity:.7}

/* リスト */
.row2{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:24px}
@media(max-width:900px){.row2{grid-template-columns:1fr}}
.panel{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;
  box-shadow:0 2px 6px rgba(0,0,0,.03)}
.panel-h{padding:14px 18px;display:flex;justify-content:space-between;align-items:center;
  border-bottom:1px solid #f1f5f9;background:#fafbfc}
.panel-h h3{margin:0;font-size:14px;color:#0f172a;font-weight:700}
.panel-h .more{font-size:12px;color:#2563EB;text-decoration:none;font-weight:600}
.panel-h .badge{background:#1f2937;color:#fff;padding:2px 10px;border-radius:999px;font-size:11px;font-weight:800;margin-left:auto;margin-right:10px}
.list a{display:flex;align-items:center;gap:12px;padding:11px 18px;text-decoration:none;color:#0f172a;
  font-size:13px;border-bottom:1px solid #f1f5f9;transition:background .12s}
.list a:hover{background:#f9fafb;color:#0f172a;text-decoration:none}
.list a:last-child{border-bottom:0}
.list .no{font-family:'SF Mono',Consolas,monospace;font-size:11px;color:#64748b;font-weight:700;min-width:100px}
.list .cust{flex:1;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.list .dt{font-size:11px;color:#94a3b8;font-variant-numeric:tabular-nums}
.empty{padding:40px;text-align:center;color:#94a3b8;font-size:13px}

/* CTAアクション */
.ctas{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px}
.cta{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:18px 20px;
  text-decoration:none;color:#0f172a;display:flex;align-items:center;gap:14px;transition:all .18s;
  box-shadow:0 1px 3px rgba(0,0,0,.04)}
.cta:hover{border-color:#3b82f6;background:linear-gradient(135deg,#eff6ff,#fdf4ff);
  text-decoration:none;color:#0f172a;transform:translateX(4px);box-shadow:0 4px 12px rgba(59,130,246,.15)}
.cta .ico{font-size:32px}
.cta .text{font-size:14px;font-weight:700}
.cta .text small{display:block;font-weight:400;color:#64748b;margin-top:2px;font-size:11px}
</style>
</head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<div class="hero">
  <div class="hero-inner">
    <div>
      <h1><?= e($greeting) ?>、<?= e($user['name'] ?? '') ?> さん 👋</h1>
      <p class="sub"><?= date('Y年n月j日 (D)') ?> · 承認待ち <strong><?= (int)$stats['pending'] ?>件</strong> · 本日搬出 <strong><?= (int)$stats['today_lending'] ?>件</strong></p>
    </div>
    <div class="user-pill">
      <div class="av"><?= e(mb_substr((string)($user['name'] ?? '?'), 0, 1)) ?></div>
      <div><strong><?= e($user['name'] ?? '') ?></strong><br><span style="font-size:10px;color:#94a3b8;"><?= e($user['email'] ?? '') ?></span></div>
      <form method="POST" action="/admin/logout">
        <?= csrf_field() ?>
        <button type="submit">⏻ ログアウト</button>
      </form>
    </div>
  </div>
</div>

<main>
  <!-- 大きな KPI -->
  <div class="big-kpi">
    <a class="big pending" href="/admin/reservations?status=pending">
      <div class="ico">⏳</div>
      <div class="lbl">承認待ち</div>
      <div class="num"><?= (int)$stats['pending'] ?></div>
      <div class="desc">早急に確認してください</div>
      <span class="pct"><?= $pct['pending'] ?>%</span>
    </a>
    <a class="big approved" href="/admin/reservations?status=approved">
      <div class="ico">✅</div>
      <div class="lbl">承認済</div>
      <div class="num"><?= (int)$stats['approved'] ?></div>
      <div class="desc">出庫待ちの予約</div>
      <span class="pct"><?= $pct['approved'] ?>%</span>
    </a>
    <a class="big lending" href="/admin/reservations?status=lending">
      <div class="ico">🚚</div>
      <div class="lbl">貸出中</div>
      <div class="num"><?= (int)$stats['lending'] ?></div>
      <div class="desc">現場へ展開済</div>
      <span class="pct"><?= $pct['lending'] ?>%</span>
    </a>
    <a class="big returned" href="/admin/reservations?status=returned">
      <div class="ico">📥</div>
      <div class="lbl">返却済</div>
      <div class="num"><?= (int)$stats['returned'] ?></div>
      <div class="desc">請求書発行対象</div>
      <span class="pct"><?= $pct['returned'] ?>%</span>
    </a>
  </div>

  <!-- 進行率バー -->
  <div class="flow-bar">
    <h3>📊 案件ステータス分布</h3>
    <div class="flow">
      <?php if ($pct['pending'] > 0): ?><div class="seg pending"  style="flex:<?= $pct['pending']  ?>"><?= $pct['pending']  ?>%</div><?php endif; ?>
      <?php if ($pct['approved'] > 0): ?><div class="seg approved" style="flex:<?= $pct['approved'] ?>"><?= $pct['approved'] ?>%</div><?php endif; ?>
      <?php if ($pct['lending'] > 0): ?><div class="seg lending"  style="flex:<?= $pct['lending']  ?>"><?= $pct['lending']  ?>%</div><?php endif; ?>
      <?php if ($pct['returned'] > 0): ?><div class="seg returned" style="flex:<?= $pct['returned'] ?>"><?= $pct['returned'] ?>%</div><?php endif; ?>
    </div>
    <div class="flow-leg">
      <span><span class="dot" style="background:#f59e0b;"></span>承認待ち <?= (int)$stats['pending'] ?></span>
      <span><span class="dot" style="background:#16a34a;"></span>承認済 <?= (int)$stats['approved'] ?></span>
      <span><span class="dot" style="background:#2563eb;"></span>貸出中 <?= (int)$stats['lending'] ?></span>
      <span><span class="dot" style="background:#64748b;"></span>返却済 <?= (int)$stats['returned'] ?></span>
    </div>
  </div>

  <!-- セカンダリ KPI -->
  <div class="sec-kpi">
    <a class="sec lent" href="/admin/picking">
      <span class="ico">📤</span>
      <div class="lbl">本日の搬出予定</div>
      <div class="num"><?= (int)$stats['today_lending'] ?> 件</div>
    </a>
    <a class="sec ret" href="/admin/reservations?status=lending">
      <span class="ico">📥</span>
      <div class="lbl">本日の返却予定</div>
      <div class="num"><?= (int)$stats['today_return'] ?> 件</div>
    </a>
    <a class="sec mat" href="/admin/materials">
      <span class="ico">🧱</span>
      <div class="lbl">登録部材</div>
      <div class="num"><?= (int)$stats['materials'] ?> 種</div>
    </a>
    <a class="sec cust" href="/admin/customers">
      <span class="ico">👥</span>
      <div class="lbl">登録顧客</div>
      <div class="num"><?= (int)$stats['customers'] ?> 社</div>
    </a>
  </div>

  <!-- リスト -->
  <div class="row2">
    <div class="panel">
      <div class="panel-h">
        <h3>⏳ 承認待ち(直近 5 件)</h3>
        <span class="badge"><?= (int)$stats['pending'] ?></span>
        <a class="more" href="/admin/reservations?status=pending">すべて →</a>
      </div>
      <?php if (empty($pending)): ?>
        <div class="empty">承認待ちの予約はありません</div>
      <?php else: ?>
      <div class="list">
      <?php foreach ($pending as $r): ?>
        <a href="/admin/reservations/<?= (int)$r['id'] ?>">
          <span class="no"><?= e($r['reservation_no']) ?></span>
          <span class="cust"><?= e($r['company_name']) ?></span>
          <span class="dt"><?= e(substr($r['start_date'],5)) ?>〜<?= e(substr($r['end_date'],5)) ?></span>
        </a>
      <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
    <div class="panel">
      <div class="panel-h">
        <h3>🚚 貸出中(直近 5 件)</h3>
        <span class="badge"><?= (int)$stats['lending'] ?></span>
        <a class="more" href="/admin/reservations?status=lending">すべて →</a>
      </div>
      <?php if (empty($lending)): ?>
        <div class="empty">貸出中の予約はありません</div>
      <?php else: ?>
      <div class="list">
      <?php foreach ($lending as $r): ?>
        <a href="/admin/reservations/<?= (int)$r['id'] ?>">
          <span class="no"><?= e($r['reservation_no']) ?></span>
          <span class="cust"><?= e($r['company_name']) ?></span>
          <span class="dt">返却 <?= e(substr($r['end_date'],5)) ?></span>
        </a>
      <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- CTA -->
  <div class="ctas">
    <a class="cta" href="/admin/reservations?status=pending">
      <span class="ico">⏳</span>
      <span class="text">承認待ち<small>予約申請の承認/却下</small></span>
    </a>
    <a class="cta" href="/admin/picking">
      <span class="ico">🚚</span>
      <span class="text">ピッキング<small>本日の集荷予定</small></span>
    </a>
    <a class="cta" href="/admin/inventory">
      <span class="ico">📈</span>
      <span class="text">在庫利用状況<small>貸出/引当を一覧</small></span>
    </a>
    <a class="cta" href="/admin/orders">
      <span class="ico">📝</span>
      <span class="text">発注<small>仕入先への新規発注</small></span>
    </a>
    <a class="cta" href="/admin/inbound">
      <span class="ico">📥</span>
      <span class="text">入荷確認<small>商品到着後の確認</small></span>
    </a>
    <a class="cta" href="/admin/masters">
      <span class="ico">⚙</span>
      <span class="text">マスタ管理<small>部材/顧客/仕入先/自社</small></span>
    </a>
  </div>
</main>
<?php require APP_PATH . '/Views/partials/dashboard_layout_switcher.php'; ?>
</body></html>
