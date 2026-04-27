<?php
/** Admin 部材ごとの「現在貸出中」一覧 */
declare(strict_types=1);
/** @var array $material */
/** @var array $lendings */
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>「<?= e($material['name']) ?>」 貸出先一覧 | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#1f2937;color:#fff;padding:16px 24px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px}
header h1{margin:0;font-size:18px}
.back-btn{background:rgba(255,255,255,.15);color:#fff;padding:8px 14px;border-radius:8px;
  text-decoration:none;font-size:13px;border:1px solid rgba(255,255,255,.3)}
.back-btn:hover{background:rgba(255,255,255,.25);text-decoration:none;color:#fff}
main{max-width:1100px;margin:24px auto;padding:0 16px}
.material-card{background:#fff;padding:18px 22px;border-radius:10px;
  box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px;display:flex;gap:16px;align-items:center}
.material-card .thumb{width:64px;height:64px;border-radius:8px;object-fit:cover;background:#f1f5f9;
  display:flex;align-items:center;justify-content:center;color:#cbd5e1;font-size:28px}
.material-card .name{font-size:18px;font-weight:800;margin:0}
.material-card .code{font-family:'SF Mono',Consolas,monospace;font-size:12px;color:#64748b}
.material-card .stats{margin-left:auto;display:flex;gap:18px}
.material-card .stat .lbl{font-size:11px;color:#64748b;font-weight:700}
.material-card .stat .num{font-size:20px;font-weight:800}
.material-card .stat.lent .num{color:#991b1b}
.material-card .stat.tot .num{color:#1e3a8a}

.panel{background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);overflow:hidden}
table{width:100%;border-collapse:collapse;font-size:14px}
th,td{padding:12px;text-align:left;border-bottom:1px solid #f1f5f9;vertical-align:middle}
th{background:#f9fafb;color:#475569;font-weight:700;font-size:12px}
.num,th.num{text-align:right;font-variant-numeric:tabular-nums}
tr:hover td{background:#f9fafb}
a{color:#2563EB;text-decoration:none;font-weight:700}
a:hover{text-decoration:underline}
.empty{padding:60px;text-align:center;color:#9ca3af}
.overdue{color:#DC2626;font-weight:700;background:#fee2e2;padding:2px 8px;border-radius:4px;font-size:11px}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header>
  <h1>🚛 「<?= e($material['name']) ?>」 現在貸出中一覧</h1>
  <a class="back-btn" href="/admin/inventory">← 在庫一覧へ戻る</a>
</header>
<main>
  <div class="material-card">
    <?php if (!empty($material['image_path'])): ?>
      <img class="thumb" src="<?= e($material['image_path']) ?>" alt="">
    <?php else: ?>
      <div class="thumb">📦</div>
    <?php endif; ?>
    <div>
      <p class="name"><?= e($material['name']) ?></p>
      <p class="code"><?= e($material['code'] ?? '') ?> / <?= e($material['category'] ?? '—') ?></p>
    </div>
    <div class="stats">
      <div class="stat tot"><div class="lbl">総在庫</div><div class="num"><?= number_format((int)$material['total_stock']) ?></div></div>
      <div class="stat lent"><div class="lbl">貸出中</div><div class="num"><?= array_sum(array_column($lendings, 'quantity')) ?></div></div>
    </div>
  </div>

  <div class="panel">
    <?php if (empty($lendings)): ?>
      <div class="empty">現在この部材を貸し出している予約はありません。</div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>貸出番号</th>
          <th>顧客</th>
          <th>現場</th>
          <th class="num">数量</th>
          <th>貸出開始(実)</th>
          <th>返却予定日</th>
          <th>予約番号</th>
        </tr>
      </thead>
      <tbody>
      <?php $today = date('Y-m-d');
      foreach ($lendings as $l):
        $isOverdue = $l['end_date'] < $today;
      ?>
        <tr>
          <td><strong><?= e($l['lending_no']) ?></strong></td>
          <td><?= e($l['customer_name']) ?></td>
          <td><?= e($l['site_name'] ?? '—') ?></td>
          <td class="num"><strong style="color:#991b1b;"><?= number_format((int)$l['quantity']) ?></strong> <span style="color:#94a3b8;font-size:11px;"><?= e($material['unit'] ?? '') ?></span></td>
          <td><?= e(substr((string)$l['lent_at'], 0, 16)) ?></td>
          <td>
            <?= e($l['end_date']) ?>
            <?php if ($isOverdue): ?><span class="overdue">⚠ 期限超過</span><?php endif; ?>
          </td>
          <td><a href="/admin/reservations/<?= (int)$l['reservation_id'] ?>"><?= e($l['reservation_no']) ?> →</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</main>
</body></html>
