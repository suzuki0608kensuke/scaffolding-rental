<?php
/** Admin 予約ガントチャート */
declare(strict_types=1);
/** @var array $reservations */
/** @var \DateTimeImmutable $rangeFrom */
/** @var \DateTimeImmutable $rangeTo */
/** @var \DateTimeImmutable $today */
/** @var int $days */
/** @var string $statusFilter */

$statusColors = [
    'pending'  => ['#f59e0b','#fef3c7','#92400e','申請中'],
    'approved' => ['#22c55e','#dcfce7','#166534','承認済'],
    'lending'  => ['#3b82f6','#dbeafe','#1e40af','貸出中'],
    'returned' => ['#94a3b8','#f1f5f9','#475569','返却済'],
    'rejected' => ['#dc2626','#fee2e2','#991b1b','却下'],
    'cancelled'=> ['#9ca3af','#e5e7eb','#374151','取消'],
];

// 期間内の日付リスト + 月切り替え位置の検出
$daysList = [];
$cursor = $rangeFrom;
for ($i = 0; $i < $days; $i++) {
    $daysList[] = $cursor;
    $cursor = $cursor->modify('+1 day');
}

// 月ごとにスパン数を集計(ヘッダ用)
$monthSpans = [];   // [['label' => '2026-04', 'span' => 7], ...]
$last = null;
foreach ($daysList as $d) {
    $ym = $d->format('Y-m');
    if ($last !== $ym) {
        $monthSpans[] = ['label' => $d->format('Y年n月'), 'span' => 1, 'ym' => $ym];
        $last = $ym;
    } else {
        $monthSpans[count($monthSpans)-1]['span']++;
    }
}

// 日付の絶対位置 → カラム番号(1-based)
$indexOf = function (string $date) use ($rangeFrom, $rangeTo, $days): ?int {
    if ($date < $rangeFrom->format('Y-m-d')) return 1;
    if ($date > $rangeTo->format('Y-m-d')) return $days;
    $diff = (new \DateTimeImmutable($date))->diff($rangeFrom)->days + 1;
    return min($days, max(1, $diff));
};

$todayCol = $indexOf($today->format('Y-m-d'));
$todayInRange = ($today->format('Y-m-d') >= $rangeFrom->format('Y-m-d')
              && $today->format('Y-m-d') <= $rangeTo->format('Y-m-d'));

// 期間ナビゲーション URL
$buildUrl = function (array $overrides) use ($rangeFrom, $days, $statusFilter): string {
    $q = array_merge([
        'from'   => $rangeFrom->format('Y-m-d'),
        'days'   => $days,
        'status' => $statusFilter,
    ], $overrides);
    return '/admin/reservations/gantt?' . http_build_query($q);
};
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>予約ガントチャート | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f8fafc;margin:0;color:#0f172a;line-height:1.5}
header{background:#1f2937;color:#fff;padding:16px 24px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px}
header h1{margin:0;font-size:18px}
header .view-switch{display:flex;gap:6px}
header .view-switch a{padding:6px 14px;background:rgba(255,255,255,.1);color:#fff;
  text-decoration:none;border-radius:6px;font-size:12px;font-weight:600;
  border:1px solid rgba(255,255,255,.2)}
header .view-switch a:hover{background:rgba(255,255,255,.2);text-decoration:none;color:#fff}
header .view-switch a.active{background:#fff;color:#1f2937;border-color:#fff}
main{max-width:1400px;margin:20px auto;padding:0 16px 60px}

/* コントロール */
.controls{background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:14px 18px;
  margin-bottom:16px;display:flex;flex-wrap:wrap;gap:10px;align-items:center}
.controls .group{display:flex;align-items:center;gap:6px;font-size:13px}
.controls input[type=date],.controls select{padding:7px 10px;border:1px solid #cbd5e1;
  border-radius:6px;font-size:13px;font-family:inherit}
.controls .nav-btn{padding:7px 14px;background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;
  border-radius:6px;font-size:12px;font-weight:600;text-decoration:none;cursor:pointer;font-family:inherit}
.controls .nav-btn:hover{background:#e2e8f0;text-decoration:none;color:#1f2937}
.controls .nav-btn.today{background:#2563EB;color:#fff;border-color:#2563EB}
.controls .nav-btn.today:hover{background:#1d4ed8;color:#fff}
.controls form{display:flex;gap:8px;align-items:center}
.controls .summary{margin-left:auto;font-size:12px;color:#64748b}
.controls .summary strong{color:#0f172a}

/* 凡例 */
.legend{display:flex;gap:12px;margin-bottom:14px;flex-wrap:wrap;font-size:12px;color:#475569}
.legend .swatch{display:inline-flex;align-items:center;gap:5px}
.legend .dot{display:inline-block;width:12px;height:12px;border-radius:3px}

/* ガント本体 */
.gantt-wrap{background:#fff;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;
  box-shadow:0 2px 6px rgba(0,0,0,.04)}
.gantt-scroll{overflow-x:auto}
.gantt{display:grid;
  grid-template-columns: 280px repeat(<?= $days ?>, minmax(34px, 1fr));
  min-width:<?= 280 + $days * 34 ?>px}

/* ヘッダ(2段) */
.gh-month, .gh-day, .gh-name{position:sticky;top:0;background:#f9fafb;
  border-bottom:1px solid #e2e8f0;z-index:5;font-size:11px;color:#475569;
  display:flex;align-items:center;justify-content:center;font-weight:700}
.gh-month{padding:6px 4px;border-right:1px solid #e2e8f0;background:#eff6ff;color:#1e40af}
.gh-name {padding:8px 12px;justify-content:flex-start;background:#fafbfc;
  border-right:2px solid #cbd5e1;font-size:12px;font-weight:800;color:#1f2937;
  position:sticky;left:0;z-index:6}
.gh-day{padding:4px 2px;border-right:1px solid #f1f5f9;flex-direction:column;
  font-size:10px;line-height:1.2}
.gh-day .dow{font-size:9px;color:#94a3b8;font-weight:600}
.gh-day.weekend{background:#fef2f2}
.gh-day.weekend .dow{color:#dc2626}
.gh-day.sunday {background:#fee2e2}
.gh-day.saturday{background:#dbeafe}
.gh-day.saturday .dow{color:#2563eb}
.gh-day.today{background:#fbbf24;color:#fff;font-weight:800}
.gh-day.today .dow{color:rgba(255,255,255,.85)}

/* 行 */
.row-name{padding:10px 12px;background:#fff;border-right:2px solid #e2e8f0;
  border-bottom:1px solid #f1f5f9;font-size:12px;display:flex;flex-direction:column;gap:2px;
  position:sticky;left:0;z-index:4;cursor:pointer;text-decoration:none;color:#0f172a}
.row-name:hover{background:#f9fafb;text-decoration:none;color:#0f172a}
.row-name .no{font-family:'SF Mono',Consolas,monospace;font-size:10px;color:#64748b;font-weight:700}
.row-name .cust{font-weight:700;color:#0f172a;
  overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.row-name .site{font-size:10px;color:#94a3b8;
  overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.row-cell{border-right:1px solid #f8fafc;border-bottom:1px solid #f1f5f9;background:#fff;
  position:relative;min-height:48px}
.row-cell.weekend{background:#fef2f2}
.row-cell.sunday {background:#fee2e2}
.row-cell.saturday{background:#dbeafe;opacity:.6}
.row-cell.today  {background:rgba(251,191,36,.18)}

/* バー */
.bar{position:absolute;top:8px;height:32px;border-radius:6px;display:flex;align-items:center;
  padding:0 10px;font-size:11px;font-weight:700;white-space:nowrap;overflow:hidden;
  text-overflow:ellipsis;cursor:pointer;text-decoration:none;
  box-shadow:0 1px 3px rgba(0,0,0,.12), inset 0 1px 0 rgba(255,255,255,.3);
  transition:transform .12s, box-shadow .12s;z-index:2}
.bar:hover{transform:translateY(-1px) scale(1.02);box-shadow:0 4px 10px rgba(0,0,0,.2);
  z-index:3;text-decoration:none}
.bar .bar-no{font-family:'SF Mono',Consolas,monospace;font-size:10px;opacity:.85}

/* 今日の縦線 */
.today-line{position:absolute;top:0;bottom:0;width:2px;background:#dc2626;z-index:1;
  pointer-events:none;box-shadow:0 0 4px rgba(220,38,38,.5)}
.today-line::after{content:"今日";position:absolute;top:6px;left:6px;background:#dc2626;color:#fff;
  font-size:9px;font-weight:800;padding:1px 6px;border-radius:3px;white-space:nowrap}

/* 空状態 */
.empty-row{grid-column:1 / -1;padding:60px;text-align:center;color:#94a3b8;font-size:13px;background:#fff}

@media(max-width:780px){
  .gh-name, .row-name{padding:8px 10px;font-size:11px}
}
</style>
</head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header>
  <h1>📊 予約ガントチャート</h1>
  <div class="view-switch">
    <a href="/admin/reservations">📋 一覧表示</a>
    <a href="/admin/reservations/gantt" class="active">📊 ガント</a>
  </div>
</header>

<main>
  <!-- コントロール -->
  <form class="controls" method="GET" action="/admin/reservations/gantt">
    <div class="group">
      <label>📅 開始日</label>
      <input type="date" name="from" value="<?= e($rangeFrom->format('Y-m-d')) ?>">
    </div>
    <div class="group">
      <label>表示日数</label>
      <select name="days">
        <?php foreach ([14,30,45,60,90,120,180] as $d): ?>
          <option value="<?= $d ?>" <?= $d === $days ? 'selected' : '' ?>><?= $d ?>日</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="group">
      <label>ステータス</label>
      <select name="status">
        <option value="active"   <?= $statusFilter === 'active'   ? 'selected' : '' ?>>進行中(申請+承認+貸出)</option>
        <option value="all"      <?= $statusFilter === 'all'      ? 'selected' : '' ?>>全て</option>
        <option value="pending"  <?= $statusFilter === 'pending'  ? 'selected' : '' ?>>申請中のみ</option>
        <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>承認済のみ</option>
        <option value="lending"  <?= $statusFilter === 'lending'  ? 'selected' : '' ?>>貸出中のみ</option>
        <option value="returned" <?= $statusFilter === 'returned' ? 'selected' : '' ?>>返却済のみ</option>
      </select>
    </div>
    <button type="submit" class="nav-btn" style="background:#1f2937;color:#fff;border-color:#1f2937;">適用</button>

    <a class="nav-btn" href="<?= e($buildUrl(['from' => $rangeFrom->modify('-' . $days . ' days')->format('Y-m-d')])) ?>">← 前へ</a>
    <a class="nav-btn today" href="<?= e($buildUrl(['from' => $today->modify('-7 days')->format('Y-m-d')])) ?>">📅 今日に戻る</a>
    <a class="nav-btn" href="<?= e($buildUrl(['from' => $rangeFrom->modify('+' . $days . ' days')->format('Y-m-d')])) ?>">次へ →</a>

    <div class="summary">
      表示: <strong><?= e($rangeFrom->format('Y-m-d')) ?> 〜 <?= e($rangeTo->format('Y-m-d')) ?></strong>
      / 該当: <strong><?= count($reservations) ?></strong> 件
    </div>
  </form>

  <!-- 凡例 -->
  <div class="legend">
    <span class="swatch"><span class="dot" style="background:#f59e0b;"></span>申請中</span>
    <span class="swatch"><span class="dot" style="background:#22c55e;"></span>承認済</span>
    <span class="swatch"><span class="dot" style="background:#3b82f6;"></span>貸出中</span>
    <span class="swatch"><span class="dot" style="background:#94a3b8;"></span>返却済</span>
    <span class="swatch"><span class="dot" style="background:#dc2626;"></span>却下</span>
    <span class="swatch"><span class="dot" style="background:#9ca3af;"></span>取消</span>
    <span class="swatch" style="margin-left:auto;color:#dc2626;font-weight:700;">─ 今日</span>
  </div>

  <!-- ガント本体 -->
  <div class="gantt-wrap">
    <div class="gantt-scroll">
      <div class="gantt">

        <!-- ヘッダ1段目: 月 -->
        <div class="gh-name" style="grid-row:1;">案件</div>
        <?php $colCursor = 2; foreach ($monthSpans as $m): ?>
          <div class="gh-month" style="grid-column: <?= $colCursor ?> / span <?= $m['span'] ?>; grid-row:1;">
            <?= e($m['label']) ?>
          </div>
          <?php $colCursor += $m['span']; endforeach; ?>

        <!-- ヘッダ2段目: 日付 -->
        <div class="gh-name" style="grid-row:2;">　</div>
        <?php foreach ($daysList as $i => $d):
          $dow = (int) $d->format('w');  // 0=Sun, 6=Sat
          $isToday = $d->format('Y-m-d') === $today->format('Y-m-d');
          $cls = 'gh-day';
          if ($isToday) $cls .= ' today';
          elseif ($dow === 0) $cls .= ' sunday weekend';
          elseif ($dow === 6) $cls .= ' saturday weekend';
        ?>
          <div class="<?= $cls ?>" style="grid-column:<?= $i+2 ?>;grid-row:2;">
            <span><?= e($d->format('j')) ?></span>
            <span class="dow"><?= ['日','月','火','水','木','金','土'][$dow] ?></span>
          </div>
        <?php endforeach; ?>

        <!-- データ行 -->
        <?php if (empty($reservations)): ?>
          <div class="empty-row">該当する予約はありません。期間や条件を変えてみてください。</div>
        <?php else: foreach ($reservations as $rIdx => $r):
          $sc = $statusColors[$r['status']] ?? ['#94a3b8','#f1f5f9','#475569','?'];
          [$color, $bg, $textColor, $label] = $sc;
          $startCol = $indexOf((string)$r['start_date']);
          $endCol   = $indexOf((string)$r['end_date']);
          $span     = max(1, $endCol - $startCol + 1);
          // クランプ表示用に実際の開始/終了が範囲外かチェック
          $clipStart = ((string)$r['start_date'] < $rangeFrom->format('Y-m-d'));
          $clipEnd   = ((string)$r['end_date']   > $rangeTo->format('Y-m-d'));
          $rowNum = $rIdx + 3;  // ヘッダ2行 + 1
        ?>
          <a class="row-name" href="/admin/reservations/<?= (int)$r['id'] ?>"
             style="grid-row:<?= $rowNum ?>;">
            <span class="no"><?= e($r['reservation_no']) ?></span>
            <span class="cust"><?= e($r['company_name']) ?></span>
            <span class="site"><?= e($r['site_name'] ?? '—') ?></span>
          </a>
          <?php
          // 各日のセル背景(weekend/today 着色)
          foreach ($daysList as $i => $d):
            $dow = (int) $d->format('w');
            $isToday = $d->format('Y-m-d') === $today->format('Y-m-d');
            $cellCls = 'row-cell';
            if ($isToday) $cellCls .= ' today';
            elseif ($dow === 0) $cellCls .= ' sunday weekend';
            elseif ($dow === 6) $cellCls .= ' saturday weekend';
          ?>
            <div class="<?= $cellCls ?>" style="grid-column:<?= $i+2 ?>;grid-row:<?= $rowNum ?>;">
              <?php if ($i+2 === $startCol): /* 開始セルにバーを配置 */ ?>
                <a class="bar" href="/admin/reservations/<?= (int)$r['id'] ?>"
                   title="<?= e($r['reservation_no'].' '.$r['company_name'].' / '.$r['start_date'].'〜'.$r['end_date'].' / '.$label) ?>"
                   style="background:<?= e($color) ?>;color:#fff;
                          left:<?= $clipStart ? '0' : '4px' ?>;
                          right:<?= $clipEnd ? '0' : 'auto' ?>;
                          width:calc(<?= $span ?> * 100% - <?= ($clipStart || $clipEnd) ? '0px' : '8px' ?>);">
                  <?php if ($clipStart): ?>← <?php endif; ?>
                  <span class="bar-no"><?= e($r['reservation_no']) ?></span>
                  <?php if (mb_strlen($r['company_name']) <= 12 || $span >= 5): ?>
                    &nbsp;<?= e(mb_strimwidth($r['company_name'], 0, 18, '…')) ?>
                  <?php endif; ?>
                  <?php if ($clipEnd): ?> →<?php endif; ?>
                </a>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php endforeach; endif; ?>

      </div>
    </div>
  </div>

  <p style="margin-top:14px;font-size:12px;color:#64748b;">
    💡 バー = 予約期間 / クリックで詳細へ / 横スクロール可 / 期間外まで延びる予約は ←/→ で示されます
  </p>
</main>
</body></html>
