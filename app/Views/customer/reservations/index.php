<?php
/** Customer 予約一覧 (C-09) + ガントチャート */
declare(strict_types=1);
/** @var array $reservations */
/** @var string $status_filter */
/** @var string|null $success */

$statusLabel = [
    'pending'   => ['申請中',  '#fef3c7', '#92400e', '#f59e0b'],  // [label, badgeBg, badgeFg, barColor]
    'approved'  => ['承認済',  '#dcfce7', '#166534', '#10b981'],
    'rejected'  => ['却下',    '#fee2e2', '#991b1b', '#ef4444'],
    'lending'   => ['貸出中',  '#dbeafe', '#1e40af', '#3b82f6'],
    'returned'  => ['返却済',  '#e5e7eb', '#374151', '#94a3b8'],
    'cancelled' => ['取消',    '#f3f4f6', '#6b7280', '#cbd5e1'],
];

// ───── ガントチャート: 1 ヶ月表示 ─────
// ?month=YYYY-MM で対象月を指定(省略時は当月)
$selectedMonth = (string) ($_GET['month'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
    $selectedMonth = date('Y-m');
}
$monthStart  = $selectedMonth . '-01';
$monthEnd    = date('Y-m-t', strtotime($monthStart));     // その月の末日
$daysInMonth = (int) date('t', strtotime($monthStart));
$monthLabel  = date('Y年n月', strtotime($monthStart));
$prevMonth   = date('Y-m', strtotime($monthStart . ' -1 month'));
$nextMonth   = date('Y-m', strtotime($monthStart . ' +1 month'));
$thisMonth   = date('Y-m');

// 月と期間が重なる有効予約のみ抽出(申請中・承認済・貸出中)
$ganttRows = array_filter(
    $reservations,
    static fn(array $r): bool =>
        in_array($r['status'], ['pending', 'approved', 'lending'], true)
        && $r['end_date']   >= $monthStart
        && $r['start_date'] <= $monthEnd
);
usort($ganttRows, static fn(array $a, array $b): int => strcmp($a['start_date'], $b['start_date']));

// 本日の位置(当月外なら表示しない)
$today       = date('Y-m-d');
$todayInMonth = ($today >= $monthStart && $today <= $monthEnd);
$todayPct     = 0.0;
if ($todayInMonth) {
    $todayOffset = (int) ((strtotime($today) - strtotime($monthStart)) / 86400);
    $todayPct    = (($todayOffset + 0.5) / $daysInMonth) * 100;
}

// 前月・翌月リンクの query を現在のステータスも保持する形で組み立て
$makeMonthLink = function (string $m) use ($status_filter): string {
    $q = ['month' => $m];
    if ($status_filter !== '') $q['status'] = $status_filter;
    return '/reservations?' . http_build_query($q);
};
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>予約一覧 | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#2563EB;color:#fff;padding:16px 24px;display:flex;justify-content:space-between;align-items:center}
header h1{margin:0;font-size:18px}header a{color:#fff;text-decoration:none;font-size:14px}
main{max-width:1100px;margin:24px auto;padding:0 16px}
.success{background:#dcfce7;color:#166534;padding:12px;border-radius:6px;margin-bottom:16px}
.card{background:#fff;padding:16px;border-radius:12px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px}
.card h2{margin:0 0 14px;display:flex;align-items:center;gap:8px;font-size:16px;color:#0f172a}
.card h2 .count{font-size:12px;color:#64748b;font-weight:500;margin-left:auto}
table{width:100%;border-collapse:collapse;font-size:14px}
th,td{padding:10px 12px;text-align:left;border-bottom:1px solid #e5e7eb}
th{background:#f9fafb;font-weight:600;font-size:13px}
.badge{display:inline-block;padding:2px 8px;border-radius:999px;font-size:12px;font-weight:600}
a.detail{color:#2563EB;text-decoration:none;font-weight:600}
.empty{text-align:center;color:#6b7280;padding:40px 0}

/* ─── ガントチャート 折りたたみカード ─── */
.gantt-card{
    background:#fff;border-radius:12px;box-shadow:0 2px 6px rgba(0,0,0,.05);
    margin-bottom:16px;overflow:hidden;
}
.gantt-summary{
    list-style:none;cursor:pointer;padding:16px 20px;
    display:flex;align-items:center;gap:12px;
    background:linear-gradient(135deg,#eff6ff 0%,#dbeafe 100%);
    border-left:4px solid #2563EB;
    transition:background .15s;
    user-select:none;
}
.gantt-summary::-webkit-details-marker{display:none}
.gantt-summary:hover{background:linear-gradient(135deg,#dbeafe 0%,#bfdbfe 100%)}
.gantt-summary-icon{font-size:24px}
.gantt-summary-title{font-weight:700;font-size:16px;color:#1e3a8a}
.gantt-summary-count{font-size:13px;color:#1e40af;opacity:.85;margin-left:8px}
.gantt-summary-arrow{
    margin-left:auto;font-size:14px;color:#2563EB;
    transition:transform .2s;
    background:#fff;border-radius:50%;width:32px;height:32px;
    display:flex;align-items:center;justify-content:center;
    box-shadow:0 1px 3px rgba(0,0,0,.1);
}
.gantt-card[open] .gantt-summary-arrow{transform:rotate(180deg)}
.gantt-card[open] .gantt-summary-title::before{content:'隠す: ';opacity:.7;font-weight:500}
.gantt-body{padding:16px 20px 20px}

/* ─── ガントチャート(月単位) ─── */
.gantt-nav{
    display:flex;align-items:center;gap:8px;margin-bottom:14px;flex-wrap:wrap;
}
.gantt-nav a, .gantt-nav form, .gantt-nav input[type="month"]{
    display:inline-flex;align-items:center;gap:4px;
}
.gantt-nav .nav-btn{
    padding:10px 18px;background:#f1f5f9;color:#334155;
    border:1px solid #e2e8f0;border-radius:8px;text-decoration:none;
    font-size:14px;font-weight:600;cursor:pointer;
}
.gantt-nav .nav-btn:hover{background:#e2e8f0;text-decoration:none}
.gantt-nav .nav-btn.today{background:#2563EB;color:#fff;border-color:#2563EB}
.gantt-nav .nav-btn.today:hover{background:#1d4ed8;color:#fff}
.gantt-nav .nav-btn.today.active{background:#dcfce7;color:#166534;border-color:#86efac;pointer-events:none}
.gantt-nav .current-month{
    font-size:18px;font-weight:800;color:#0f172a;
    padding:0 12px;
}
.gantt-nav input[type="month"]{
    padding:8px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:14px;
}

.gantt-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch}
.gantt{position:relative;min-width:720px;}

/* 日付ヘッダ: 毎日を縦線で区切り、5日/10日で数字を表示 */
.gantt-head{
    display:flex;height:36px;margin-left:220px;position:relative;
    border-bottom:2px solid #cbd5e1;
}
.gantt-day-col{
    flex:1;border-right:1px solid #f1f5f9;position:relative;
    text-align:center;font-size:11px;color:#94a3b8;padding-top:6px;
    min-width:24px;
}
.gantt-day-col.weekend{background:#f8fafc}
.gantt-day-col.saturday{color:#2563EB}
.gantt-day-col.sunday{color:#DC2626}
.gantt-day-col.milestone{color:#0f172a;font-weight:700}
.gantt-day-col.today-col{background:rgba(239,68,68,.08)}
.gantt-day-col .dow{display:block;font-size:9px;opacity:.7;margin-top:1px}

/* 各予約の行 */
.gantt-row{
    display:flex;align-items:stretch;height:52px;border-bottom:1px solid #f1f5f9;
    position:relative;
}
.gantt-row:last-child{border-bottom:0}
.gantt-label{
    width:220px;flex-shrink:0;padding:8px 12px;font-size:13px;overflow:hidden;
    display:flex;flex-direction:column;justify-content:center;gap:2px;
    background:#fff;
}
.gantt-label .no{font-family:"SF Mono",Consolas,monospace;font-weight:700;color:#0f172a;font-size:13px}
.gantt-label .site{font-size:11px;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.gantt-track{
    flex:1;height:100%;position:relative;display:flex;
}
.gantt-track .day-cell{
    flex:1;border-right:1px solid #f8fafc;min-width:24px;
}
.gantt-track .day-cell.weekend{background:#fafbfc}
.gantt-track .day-cell.today-col{background:rgba(239,68,68,.06)}
.gantt-bar{
    position:absolute;top:50%;transform:translateY(-50%);
    height:30px;border-radius:6px;display:flex;align-items:center;
    color:#fff;font-size:12px;font-weight:700;padding:0 10px;
    cursor:pointer;text-decoration:none;overflow:hidden;white-space:nowrap;
    box-shadow:0 2px 4px rgba(0,0,0,.15);transition:transform .15s,box-shadow .15s;
    z-index:2;
}
.gantt-bar:hover{transform:translateY(-50%) scale(1.02);box-shadow:0 6px 14px rgba(0,0,0,.25);text-decoration:none;z-index:3}
.gantt-bar.cont-left::before{content:'◀';margin-right:4px;opacity:.8}
.gantt-bar.cont-right::after{content:'▶';margin-left:4px;opacity:.8}

/* 本日の縦線 */
.gantt-today-line{
    position:absolute;top:36px;bottom:0;width:2px;background:#ef4444;z-index:1;
    pointer-events:none;
}
.gantt-today-line::before{
    content:'本日';position:absolute;top:-26px;left:50%;transform:translateX(-50%);
    background:#ef4444;color:#fff;font-size:10px;padding:2px 8px;border-radius:4px;
    white-space:nowrap;font-weight:700;
}

.legend{display:flex;gap:14px;flex-wrap:wrap;font-size:12px;color:#475569;margin-top:14px}
.legend span{display:inline-flex;align-items:center;gap:5px}
.legend i{width:14px;height:14px;border-radius:3px;display:inline-block}

.gantt-empty{text-align:center;padding:40px 20px;color:#94a3b8;font-size:14px}

/* ─── フィルタ(site.css で大型化) ─── */
.filters{display:flex;gap:8px;flex-wrap:wrap}
.filters a{display:inline-block;padding:6px 12px;border-radius:999px;background:#e5e7eb;color:#1f2937;text-decoration:none;font-size:13px}
.filters a.active{background:#2563EB;color:#fff}
</style></head><body>
<?php require APP_PATH . '/Views/partials/customer_toolbar.php'; ?>
<header><h1>予約一覧</h1></header>
<main>
  <?php if (!empty($success)): ?><div class="success"><?= e($success) ?></div><?php endif; ?>

  <!-- ガントチャート(月単位表示・折りたたみ可能) -->
  <details class="gantt-card" <?= !empty($_GET['gantt']) ? 'open' : '' ?>>
    <summary class="gantt-summary">
      <span class="gantt-summary-icon">📅</span>
      <span class="gantt-summary-title">予約カレンダーを表示</span>
      <span class="gantt-summary-count">有効 <?= count($ganttRows) ?> 件 / <?= e($monthLabel) ?></span>
      <span class="gantt-summary-arrow">▼</span>
    </summary>

    <div class="gantt-body">
    <!-- 月ナビゲーション -->
    <div class="gantt-nav">
      <a class="nav-btn" href="<?= e($makeMonthLink($prevMonth)) ?>">← 前月</a>
      <span class="current-month"><?= e($monthLabel) ?></span>
      <a class="nav-btn" href="<?= e($makeMonthLink($nextMonth)) ?>">翌月 →</a>
      <a class="nav-btn today <?= $selectedMonth === $thisMonth ? 'active' : '' ?>"
         href="<?= e($makeMonthLink($thisMonth)) ?>">
        <?= $selectedMonth === $thisMonth ? '✓ 今月' : '今月へ' ?>
      </a>
      <form method="GET" action="/reservations" style="margin-left:auto;">
        <input type="month" name="month" value="<?= e($selectedMonth) ?>" onchange="this.form.submit()">
        <?php if ($status_filter !== ''): ?>
          <input type="hidden" name="status" value="<?= e($status_filter) ?>">
        <?php endif; ?>
      </form>
    </div>

    <?php if (empty($ganttRows)): ?>
      <div class="gantt-empty">
        <?= e($monthLabel) ?> に該当する予約はありません。
      </div>
    <?php else: ?>
    <div class="gantt-scroll">
      <div class="gantt">
        <!-- 日付ヘッダー(毎日) -->
        <div class="gantt-head">
          <?php for ($day = 1; $day <= $daysInMonth; $day++):
            $dateStr = sprintf('%s-%02d', $selectedMonth, $day);
            $dow     = (int) date('w', strtotime($dateStr));  // 0=Sun, 6=Sat
            $dowJp   = ['日','月','火','水','木','金','土'][$dow];
            $cls = '';
            if ($dow === 0) $cls = 'weekend sunday';
            elseif ($dow === 6) $cls = 'weekend saturday';
            if ($day === 1 || $day % 5 === 0 || $day === $daysInMonth) $cls .= ' milestone';
            if ($dateStr === $today) $cls .= ' today-col';
          ?>
            <div class="gantt-day-col <?= e($cls) ?>">
              <?= $day ?><span class="dow"><?= e($dowJp) ?></span>
            </div>
          <?php endfor; ?>
        </div>

        <!-- 各予約の行 -->
        <?php foreach ($ganttRows as $r):
          $s = $statusLabel[$r['status']];
          // 月内にクリップした表示範囲
          $visibleStart = max($r['start_date'], $monthStart);
          $visibleEnd   = min($r['end_date'],   $monthEnd);
          $offsetDays   = (int) ((strtotime($visibleStart) - strtotime($monthStart)) / 86400);
          $durationDays = (int) ((strtotime($visibleEnd)   - strtotime($visibleStart)) / 86400) + 1;
          $totalDuration= (int) ((strtotime($r['end_date']) - strtotime($r['start_date'])) / 86400) + 1;
          $leftPct  = $offsetDays / $daysInMonth * 100;
          $widthPct = $durationDays / $daysInMonth * 100;
          $contLeft  = $r['start_date'] < $monthStart;
          $contRight = $r['end_date']   > $monthEnd;
          $barClass = 'gantt-bar';
          if ($contLeft)  $barClass .= ' cont-left';
          if ($contRight) $barClass .= ' cont-right';
        ?>
          <div class="gantt-row">
            <div class="gantt-label">
              <span class="no"><?= e($r['reservation_no']) ?></span>
              <span class="site"><?= e($r['site_name'] ?? '—') ?></span>
            </div>
            <div class="gantt-track">
              <?php for ($day = 1; $day <= $daysInMonth; $day++):
                $dateStr = sprintf('%s-%02d', $selectedMonth, $day);
                $dow = (int) date('w', strtotime($dateStr));
                $cellCls = '';
                if ($dow === 0 || $dow === 6) $cellCls = 'weekend';
                if ($dateStr === $today) $cellCls .= ' today-col';
              ?>
                <div class="day-cell <?= e($cellCls) ?>"></div>
              <?php endfor; ?>
              <a class="<?= e($barClass) ?>"
                 style="left:<?= number_format($leftPct, 2) ?>%; width:<?= number_format($widthPct, 2) ?>%; background:<?= e($s[3]) ?>;"
                 href="/reservations/<?= (int) $r['id'] ?>"
                 title="<?= e($r['reservation_no']) ?> / <?= e($s[0]) ?> / <?= e($r['start_date']) ?> 〜 <?= e($r['end_date']) ?> (全<?= (int) $totalDuration ?>日)">
                <?= e($s[0]) ?> · <?= (int) $totalDuration ?>日
              </a>
            </div>
          </div>
        <?php endforeach; ?>

        <!-- 本日ライン(当月内のみ) -->
        <?php if ($todayInMonth): ?>
          <div class="gantt-today-line" style="left:calc(220px + <?= number_format($todayPct, 2) ?>% * (100% - 220px) / 100);"></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="legend">
      <span><i style="background:#f59e0b;"></i>申請中</span>
      <span><i style="background:#10b981;"></i>承認済</span>
      <span><i style="background:#3b82f6;"></i>貸出中</span>
      <span><i style="background:#ef4444;border-radius:0;width:3px;"></i>本日</span>
      <span>◀ 前月から継続 / ▶ 翌月へ継続</span>
    </div>
    <?php endif; ?>
    </div>
  </details>

  <!-- フィルタ -->
  <div class="card">
    <div class="filters">
      <a href="/reservations" class="<?= $status_filter === '' ? 'active' : '' ?>">すべて</a>
      <?php foreach ($statusLabel as $key => [$lbl,,,]): ?>
        <a href="/reservations?status=<?= e($key) ?>" class="<?= $status_filter === $key ? 'active' : '' ?>"><?= e($lbl) ?></a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- 表形式一覧 -->
  <div class="card">
    <h2>📋 予約リスト
      <span class="count"><?= count($reservations) ?> 件</span>
    </h2>
    <?php if (empty($reservations)): ?>
      <p class="empty">予約はまだありません。 <a href="/quotes/create">見積を作成する</a></p>
    <?php else: ?>
      <table>
        <thead><tr>
          <th>予約番号</th><th>ステータス</th><th>期間</th><th>現場</th><th>申請日</th><th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($reservations as $r):
          $s = $statusLabel[$r['status']] ?? ['?', '#e5e7eb', '#1f2937', '#94a3b8']; ?>
          <tr>
            <td><strong><?= e($r['reservation_no']) ?></strong></td>
            <td><span class="badge" style="background:<?= e($s[1]) ?>;color:<?= e($s[2]) ?>;"><?= e($s[0]) ?></span></td>
            <td><?= e($r['start_date']) ?> 〜 <?= e($r['end_date']) ?></td>
            <td><?= e($r['site_name'] ?? '—') ?></td>
            <td><?= e(substr((string) $r['created_at'], 0, 10)) ?></td>
            <td><a class="detail" href="/reservations/<?= (int) $r['id'] ?>">詳細 →</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</main>
</body></html>
