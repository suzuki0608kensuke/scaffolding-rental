<?php
/** Admin 仕入先請求書 詳細 + 支払処理 */
declare(strict_types=1);
/** @var array $invoice */
/** @var array $items */
/** @var string|null $success */
/** @var string|null $error */

$lbl = [
    'issued'    => ['未払い',  '#fef3c7', '#92400e'],
    'paid'      => ['支払済',  '#dcfce7', '#166534'],
    'cancelled' => ['取消',    '#e5e7eb', '#6b7280'],
];
$st = $lbl[$invoice['status']];
$today = date('Y-m-d');
$isOverdue = $invoice['status'] === 'issued' && $invoice['due_date'] <= $today;
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>請求書詳細 | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#1f2937;color:#fff;padding:16px 24px}
header h1{margin:0;font-size:18px}
main{max-width:1000px;margin:24px auto;padding:0 16px}
.success{background:#dcfce7;color:#166534;padding:12px;border-radius:6px;margin-bottom:16px;border-left:4px solid #16a34a}
.error{background:#fef2f2;color:#DC2626;padding:12px;border-radius:6px;margin-bottom:16px;border-left:4px solid #DC2626}
.banner{background:<?= e($st[1]) ?>;color:<?= e($st[2]) ?>;padding:18px 24px;border-radius:12px;margin-bottom:16px;display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap}
.banner .label{font-size:12px;font-weight:700;letter-spacing:.05em;opacity:.8}
.banner .status{font-size:22px;font-weight:800;margin-top:2px}
.card{background:#fff;padding:20px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px}
h2{margin:0 0 12px;font-size:16px}
.kv{display:grid;grid-template-columns:160px 1fr;gap:8px 16px;font-size:14px}
.kv dt{color:#6b7280}
.kv dd{margin:0}
table{width:100%;border-collapse:collapse;font-size:14px}
th,td{padding:10px;text-align:left;border-bottom:1px solid #e5e7eb}
th{background:#f9fafb;font-weight:600;font-size:13px}
.num,th.num{text-align:right;font-variant-numeric:tabular-nums}
.totals{display:flex;justify-content:flex-end;align-items:center;gap:14px;padding:14px;background:#f9fafb;border-radius:8px;margin-top:14px}
.totals .total{font-size:24px;font-weight:800;color:#16a34a}
.pay-form{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.pay-form select{padding:10px;border-radius:6px;border:1px solid #d1d5db;font-size:14px;background:#fff;color:#0f172a;font-weight:600}
.pay-form button{background:#16A34A;color:#fff;border:0;padding:14px 28px;border-radius:10px;font-weight:700;font-size:15px;cursor:pointer;box-shadow:0 4px 10px rgba(22,163,74,.3)}
.cancel-form button{background:#fff;color:#DC2626;border:1px solid #fca5a5;padding:14px 22px;border-radius:10px;font-weight:700;font-size:14px;cursor:pointer}
.overdue-tag{background:#fee2e2;color:#991b1b;padding:3px 10px;border-radius:4px;font-size:12px;font-weight:700;margin-left:6px}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header><h1>📃 仕入先請求書 詳細</h1></header>
<main>
  <?php if (!empty($success)): ?><div class="success">✓ <?= e($success) ?></div><?php endif; ?>
  <?php if (!empty($error)): ?><div class="error">⚠ <?= e($error) ?></div><?php endif; ?>

  <div class="banner">
    <div>
      <div class="label">現在の状態</div>
      <div class="status"><?= e($st[0]) ?>
        <?php if ($isOverdue): ?><span class="overdue-tag">⚠ 期日超過</span><?php endif; ?>
      </div>
    </div>
    <?php if ($invoice['status'] === 'issued'): ?>
      <button type="button" class="pay-form" onclick="cmOpen('si-pay-modal')"
              style="background:#16A34A;color:#fff;border:0;padding:14px 28px;border-radius:10px;font-weight:700;font-size:15px;cursor:pointer;box-shadow:0 4px 10px rgba(22,163,74,.3);font-family:inherit;">
        💴 支払い完了にする
      </button>
      <button type="button" class="cancel-form" onclick="cmOpen('si-cancel-modal')"
              style="background:#fff;color:#DC2626;border:1px solid #fca5a5;padding:14px 22px;border-radius:10px;font-weight:700;font-size:14px;cursor:pointer;font-family:inherit;">
        ✗ 請求書を取消
      </button>
    <?php elseif ($invoice['status'] === 'paid'): ?>
      <div style="font-size:13px;text-align:right;">
        支払日: <strong><?= e($invoice['paid_at'] ?? '—') ?></strong><br>
        支払者: <strong><?= e($invoice['paid_by_name'] ?? '—') ?></strong><br>
        支払方法: <strong><?= ($invoice['payment_method'] ?? '') === 'per_transaction' ? '都度払い' : '締め日払い' ?></strong>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>請求書情報</h2>
    <dl class="kv">
      <dt>仕入先</dt><dd><strong><?= e($invoice['supplier_name']) ?></strong></dd>
      <dt>仕入先側請求書番号</dt><dd><?= e($invoice['invoice_no'] ?? '(なし)') ?></dd>
      <dt>発行日</dt><dd><?= e($invoice['issued_date']) ?></dd>
      <dt>支払期日</dt><dd><strong><?= e($invoice['due_date']) ?></strong>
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
              <br><small style="color:#94a3b8;">↳ 関連入荷: <a href="/admin/inbound/<?= (int)$it['inbound_record_id'] ?>" style="color:#2563EB;">#<?= (int)$it['inbound_record_id'] ?></a></small>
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
</main>

<?php require APP_PATH . '/Views/partials/confirm_modal_styles.php'; ?>

<?php if ($invoice['status'] === 'issued'): ?>
<!-- ============ 支払完了モーダル ============ -->
<div id="si-pay-modal" class="cm-overlay">
  <div class="cm-modal">
    <div class="cm-header green"><span>💴</span><span>支払い完了として記録しますか?</span></div>
    <form method="POST" action="/admin/supplier-invoices/<?= (int)$invoice['id'] ?>/pay">
      <?= csrf_field() ?>
      <div class="cm-body">
        <div class="cm-summary">
          仕入先「<strong><?= e($invoice['supplier_name']) ?></strong>」への支払いを<strong>完了として記録</strong>します。
        </div>
        <div class="cm-info">
          <div class="cm-info-row">
            <span class="k">請求書番号</span>
            <span class="v"><?= e($invoice['invoice_no'] ?? '#'.$invoice['id']) ?></span>
          </div>
          <div class="cm-info-row">
            <span class="k">支払期日</span>
            <span class="v"><?= e($invoice['due_date']) ?></span>
          </div>
          <div class="cm-info-row">
            <span class="k">支払金額</span>
            <span class="v"><strong style="font-size:18px;color:#16a34a;">¥<?= number_format((int)$invoice['total_amount']) ?></strong>(税込)</span>
          </div>
        </div>
        <label class="cm-input-label">支払方法 <span style="color:#dc2626;">*</span></label>
        <select name="payment_method" required class="cm-input">
          <option value="per_transaction">都度払い(個別振込)</option>
          <option value="closing_date" <?= ($invoice['supplier_payment_method'] ?? '') === 'closing_date' ? 'selected' : '' ?>>締め日払い(月次まとめ)</option>
        </select>
        <div class="cm-warning warn" style="margin-top:12px;">
          ⚠ 実際にお振込み完了したことを確認してから記録してください。記録後は取り消せません。
        </div>
      </div>
      <div class="cm-footer">
        <button type="button" class="btn-cm-cancel" onclick="cmClose('si-pay-modal')">← キャンセル</button>
        <button type="submit" class="btn-cm success">💴 支払完了を記録</button>
      </div>
    </form>
  </div>
</div>

<!-- ============ 請求書取消モーダル ============ -->
<div id="si-cancel-modal" class="cm-overlay">
  <div class="cm-modal">
    <div class="cm-header red"><span>✗</span><span>請求書を取消しますか?</span></div>
    <form method="POST" action="/admin/supplier-invoices/<?= (int)$invoice['id'] ?>/cancel">
      <?= csrf_field() ?>
      <div class="cm-body">
        <div class="cm-summary">
          仕入先「<strong><?= e($invoice['supplier_name']) ?></strong>」からの請求書を<strong>取消</strong>します。
        </div>
        <div class="cm-info">
          <div class="cm-info-row">
            <span class="k">請求書番号</span>
            <span class="v"><?= e($invoice['invoice_no'] ?? '#'.$invoice['id']) ?></span>
          </div>
          <div class="cm-info-row">
            <span class="k">合計金額</span>
            <span class="v">¥<?= number_format((int)$invoice['total_amount']) ?></span>
          </div>
        </div>
        <div class="cm-warning danger">
          ⚠ 取消は<strong>元に戻せません</strong>。誤りがある場合は、仕入先へ連絡して新しい請求書を発行してもらってください。
        </div>
      </div>
      <div class="cm-footer">
        <button type="button" class="btn-cm-cancel" onclick="cmClose('si-cancel-modal')">← キャンセル</button>
        <button type="submit" class="btn-cm danger">✗ 請求書を取消する</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

</body></html>
