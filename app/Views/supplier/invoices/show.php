<?php
/** Supplier 請求書詳細(閲覧専用) */
declare(strict_types=1);
/** @var array $invoice */
/** @var array $items */
/** @var string|null $success */
/** @var string|null $error */
$lbl = [
    'issued'    => ['入金待ち',  '#fef3c7', '#92400e'],
    'paid'      => ['入金済',    '#dcfce7', '#166534'],
    'cancelled' => ['取消',      '#e5e7eb', '#6b7280'],
];
$st = $lbl[$invoice['status']];
$today = date('Y-m-d');
$isOverdue = $invoice['status'] === 'issued' && $invoice['due_date'] <= $today;
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>請求書詳細 | 仕入先ポータル</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f0fdfa;margin:0;color:#1f2937}
header{background:#0f766e;color:#fff;padding:16px 24px}
header h1{margin:0;font-size:18px}
main{max-width:1000px;margin:24px auto;padding:0 16px}
.success{background:#dcfce7;color:#166534;padding:12px;border-radius:6px;margin-bottom:14px;
  border-left:4px solid #16a34a}
.error{background:#fef2f2;color:#DC2626;padding:12px;border-radius:6px;margin-bottom:14px;
  border-left:4px solid #DC2626}
.banner{background:<?= e($st[1]) ?>;color:<?= e($st[2]) ?>;padding:18px 24px;border-radius:12px;
  margin-bottom:16px;display:flex;justify-content:space-between;align-items:center;
  gap:14px;flex-wrap:wrap}
.banner .label{font-size:12px;font-weight:700;letter-spacing:.05em;opacity:.85}
.banner .status{font-size:22px;font-weight:800;margin-top:2px}
.card{background:#fff;padding:20px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px}
h2{margin:0 0 12px;font-size:16px;color:#0f766e}
.kv{display:grid;grid-template-columns:160px 1fr;gap:8px 16px;font-size:14px}
.kv dt{color:#6b7280}
.kv dd{margin:0}
table{width:100%;border-collapse:collapse;font-size:14px}
th,td{padding:10px;text-align:left;border-bottom:1px solid #e5e7eb}
th{background:#f0fdfa;font-weight:700;color:#0f766e;font-size:13px}
.num,th.num{text-align:right;font-variant-numeric:tabular-nums}
.totals{display:flex;justify-content:flex-end;align-items:center;gap:14px;padding:14px;
  background:#f0fdfa;border-radius:8px;margin-top:14px}
.totals .total{font-size:24px;font-weight:800;color:#0f766e}
.overdue-tag{background:#fee2e2;color:#991b1b;padding:3px 10px;border-radius:4px;
  font-size:12px;font-weight:700;margin-left:6px}
.note{background:#f9fafb;border-left:4px solid #0f766e;padding:10px 14px;
  border-radius:6px;font-size:13px;color:#374151}
.back-btn{background:#fff;color:#0f766e;border:1px solid #0f766e;padding:12px 22px;
  border-radius:10px;font-weight:600;font-size:14px;text-decoration:none;display:inline-block}
.back-btn:hover{background:#f0fdfa;text-decoration:none}
</style></head><body>
<?php require APP_PATH . '/Views/partials/supplier_toolbar.php'; ?>
<header><h1>📃 請求書詳細</h1></header>
<main>
  <?php if (!empty($success)): ?><div class="success">✓ <?= e($success) ?></div><?php endif; ?>
  <?php if (!empty($error)): ?><div class="error">⚠ <?= e($error) ?></div><?php endif; ?>

  <div class="banner">
    <div>
      <div class="label">入金状況(先方処理)</div>
      <div class="status"><?= e($st[0]) ?>
        <?php if ($isOverdue): ?><span class="overdue-tag">⚠ 期日超過</span><?php endif; ?>
      </div>
    </div>
    <?php if ($invoice['status'] === 'paid'): ?>
      <div style="font-size:13px;text-align:right;">
        入金日: <strong><?= e($invoice['paid_at'] ?? '—') ?></strong><br>
        入金方法: <strong><?= ($invoice['payment_method'] ?? '') === 'per_transaction' ? '都度振込' : '締め日まとめ振込' ?></strong>
      </div>
    <?php endif; ?>
    <a href="/supplier/invoices" class="back-btn">← 一覧に戻る</a>
  </div>

  <div class="card">
    <h2>請求書情報</h2>
    <dl class="kv">
      <dt>御社の請求書番号</dt><dd><?= e($invoice['invoice_no'] ?? '(なし)') ?></dd>
      <dt>発行日</dt><dd><?= e($invoice['issued_date']) ?></dd>
      <dt>入金期日</dt><dd><strong><?= e($invoice['due_date']) ?></strong>
        <?php if ($isOverdue): ?><span class="overdue-tag">期日超過</span><?php endif; ?>
      </dd>
      <dt>備考</dt><dd><?= nl2br(e((string)($invoice['note'] ?? '—'))) ?></dd>
    </dl>
  </div>

  <div class="card">
    <h2>明細(<?= count($items) ?>件)</h2>
    <table>
      <thead><tr><th>品目</th><th class="num">数量</th><th class="num">単価</th><th class="num">小計</th></tr></thead>
      <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><?= e($it['description']) ?>
            <?php if (!empty($it['inbound_record_id'])): ?>
              <br><small style="color:#94a3b8;">↳ 関連受注:
                <a href="/supplier/orders/<?= (int)$it['inbound_record_id'] ?>" style="color:#0f766e;">
                  #<?= (int)$it['inbound_record_id'] ?>
                </a></small>
            <?php endif; ?>
          </td>
          <td class="num"><?= (int)$it['quantity'] ?></td>
          <td class="num">¥<?= number_format((int)$it['unit_price']) ?></td>
          <td class="num"><strong>¥<?= number_format((int)$it['amount']) ?></strong></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div class="totals">
      <span>小計: <strong>¥<?= number_format((int)$invoice['subtotal']) ?></strong></span>
      <span>消費税(<?= e((string)$invoice['tax_rate']) ?>%): <strong>¥<?= number_format((int)$invoice['tax_amount']) ?></strong></span>
      <span>合計(税込): <span class="total">¥<?= number_format((int)$invoice['total_amount']) ?></span></span>
    </div>
  </div>

  <div class="card">
    <div class="note">
      <strong>📋 ご案内:</strong> 取消・入金処理は先方(お取引先様)側で行われます。お問合せは先方ご担当者までご連絡ください。
    </div>
  </div>
</main>
</body></html>
