<?php
/** Admin 入荷一覧(発注 → 入荷確認 の2段階管理) */
declare(strict_types=1);
/** @var array  $records */
/** @var array  $counts        ['ordered'=>n,'received'=>n,'cancelled'=>n] */
/** @var string $statusFilter */
/** @var string|null $success */
/** @var string|null $error */

$statusLabel = [
    'ordered'   => ['発注済(入荷待ち)', '#fef3c7', '#92400e'],
    'received'  => ['入荷確認済',         '#dcfce7', '#166534'],
    'cancelled' => ['取消',               '#e5e7eb', '#6b7280'],
];
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>入荷管理 | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#1f2937;color:#fff;padding:16px 24px;display:flex;justify-content:space-between;align-items:center}
header h1{margin:0;font-size:18px}
main{max-width:1200px;margin:24px auto;padding:0 16px}
.success{background:#dcfce7;color:#166534;padding:12px;border-radius:6px;margin-bottom:16px;border-left:4px solid #16a34a}
.error{background:#fef2f2;color:#DC2626;padding:12px;border-radius:6px;margin-bottom:16px;border-left:4px solid #DC2626}
.toolbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;gap:8px;flex-wrap:wrap}
.btn-primary{padding:10px 20px;background:#16A34A;color:#fff;border:0;border-radius:8px;font-weight:600;text-decoration:none;font-size:14px;display:inline-block}

.filter-chips{display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap}
.filter-chips a{
    padding:10px 18px;border-radius:999px;text-decoration:none;
    font-size:14px;font-weight:700;background:#fff;border:2px solid #e2e8f0;color:#475569;
}
.filter-chips a.active{background:#1f2937;color:#fff;border-color:#1f2937}
.filter-chips a .badge{background:rgba(0,0,0,.06);padding:1px 8px;border-radius:999px;font-size:12px;margin-left:5px}
.filter-chips a.active .badge{background:rgba(255,255,255,.25);color:#fff}

.card{background:#fff;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05);overflow:hidden}
table{width:100%;border-collapse:collapse;font-size:14px}
th,td{padding:10px 12px;text-align:left;border-bottom:1px solid #e5e7eb}
th{background:#f9fafb;font-weight:600;font-size:13px;color:#374151}
.num,th.num{text-align:right;font-variant-numeric:tabular-nums}
.empty{text-align:center;color:#6b7280;padding:60px 0}
.detail{color:#2563EB;text-decoration:none;font-weight:600}
.status-badge{display:inline-block;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;white-space:nowrap}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header><h1>📥 入荷確認・履歴 <span style="font-size:12px;opacity:.7;margin-left:8px;">商品到着後の確認 → 在庫反映</span></h1></header>
<main>
  <?php if (!empty($success)): ?><div class="success">✓ <?= e($success) ?></div><?php endif; ?>
  <?php if (!empty($error)): ?><div class="error">⚠ <?= e($error) ?></div><?php endif; ?>

  <div style="background:#f0fdf4;border-left:4px solid #16a34a;padding:12px 16px;
              border-radius:6px;margin-bottom:14px;font-size:13px;color:#166534;">
    💡 この画面は <strong>商品到着後の入荷確認</strong> を行います。
    入荷確認すると <strong>在庫数に自動反映</strong> されます。
    <br>📝 新しい発注は <a href="/admin/orders" style="color:#0f766e;font-weight:700;">📝 発注</a> 画面から行ってください。
  </div>

  <div class="toolbar">
    <p style="margin:0;font-size:13px;color:#6b7280;">
      📌 表示中: <strong><?= count($records) ?></strong> 件
      / 全体: 発注済 <?= (int)($counts['ordered']??0) ?> · 入荷確認済 <?= (int)($counts['received']??0) ?> · 取消 <?= (int)($counts['cancelled']??0) ?>
    </p>
  </div>

  <div class="filter-chips">
    <a href="/admin/inbound"                  class="<?= $statusFilter === 'ordered' ? 'active' : '' ?>" style="<?= $statusFilter === 'ordered'   ? '' : 'border-color:#fbbf24;color:#92400e;' ?>">⏳ 入荷待ち(要確認)<span class="badge"><?= (int)($counts['ordered']??0) ?></span></a>
    <a href="/admin/inbound?status=received"  class="<?= $statusFilter === 'received'  ? 'active' : '' ?>" style="<?= $statusFilter === 'received'  ? '' : 'border-color:#86efac;color:#166534;' ?>">✓ 入荷確認済<span class="badge"><?= (int)($counts['received']??0) ?></span></a>
    <a href="/admin/inbound?status=cancelled" class="<?= $statusFilter === 'cancelled' ? 'active' : '' ?>">✗ 取消<span class="badge"><?= (int)($counts['cancelled']??0) ?></span></a>
    <a href="/admin/inbound?status=all"       class="<?= $statusFilter === '' ? 'active' : '' ?>">📋 すべて<span class="badge"><?= array_sum($counts) ?></span></a>
  </div>

  <div class="card">
    <?php if (empty($records)): ?>
      <p class="empty">該当する入荷記録はありません。<br>新規発注は「<a href="/admin/orders">📝 発注</a>」画面から行ってください。</p>
    <?php else: ?>
      <table>
        <thead><tr>
          <th>発注番号</th><th>状態</th><th>発注/予定日</th><th>仕入先</th>
          <th class="num">部材種類</th>
          <th class="num">合計数量</th>
          <th class="num">合計金額</th>
          <th>受領者</th><th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($records as $r):
          $st = $statusLabel[$r['status']] ?? ['?', '#e5e7eb', '#6b7280']; ?>
          <tr>
            <td><strong><?= e($r['inbound_no']) ?></strong></td>
            <td><span class="status-badge" style="background:<?= e($st[1]) ?>;color:<?= e($st[2]) ?>;"><?= e($st[0]) ?></span></td>
            <td><?= e(substr((string)$r['received_at'], 0, 10)) ?></td>
            <td><?= e($r['supplier_name'] ?? '—') ?></td>
            <td class="num"><?= (int)$r['item_count'] ?> 種</td>
            <td class="num"><strong><?= number_format((int)($r['total_quantity'] ?? 0)) ?></strong> <span style="color:#94a3b8;font-size:11px;">点</span></td>
            <td class="num">¥<?= number_format((int)$r['total_amount']) ?></td>
            <td><?= e($r['receiver_name'] ?? '—') ?></td>
            <td><a class="detail" href="/admin/inbound/<?= (int)$r['id'] ?>">詳細 →</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</main>
</body></html>
