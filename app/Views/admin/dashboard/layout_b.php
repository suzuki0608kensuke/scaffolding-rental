<?php
/** Admin ダッシュボード レイアウト B(派手・鮮やかグラデーション基調) */
declare(strict_types=1);
/** @var array $user */
/** @var array $stats */
/** @var array $pending */
/** @var array $lending */
/** @var string $dashLayout */

$hour = (int) date('H');
$greeting = $hour < 5 ? 'お疲れさまです' : ($hour < 11 ? 'おはようございます' : ($hour < 18 ? 'こんにちは' : 'お疲れさまです'));
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>ダッシュボード(コンパクト) | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP","Hiragino Sans",sans-serif;
  background:
    radial-gradient(circle at 15% 10%, rgba(255,182,193,.35) 0%, transparent 40%),
    radial-gradient(circle at 85% 20%, rgba(255,200,221,.30) 0%, transparent 40%),
    radial-gradient(circle at 40% 85%, rgba(252,231,243,.40) 0%, transparent 45%),
    radial-gradient(circle at 90% 95%, rgba(255,192,203,.25) 0%, transparent 35%),
    linear-gradient(180deg,#fff5f8 0%,#fdf2f8 50%,#fff0f5 100%);
  margin:0;color:#3f1f3a;line-height:1.5;-webkit-font-smoothing:antialiased;min-height:100vh;
  position:relative;overflow-x:hidden}

/* ─── 舞い散る桜の花びら ─── */
.petals{position:fixed;inset:0;pointer-events:none;z-index:0;overflow:hidden}
.petal{position:absolute;top:-30px;width:18px;height:18px;
  background:radial-gradient(ellipse at 30% 30%,#fff,#ffc8dc 60%,#ff8fa3 100%);
  border-radius:75% 12% 75% 12%/85% 12% 85% 12%;
  opacity:.85;animation:fall linear infinite;
  box-shadow:0 1px 3px rgba(255,143,163,.3)}
.petal::before{content:"";position:absolute;top:30%;left:30%;width:30%;height:30%;
  background:radial-gradient(circle,#fff,transparent);border-radius:50%}
@keyframes fall{
  0%{transform:translateY(-30px) translateX(0) rotate(0deg);opacity:0}
  10%{opacity:.85}
  90%{opacity:.85}
  100%{transform:translateY(102vh) translateX(80px) rotate(360deg);opacity:0}
}
@keyframes sway{
  0%,100%{margin-left:0}
  50%{margin-left:30px}
}
.petal:nth-child(1) {left:5%;  width:14px;height:14px;animation-duration:11s; animation-delay:0s}
.petal:nth-child(2) {left:15%; width:20px;height:20px;animation-duration:14s; animation-delay:2s}
.petal:nth-child(3) {left:25%; width:12px;height:12px;animation-duration:9s;  animation-delay:4s}
.petal:nth-child(4) {left:35%; width:18px;height:18px;animation-duration:13s; animation-delay:1s}
.petal:nth-child(5) {left:45%; width:16px;height:16px;animation-duration:12s; animation-delay:6s}
.petal:nth-child(6) {left:55%; width:22px;height:22px;animation-duration:15s; animation-delay:3s}
.petal:nth-child(7) {left:65%; width:14px;height:14px;animation-duration:10s; animation-delay:7s}
.petal:nth-child(8) {left:75%; width:18px;height:18px;animation-duration:13s; animation-delay:5s}
.petal:nth-child(9) {left:85%; width:16px;height:16px;animation-duration:11s; animation-delay:8s}
.petal:nth-child(10){left:95%; width:20px;height:20px;animation-duration:14s; animation-delay:2.5s}
.petal:nth-child(11){left:10%; width:13px;height:13px;animation-duration:16s; animation-delay:9s}
.petal:nth-child(12){left:60%; width:15px;height:15px;animation-duration:12s; animation-delay:4.5s}

/* ヘッダ・メイン要素を花びら上に */
.head, main{position:relative;z-index:1}

/* ─── ヘッダ(桜グラデ + 装飾) ─── */
.head{position:relative;overflow:hidden;
  background:linear-gradient(135deg,#fbb6ce 0%,#f687b3 35%,#ed64a6 70%,#d53f8c 100%);
  color:#fff;padding:32px 28px 28px}
.head::before{content:"";position:absolute;top:-80px;right:-80px;width:240px;height:240px;
  border-radius:50%;background:radial-gradient(circle,rgba(255,255,255,.18) 0%,transparent 70%);
  pointer-events:none}
.head::after{content:"";position:absolute;bottom:-60px;left:30%;width:180px;height:180px;
  border-radius:50%;background:radial-gradient(circle,rgba(255,235,59,.15) 0%,transparent 70%);
  pointer-events:none}
.head-inner{max-width:1200px;margin:0 auto;
  display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;
  position:relative;z-index:1}
.head h1{margin:0;font-size:28px;font-weight:800;letter-spacing:-.02em;color:#fff;
  text-shadow:0 2px 8px rgba(0,0,0,.15)}
.head h1 .wave{display:inline-block;animation:wave 1.6s ease-in-out infinite;transform-origin:70% 70%}
@keyframes wave{0%,100%{transform:rotate(0deg)}10%,30%{transform:rotate(-12deg)}20%{transform:rotate(14deg)}}
.head .meta{font-size:13px;color:rgba(255,255,255,.85);margin-top:6px;display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.head .meta .pill{background:#fff;color:#9d174d;padding:4px 12px;
  border-radius:999px;font-weight:800;font-size:11px;
  box-shadow:0 4px 12px rgba(255,255,255,.4);
  animation:pulse 2s ease-in-out infinite}
@keyframes pulse{0%,100%{transform:scale(1)}50%{transform:scale(1.04)}}
.head .me{display:flex;align-items:center;gap:12px;
  background:rgba(255,255,255,.15);backdrop-filter:blur(20px);
  border:1px solid rgba(255,255,255,.25);border-radius:999px;padding:6px 8px 6px 12px}
.head .av{width:38px;height:38px;border-radius:50%;
  background:linear-gradient(135deg,#fbbf24,#ec4899);
  display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:15px;
  box-shadow:0 4px 12px rgba(0,0,0,.2)}
.head .me .info{font-size:12px;line-height:1.4}
.head .me strong{color:#fff;font-weight:700;display:block}
.head .me span{color:rgba(255,255,255,.7);font-size:11px}
.head form{margin:0}
.head .logout{background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.3);
  padding:7px 14px;border-radius:999px;font-size:12px;cursor:pointer;font-family:inherit;
  font-weight:700;transition:all .18s;backdrop-filter:blur(10px)}
.head .logout:hover{background:#fff;color:#d53f8c}

main{max-width:1200px;margin:0 auto;padding:24px 28px 80px}

/* セクション見出し(桜) */
.sec{font-size:12px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;
  margin:32px 0 14px;display:flex;align-items:center;gap:10px;
  background:linear-gradient(135deg,#d53f8c,#9d174d);
  -webkit-background-clip:text;background-clip:text;color:transparent}
.sec:first-of-type{margin-top:0}
.sec::before{content:"🌸";font-size:14px;background:none;-webkit-text-fill-color:initial;
  filter:drop-shadow(0 1px 2px rgba(213,63,140,.3))}

/* KPI 大カード(全面パステル + ホロ風光沢) */
.kpi-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px}
@media(max-width:880px){.kpi-grid{grid-template-columns:repeat(2,1fr)}}
.kpi{position:relative;overflow:hidden;border-radius:18px;padding:22px;
  text-decoration:none;color:#fff;transition:all .25s cubic-bezier(.4,0,.2,1);
  box-shadow:0 10px 30px rgba(0,0,0,.12), inset 0 1px 0 rgba(255,255,255,.4);
  display:flex;flex-direction:column;gap:10px}
.kpi::before{content:"";position:absolute;top:-30px;right:-30px;width:120px;height:120px;
  border-radius:50%;background:rgba(255,255,255,.18);pointer-events:none;
  transition:all .35s}
.kpi::after{content:"";position:absolute;bottom:-20px;left:-20px;width:80px;height:80px;
  border-radius:50%;background:rgba(255,255,255,.08);pointer-events:none;
  transition:all .35s}
.kpi:hover{transform:translateY(-6px) scale(1.02);
  box-shadow:0 20px 40px rgba(0,0,0,.18), inset 0 1px 0 rgba(255,255,255,.5);
  text-decoration:none;color:#fff}
.kpi:hover::before{transform:scale(1.4) translate(-10px,10px)}
.kpi:hover::after{transform:scale(1.5)}
/* 桜パレット中心の8グラデ(ピンク・薄紫・新緑(若葉)で春らしく) */
.kpi.pending {background:linear-gradient(135deg,#fbb6ce 0%,#ed64a6 100%)}             /* 桜・濃いめ */
.kpi.approved{background:linear-gradient(135deg,#fed7e2 0%,#fbb6ce 100%);color:#702459} /* 桜・淡い */
.kpi.lending {background:linear-gradient(135deg,#9ae6b4 0%,#68d391 100%);color:#1a4731} /* 若葉色 */
.kpi.returned{background:linear-gradient(135deg,#e9d8fd 0%,#d6bcfa 100%);color:#44337a} /* 藤色 */
.kpi.today1  {background:linear-gradient(135deg,#ff8fab 0%,#d53f8c 100%)}              /* 桃色 */
.kpi.today2  {background:linear-gradient(135deg,#fbb6ce 0%,#9f7aea 100%)}              /* 桜→藤 */
.kpi.materials{background:linear-gradient(135deg,#fed7e2 0%,#9ae6b4 100%);color:#22543d}/* 桜→若葉 */
.kpi.customers{background:linear-gradient(135deg,#ff9a9e 0%,#f687b3 100%)}             /* 桃 */
.kpi .ico-big{font-size:32px;line-height:1;position:relative;z-index:1;
  filter:drop-shadow(0 2px 4px rgba(0,0,0,.15))}
.kpi .lbl{font-size:12px;font-weight:700;letter-spacing:.05em;opacity:.95;position:relative;z-index:1}
.kpi .num{font-size:42px;font-weight:900;letter-spacing:-.03em;line-height:1;
  font-variant-numeric:tabular-nums;position:relative;z-index:1;
  text-shadow:0 2px 8px rgba(0,0,0,.12)}
.kpi .num.zero{opacity:.5}
.kpi .num small{font-size:14px;font-weight:700;opacity:.85;margin-left:4px}
.kpi .arrow{position:absolute;top:18px;right:18px;font-size:18px;opacity:.7;z-index:1;
  transition:all .25s;font-weight:800}
.kpi:hover .arrow{transform:translate(4px,-2px) scale(1.2);opacity:1}

/* リスト 2 列(派手なヘッダ) */
.row{display:grid;grid-template-columns:1fr 1fr;gap:18px}
@media(max-width:880px){.row{grid-template-columns:1fr;gap:14px}}
.panel{background:#fff;border-radius:18px;overflow:hidden;
  box-shadow:0 10px 30px rgba(0,0,0,.06), 0 1px 0 rgba(255,255,255,.5) inset;
  border:1px solid rgba(255,255,255,.8);transition:transform .2s}
.panel:hover{transform:translateY(-2px);box-shadow:0 14px 36px rgba(0,0,0,.08)}
.panel-h{padding:14px 20px;display:flex;align-items:center;gap:10px;color:#fff;
  position:relative;overflow:hidden}
.panel-h.amber{background:linear-gradient(135deg,#f687b3 0%,#d53f8c 100%)}  /* 桜濃 */
.panel-h.blue {background:linear-gradient(135deg,#9f7aea 0%,#6b46c1 100%)}  /* 藤色 */
.panel-h::before{content:"";position:absolute;top:-30px;right:-30px;width:100px;height:100px;
  border-radius:50%;background:rgba(255,255,255,.15)}
.panel-h h3{margin:0;font-size:15px;font-weight:800;flex:1;position:relative;z-index:1;
  text-shadow:0 1px 3px rgba(0,0,0,.15)}
.panel-h .cnt{background:rgba(255,255,255,.25);color:#fff;padding:3px 12px;
  border-radius:999px;font-size:12px;font-weight:800;backdrop-filter:blur(10px);
  border:1px solid rgba(255,255,255,.3);position:relative;z-index:1}
.panel-h .more{font-size:12px;color:#fff;text-decoration:none;font-weight:700;margin-left:8px;
  position:relative;z-index:1;opacity:.9}
.panel-h .more:hover{opacity:1;text-decoration:underline}

.list a{display:grid;grid-template-columns:auto 1fr auto;gap:12px;align-items:center;
  padding:13px 20px;text-decoration:none;color:#0f172a;font-size:13px;
  border-bottom:1px solid #f1f5f9;transition:all .15s;position:relative}
.list a:last-child{border-bottom:0}
.list a::before{content:"";position:absolute;left:0;top:0;bottom:0;width:0;
  background:linear-gradient(180deg,#ed64a6,#9f7aea);transition:width .15s}
.list a:hover{background:#fdf2f8;text-decoration:none;color:#0f172a;padding-left:24px}
.list a:hover::before{width:4px}
.list .no{font-family:'SF Mono',Consolas,monospace;font-size:11px;color:#475569;
  font-weight:800;background:linear-gradient(135deg,#f1f5f9,#e2e8f0);
  padding:4px 10px;border-radius:8px;min-width:100px;text-align:center;
  border:1px solid #e2e8f0}
.list .cust{font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.list .dt{font-size:11px;color:#94a3b8;font-variant-numeric:tabular-nums;white-space:nowrap;
  background:#f8fafc;padding:3px 10px;border-radius:6px;font-weight:600}
.empty{padding:48px 18px;text-align:center;color:#cbd5e1;font-size:13px}
.empty::before{content:"🌟";font-size:32px;display:block;margin-bottom:8px;opacity:.5}

/* クイックアクション(カラフル+ホバーで光る) */
.quick{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px}
.quick a{display:flex;align-items:center;gap:12px;padding:14px 16px;text-decoration:none;
  color:#fff;font-size:14px;font-weight:700;border-radius:14px;
  transition:all .2s cubic-bezier(.4,0,.2,1);position:relative;overflow:hidden;
  box-shadow:0 6px 18px rgba(0,0,0,.10), inset 0 1px 0 rgba(255,255,255,.3)}
.quick a::before{content:"";position:absolute;top:-20px;right:-20px;width:80px;height:80px;
  border-radius:50%;background:rgba(255,255,255,.15);transition:transform .3s}
.quick a:hover{transform:translateY(-3px);text-decoration:none;color:#fff;
  box-shadow:0 12px 28px rgba(0,0,0,.15), inset 0 1px 0 rgba(255,255,255,.4)}
.quick a:hover::before{transform:scale(1.4)}
.quick a .ico{width:32px;height:32px;border-radius:9px;display:flex;align-items:center;
  justify-content:center;font-size:16px;background:rgba(255,255,255,.25);
  backdrop-filter:blur(10px);position:relative;z-index:1;
  filter:drop-shadow(0 2px 4px rgba(0,0,0,.1))}
.quick a span:not(.ico){position:relative;z-index:1;text-shadow:0 1px 2px rgba(0,0,0,.1)}
/* 桜の春パレット: 桜・藤・若葉・紅梅 */
.quick a.q1{background:linear-gradient(135deg,#fbb6ce,#ed64a6)}  /* 桜 */
.quick a.q2{background:linear-gradient(135deg,#d6bcfa,#9f7aea)}  /* 藤 */
.quick a.q3{background:linear-gradient(135deg,#9ae6b4,#48bb78)}  /* 若葉 */
.quick a.q4{background:linear-gradient(135deg,#fed7e2,#f687b3)}  /* 桜淡 */
.quick a.q5{background:linear-gradient(135deg,#fbb6ce,#9f7aea)}  /* 桜→藤 */
.quick a.q6{background:linear-gradient(135deg,#9f7aea,#ed64a6)}  /* 藤→桜 */
.quick a.q7{background:linear-gradient(135deg,#68d391,#38b2ac)}  /* 新緑 */
.quick a.q8{background:linear-gradient(135deg,#d53f8c,#702459)}  /* 紅梅 */
</style>
</head><body>
<!-- 🌸 舞い散る桜の花びら(背景アニメ) -->
<div class="petals" aria-hidden="true">
  <span class="petal"></span><span class="petal"></span><span class="petal"></span>
  <span class="petal"></span><span class="petal"></span><span class="petal"></span>
  <span class="petal"></span><span class="petal"></span><span class="petal"></span>
  <span class="petal"></span><span class="petal"></span><span class="petal"></span>
</div>

<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>

<header class="head">
  <div class="head-inner">
    <div>
      <h1><?= e($greeting) ?>、<?= e($user['name'] ?? '') ?> さん <span class="wave">👋</span></h1>
      <div class="meta">
        🌸 <?= date('Y年n月j日 (D)') ?>
        <?php if ($stats['pending'] > 0): ?>
          <span class="pill">⏳ 承認待ち <?= (int)$stats['pending'] ?> 件</span>
        <?php endif; ?>
      </div>
    </div>
    <div class="me">
      <div class="av"><?= e(mb_substr((string)($user['name'] ?? '?'), 0, 1)) ?></div>
      <div class="info">
        <strong><?= e($user['name'] ?? '') ?></strong>
        <span><?= e($user['email'] ?? '') ?></span>
      </div>
      <form method="POST" action="/admin/logout">
        <?= csrf_field() ?>
        <button type="submit" class="logout">⏻</button>
      </form>
    </div>
  </div>
</header>

<main>

  <div class="sec">予約ステータス</div>
  <div class="kpi-grid">
    <a class="kpi pending" href="/admin/reservations?status=pending">
      <span class="ico-big">⏳</span>
      <div class="lbl">承認待ち</div>
      <div class="num <?= $stats['pending'] > 0 ? '' : 'zero' ?>"><?= (int)$stats['pending'] ?><small>件</small></div>
      <span class="arrow">→</span>
    </a>
    <a class="kpi approved" href="/admin/reservations?status=approved">
      <span class="ico-big">✅</span>
      <div class="lbl">承認済</div>
      <div class="num <?= $stats['approved'] > 0 ? '' : 'zero' ?>"><?= (int)$stats['approved'] ?><small>件</small></div>
      <span class="arrow">→</span>
    </a>
    <a class="kpi lending" href="/admin/reservations?status=lending">
      <span class="ico-big">🚚</span>
      <div class="lbl">貸出中</div>
      <div class="num <?= $stats['lending'] > 0 ? '' : 'zero' ?>"><?= (int)$stats['lending'] ?><small>件</small></div>
      <span class="arrow">→</span>
    </a>
    <a class="kpi returned" href="/admin/reservations?status=returned">
      <span class="ico-big">📥</span>
      <div class="lbl">返却済</div>
      <div class="num <?= $stats['returned'] > 0 ? '' : 'zero' ?>"><?= (int)$stats['returned'] ?><small>件</small></div>
      <span class="arrow">→</span>
    </a>
  </div>

  <div class="sec">本日の業務 / マスタ</div>
  <div class="kpi-grid">
    <a class="kpi today1" href="/admin/picking">
      <span class="ico-big">📤</span>
      <div class="lbl">本日搬出予定</div>
      <div class="num <?= $stats['today_lending'] > 0 ? '' : 'zero' ?>"><?= (int)$stats['today_lending'] ?><small>件</small></div>
      <span class="arrow">→</span>
    </a>
    <a class="kpi today2" href="/admin/reservations?status=lending">
      <span class="ico-big">📥</span>
      <div class="lbl">本日返却予定</div>
      <div class="num <?= $stats['today_return'] > 0 ? '' : 'zero' ?>"><?= (int)$stats['today_return'] ?><small>件</small></div>
      <span class="arrow">→</span>
    </a>
    <a class="kpi materials" href="/admin/materials">
      <span class="ico-big">🧱</span>
      <div class="lbl">登録部材</div>
      <div class="num"><?= (int)$stats['materials'] ?><small>種</small></div>
      <span class="arrow">→</span>
    </a>
    <a class="kpi customers" href="/admin/customers">
      <span class="ico-big">👥</span>
      <div class="lbl">登録顧客</div>
      <div class="num"><?= (int)$stats['customers'] ?><small>社</small></div>
      <span class="arrow">→</span>
    </a>
  </div>

  <div class="sec">最近の予約</div>
  <div class="row">
    <div class="panel">
      <div class="panel-h amber">
        <h3>⏳ 承認待ち</h3>
        <span class="cnt"><?= (int)$stats['pending'] ?></span>
        <a class="more" href="/admin/reservations?status=pending">すべて →</a>
      </div>
      <div class="list">
      <?php if (empty($pending)): ?>
        <div class="empty">承認待ちなし</div>
      <?php else: foreach ($pending as $r): ?>
        <a href="/admin/reservations/<?= (int)$r['id'] ?>">
          <span class="no"><?= e($r['reservation_no']) ?></span>
          <span class="cust"><?= e($r['company_name']) ?></span>
          <span class="dt"><?= e(substr($r['start_date'],5)) ?>〜<?= e(substr($r['end_date'],5)) ?></span>
        </a>
      <?php endforeach; endif; ?>
      </div>
    </div>

    <div class="panel">
      <div class="panel-h blue">
        <h3>🚚 貸出中</h3>
        <span class="cnt"><?= (int)$stats['lending'] ?></span>
        <a class="more" href="/admin/reservations?status=lending">すべて →</a>
      </div>
      <div class="list">
      <?php if (empty($lending)): ?>
        <div class="empty">貸出中なし</div>
      <?php else: foreach ($lending as $r): ?>
        <a href="/admin/reservations/<?= (int)$r['id'] ?>">
          <span class="no"><?= e($r['reservation_no']) ?></span>
          <span class="cust"><?= e($r['company_name']) ?></span>
          <span class="dt">返却 <?= e(substr($r['end_date'],5)) ?></span>
        </a>
      <?php endforeach; endif; ?>
      </div>
    </div>
  </div>

  <div class="sec">クイックアクセス</div>
  <div class="quick">
    <a class="q1" href="/admin/reservations?status=pending"><span class="ico">⏳</span><span>承認待ち</span></a>
    <a class="q2" href="/admin/reservations"><span class="ico">📋</span><span>予約一覧</span></a>
    <a class="q3" href="/admin/inventory"><span class="ico">📈</span><span>在庫</span></a>
    <a class="q4" href="/admin/picking"><span class="ico">🚚</span><span>ピッキング</span></a>
    <a class="q5" href="/admin/orders"><span class="ico">📝</span><span>発注</span></a>
    <a class="q6" href="/admin/inbound"><span class="ico">📥</span><span>入荷</span></a>
    <a class="q7" href="/admin/supplier-invoices"><span class="ico">📃</span><span>仕入請求</span></a>
    <a class="q8" href="/admin/masters"><span class="ico">⚙</span><span>マスタ</span></a>
  </div>
</main>

<?php require APP_PATH . '/Views/partials/dashboard_layout_switcher.php'; ?>
</body></html>
