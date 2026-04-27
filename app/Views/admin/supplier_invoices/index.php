<?php
/** Admin 仕入先請求書 一覧 */
declare(strict_types=1);
/** @var array  $invoices */
/** @var array  $counts */
/** @var array  $overdue */
/** @var string $statusFilter */
/** @var string|null $success */
/** @var string|null $error */

$lbl = [
    'issued'    => ['未払い',  '#fef3c7', '#92400e'],
    'paid'      => ['支払済',  '#dcfce7', '#166534'],
    'cancelled' => ['取消',    '#e5e7eb', '#6b7280'],
];
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>仕入先請求書 | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#1f2937;color:#fff;padding:16px 24px}
header h1{margin:0;font-size:18px}
main{max-width:1200px;margin:24px auto;padding:0 16px}
.success{background:#dcfce7;color:#166534;padding:12px;border-radius:6px;margin-bottom:16px;border-left:4px solid #16a34a}
.error{background:#fef2f2;color:#DC2626;padding:12px;border-radius:6px;margin-bottom:16px;border-left:4px solid #DC2626}
.toolbar{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:16px}
.btn-primary{padding:10px 20px;background:#16A34A;color:#fff;border:0;border-radius:8px;font-weight:700;text-decoration:none;font-size:14px}

/* 概要カード */
.summary{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:16px}
@media(max-width:720px){.summary{grid-template-columns:1fr}}
.s-card{background:#fff;padding:16px;border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,.06);border-left:4px solid #cbd5e1}
.s-card.unpaid{border-left-color:#f59e0b}
.s-card.paid{border-left-color:#10b981}
.s-card.overdue{border-left-color:#dc2626;background:#fef2f2}
.s-card .lbl{font-size:12px;color:#64748b;font-weight:700;letter-spacing:.05em}
.s-card .num{font-size:28px;font-weight:800;color:#0f172a;margin-top:4px}
.s-card .total{font-size:14px;color:#475569;margin-top:2px}

.filter-chips{display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap}
.filter-chips a{padding:10px 18px;border-radius:999px;text-decoration:none;font-size:14px;font-weight:700;background:#fff;border:2px solid #e2e8f0;color:#475569}
.filter-chips a.active{background:#1f2937;color:#fff;border-color:#1f2937}

.card{background:#fff;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05);overflow:hidden;margin-bottom:16px}
table{width:100%;border-collapse:collapse;font-size:14px}
th,td{padding:10px 12px;text-align:left;border-bottom:1px solid #e5e7eb}
th{background:#f9fafb;font-weight:600;font-size:13px;color:#374151}
.num,th.num{text-align:right;font-variant-numeric:tabular-nums}
.empty{text-align:center;color:#6b7280;padding:60px 0}
.detail{color:#2563EB;text-decoration:none;font-weight:600}
.status-badge{display:inline-block;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;white-space:nowrap}
.overdue-tag{background:#fee2e2;color:#991b1b;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:700;margin-left:6px}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header><h1>📃 仕入先請求書(受領+支払管理)</h1></header>
<main>
  <?php if (!empty($success)): ?><div class="success">✓ <?= e($success) ?></div><?php endif; ?>
  <?php if (!empty($error)): ?><div class="error">⚠ <?= e($error) ?></div><?php endif; ?>

  <!-- 業務フロー案内 -->
  <div style="background:#eff6ff;border-left:4px solid #2563EB;padding:12px 16px;
              border-radius:6px;margin-bottom:16px;font-size:13px;color:#1e3a8a;">
    💡 <strong>業務フロー</strong>:
    ① 自社で <a href="/admin/inbound/create" style="color:#2563EB;font-weight:700;">📥 部材を発注</a> →
    ② 仕入先がポータルで受注を確認・出荷 →
    ③ 商品到着後 <a href="/admin/inbound" style="color:#2563EB;font-weight:700;">📥 入荷確認</a>(在庫加算) →
    ④ <strong>仕入先がポータルで請求書を発行</strong> →
    ⑤ この画面で内容を確認し <strong>💴 支払処理</strong> を実施
  </div>

  <!-- 概要カード -->
  <div class="summary">
    <div class="s-card unpaid">
      <div class="lbl">未払い</div>
      <div class="num"><?= (int)$counts['issued']['count'] ?> 件</div>
      <div class="total">合計 ¥<?= number_format((int)$counts['issued']['total']) ?></div>
    </div>
    <div class="s-card paid">
      <div class="lbl">支払済</div>
      <div class="num"><?= (int)$counts['paid']['count'] ?> 件</div>
      <div class="total">合計 ¥<?= number_format((int)$counts['paid']['total']) ?></div>
    </div>
    <div class="s-card overdue">
      <div class="lbl">⚠ 支払期日超過</div>
      <div class="num"><?= count($overdue) ?> 件</div>
      <div class="total">早急に支払い処理してください</div>
    </div>
  </div>

  <div class="toolbar">
    <p style="margin:0;font-size:13px;color:#6b7280;">表示中: <strong><?= count($invoices) ?></strong> 件</p>
    <a href="/admin/inbound/create" class="btn-primary" style="background:#2563EB;">📥 仕入先に発注する</a>
  </div>

  <div class="filter-chips">
    <a href="/admin/supplier-invoices" class="<?= $statusFilter === '' ? 'active' : '' ?>">すべて</a>
    <a href="/admin/supplier-invoices?status=issued"    class="<?= $statusFilter === 'issued' ? 'active' : '' ?>" style="border-color:#fbbf24;color:#92400e;">⏳ 未払い</a>
    <a href="/admin/supplier-invoices?status=paid"      class="<?= $statusFilter === 'paid' ? 'active' : '' ?>" style="border-color:#86efac;color:#166534;">✓ 支払済</a>
    <a href="/admin/supplier-invoices?status=cancelled" class="<?= $statusFilter === 'cancelled' ? 'active' : '' ?>">✗ 取消</a>
  </div>

  <div class="card">
    <?php if (empty($invoices)): ?>
      <p class="empty">該当する請求書はありません。<br>
        仕入先がポータル(<code>/supplier/login</code>)で請求書を発行するとここに表示されます。
      </p>
    <?php else: ?>
      <table>
        <thead><tr>
          <th>請求書番号</th><th>仕入先</th><th>状態</th><th>発行日</th><th>支払期日</th><th>支払方法</th><th class="num">金額(税込)</th><th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($invoices as $inv):
          $st = $lbl[$inv['status']] ?? ['?','#e5e7eb','#6b7280'];
          $isOverdue = $inv['status']==='issued' && $inv['due_date'] <= $today; ?>
          <tr>
            <td><strong><?= e($inv['invoice_no'] ?? '(番号なし)') ?></strong></td>
            <td><?= e($inv['supplier_name']) ?>
              <?= ($inv['supplier_payment_method'] ?? '') === 'per_transaction'
                  ? '<span style="font-size:10px;color:#94a3b8;">[都度]</span>'
                  : '<span style="font-size:10px;color:#94a3b8;">[締め日]</span>' ?>
            </td>
            <td><span class="status-badge" style="background:<?= e($st[1]) ?>;color:<?= e($st[2]) ?>;"><?= e($st[0]) ?></span></td>
            <td><?= e($inv['issued_date']) ?></td>
            <td>
              <?= e($inv['due_date']) ?>
              <?php if ($isOverdue): ?><span class="overdue-tag">期日超過</span><?php endif; ?>
            </td>
            <td>
              <?php if ($inv['payment_method'] === 'per_transaction'): ?>都度払い
              <?php elseif ($inv['payment_method'] === 'closing_date'): ?>締め日払い
              <?php else: ?>—<?php endif; ?>
            </td>
            <td class="num"><strong>¥<?= number_format((int)$inv['total_amount']) ?></strong></td>
            <td><a class="detail" href="/admin/supplier-invoices/<?= (int)$inv['id'] ?>">詳細 →</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</main>
</body></html>
