<?php
/** Admin 発注一覧(発注専用画面) */
declare(strict_types=1);
/** @var array $orderedRecords  発注済(入荷待ち) */
/** @var array $counts */
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>発注 | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#1f2937;color:#fff;padding:18px 24px}
header h1{margin:0;font-size:20px}
header .sub{font-size:12px;opacity:.7;margin-top:2px}
main{max-width:1200px;margin:24px auto;padding:0 16px}

/* 大きな新規発注ボタン */
.cta{background:linear-gradient(135deg,#2563EB 0%,#1d4ed8 100%);
  color:#fff;padding:28px 32px;border-radius:14px;margin-bottom:20px;
  display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;
  box-shadow:0 8px 24px rgba(37,99,235,.3)}
.cta .text h2{margin:0;font-size:22px}
.cta .text p{margin:4px 0 0;font-size:14px;opacity:.85}
.cta .btn-new{
  display:inline-block;padding:18px 36px;background:#fff;color:#1d4ed8;
  border-radius:10px;font-size:18px;font-weight:800;text-decoration:none;
  box-shadow:0 4px 12px rgba(0,0,0,.15);transition:transform .12s}
.cta .btn-new:hover{transform:translateY(-2px);text-decoration:none;color:#1d4ed8}

.section{background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);
  overflow:hidden;margin-bottom:18px}
.section h3{margin:0;padding:14px 18px;font-size:15px;border-bottom:1px solid #e5e7eb;
  background:#f9fafb;display:flex;align-items:center;gap:8px}
.section h3 .count{margin-left:auto;background:#fef3c7;color:#92400e;padding:3px 10px;
  border-radius:999px;font-size:12px;font-weight:700}
.section.received h3{background:#f0fdf4;border-bottom-color:#dcfce7}
.section.received h3 .count{background:#dcfce7;color:#166534}

table{width:100%;border-collapse:collapse;font-size:13px}
th,td{padding:10px 12px;text-align:left;border-bottom:1px solid #f1f5f9;vertical-align:middle}
th{background:#fff;color:#475569;font-weight:700;font-size:12px}
.num,th.num{text-align:right;font-variant-numeric:tabular-nums}
tr:hover td{background:#f9fafb}
.empty{padding:50px;text-align:center;color:#9ca3af;font-size:13px}
a.detail{color:#2563EB;text-decoration:none;font-weight:700}
a.detail:hover{text-decoration:underline}

.flow{background:#eff6ff;border-left:4px solid #2563EB;padding:12px 16px;
  border-radius:6px;margin-top:18px;font-size:13px;color:#1e3a8a;line-height:1.7}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header>
  <h1>📝 発注</h1>
  <div class="sub">仕入先への新規発注 / 発注済(入荷待ち)案件の確認</div>
</header>
<main>

  <!-- 大きな CTA -->
  <div class="cta">
    <div class="text">
      <h2>📝 新しい発注を作成</h2>
      <p>仕入先と部材を選択して発注を登録します。登録後、仕入先ポータルに即時反映されます。</p>
    </div>
    <a class="btn-new" href="/admin/inbound/create">＋ 新規発注を作成 →</a>
  </div>

  <!-- 発注済(入荷待ち)案件 -->
  <section class="section">
    <h3>⏳ 発注済(入荷待ち)
      <span class="count"><?= (int)($counts['ordered'] ?? 0) ?> 件</span>
    </h3>
    <?php if (empty($orderedRecords)): ?>
      <div class="empty">入荷待ちの発注はありません。<br>上の「＋ 新規発注を作成」から登録してください。</div>
    <?php else: ?>
    <table>
      <thead><tr>
        <th>発注番号</th><th>発注日</th><th>入荷予定日</th><th>仕入先</th>
        <th class="num">部材種類</th>
        <th class="num">合計数量</th>
        <th class="num">合計金額(税抜)</th><th></th>
      </tr></thead>
      <tbody>
      <?php $today = date('Y-m-d');
      foreach ($orderedRecords as $r):
        $expected = $r['expected_arrival'] ?? null;
        $isLate = $expected !== null && $expected < $today;
      ?>
        <tr>
          <td><strong><?= e($r['inbound_no']) ?></strong></td>
          <td><?= e(date('Y-m-d', strtotime((string)$r['received_at']))) ?></td>
          <td>
            <?= e($expected ?? '—') ?>
            <?php if ($isLate): ?>
              <span style="background:#fee2e2;color:#991b1b;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:700;margin-left:4px;">⚠ 予定超過</span>
            <?php endif; ?>
          </td>
          <td><?= e($r['supplier_name'] ?? '—') ?></td>
          <td class="num"><?= (int)$r['item_count'] ?> 種</td>
          <td class="num"><strong><?= number_format((int)($r['total_quantity'] ?? 0)) ?></strong> <span style="color:#94a3b8;font-size:11px;">点</span></td>
          <td class="num"><strong>¥<?= number_format((int)$r['total_amount']) ?></strong></td>
          <td><a class="detail" href="/admin/inbound/<?= (int)$r['id'] ?>">詳細 →</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </section>

  <div class="flow">
    💡 発注後は仕入先がポータルで受注内容を確認します。商品到着後の入荷確認は
    <a href="/admin/inbound" style="color:#2563EB;font-weight:700;">📥 入荷</a> 画面で行ってください。
  </div>

</main>
</body></html>
