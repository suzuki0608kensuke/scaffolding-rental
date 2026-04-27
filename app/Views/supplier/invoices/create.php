<?php
/** Supplier 新規請求書作成 */
declare(strict_types=1);
/** @var array $supplier */
/** @var string $today */
/** @var array $prefillItems */
/** @var array|null $sourceOrder */
/** @var string|null $error */
/** @var array $old */

$payMethodLabel = ($supplier['payment_method'] ?? 'closing_date') === 'per_transaction'
    ? '都度払い(請求受領+7日)'
    : sprintf('締め日払い(%d日締め / %dヶ月後 %d日払い)',
        (int)($supplier['closing_day'] ?? 31),
        (int)($supplier['payment_offset_month'] ?? 1),
        (int)($supplier['payment_day'] ?? 31));
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>新規請求書作成 | 仕入先ポータル</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f0fdfa;margin:0;color:#1f2937}
header{background:#0f766e;color:#fff;padding:16px 24px}
header h1{margin:0;font-size:18px}
main{max-width:1100px;margin:24px auto;padding:0 16px}
.alert{background:#fef2f2;color:#DC2626;padding:10px;border-radius:6px;margin-bottom:16px}
.card{background:#fff;padding:20px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px}
h2{margin:0 0 12px;font-size:16px;color:#0f766e}
label{display:block;margin-bottom:14px;font-size:14px}
label>span.lbl{display:block;margin-bottom:4px;font-weight:600}
input,select,textarea{width:100%;padding:10px;border:1px solid #d1d5db;border-radius:6px;font-size:14px}
.row{display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px}
@media(max-width:680px){.row{grid-template-columns:1fr}}
table{width:100%;border-collapse:collapse;font-size:14px;margin-top:8px}
th,td{padding:8px;text-align:left;border-bottom:1px solid #e5e7eb;vertical-align:middle}
th{background:#f0fdfa;color:#0f766e;font-weight:700;font-size:13px}
.num,th.num{text-align:right;font-variant-numeric:tabular-nums}
input.qty,input.price{text-align:right}
.add-btn,.del-btn{padding:6px 10px;border-radius:6px;cursor:pointer;font-size:12px;border:0;font-weight:600}
.add-btn{background:#0f766e;color:#fff}
.del-btn{background:#fee2e2;color:#DC2626;border:1px solid #fca5a5}
.totals{display:flex;justify-content:flex-end;align-items:center;gap:12px;padding:14px;
  background:#f0fdfa;border-radius:8px;margin-top:14px;font-size:14px}
.totals .total{font-size:24px;font-weight:800;color:#0f766e}
.actions{display:flex;justify-content:space-between;margin-top:8px}
button.submit,.back-btn{padding:14px 24px;border-radius:8px;font-size:15px;font-weight:700;
  cursor:pointer;text-decoration:none;display:inline-block;border:0}
button.submit{background:#0f766e;color:#fff}
button.submit:hover{background:#115e59}
.back-btn{background:#e5e7eb;color:#1f2937}
.info{background:#ecfdf5;border-left:4px solid #0f766e;padding:10px 14px;border-radius:6px;
  font-size:13px;color:#065f46;margin:0 0 14px}
.info strong{color:#0f766e}
.from-order{background:#fffbeb;border-left:4px solid #f59e0b;padding:10px 14px;
  border-radius:6px;font-size:13px;color:#92400e;margin-bottom:14px}
</style></head><body>
<?php require APP_PATH . '/Views/partials/supplier_toolbar.php'; ?>
<header><h1>📃 新規請求書作成</h1></header>
<main>
  <?php if (!empty($error)): ?><div class="alert">⚠ <?= e($error) ?></div><?php endif; ?>
  <?php if ($sourceOrder !== null): ?>
    <div class="from-order">
      📥 受注 <strong><?= e($sourceOrder['inbound_no']) ?></strong> から明細を取り込みました。内容を確認の上、登録してください。
    </div>
  <?php endif; ?>

  <div class="info">
    💡 <strong>入金期日</strong>はお取引先様との契約条件(<strong><?= e($payMethodLabel) ?></strong>)から自動計算されます。
  </div>

  <form method="POST" action="/supplier/invoices" id="inv-form">
    <?= csrf_field() ?>

    <div class="card">
      <h2>請求書情報</h2>
      <div class="row">
        <label><span class="lbl">請求先(自社)</span>
          <input type="text" value="株式会社 自社(請求送付先)" disabled style="background:#f3f4f6;color:#6b7280;">
        </label>
        <label><span class="lbl">御社の請求書番号</span>
          <input type="text" name="invoice_no" placeholder="例: INV-2026-001"
                 value="<?= e((string)($old['invoice_no'] ?? '')) ?>"></label>
        <label><span class="lbl">発行日 *</span>
          <input type="date" name="issued_date"
                 value="<?= e((string)($old['issued_date'] ?? $today)) ?>" required></label>
      </div>
      <div class="row">
        <label><span class="lbl">消費税率(%)</span>
          <input type="number" name="tax_rate" value="<?= e((string)($old['tax_rate'] ?? '10')) ?>"
                 min="0" max="100" step="0.1"></label>
      </div>
    </div>

    <div class="card">
      <h2>明細</h2>
      <table>
        <thead><tr>
          <th style="width:50%;">品目 *</th>
          <th class="num" style="width:14%;">数量 *</th>
          <th class="num" style="width:18%;">単価(税抜) *</th>
          <th class="num" style="width:14%;">小計</th>
          <th style="width:4%;"></th>
        </tr></thead>
        <tbody id="rows"></tbody>
      </table>
      <p style="margin-top:12px;"><button type="button" class="add-btn" onclick="addRow()">+ 明細を追加</button></p>
      <div class="totals">
        <span>小計: <strong id="subtotal-disp">¥0</strong></span>
        <span>消費税: <strong id="tax-disp">¥0</strong></span>
        <span>合計(税込): <span class="total" id="total-disp">¥0</span></span>
      </div>
    </div>

    <div class="card">
      <h2>備考</h2>
      <label><textarea name="note" rows="2" placeholder="お振込先などをご記入ください"><?= e((string)($old['note'] ?? '')) ?></textarea></label>
    </div>

    <div class="actions">
      <a href="/supplier/invoices" class="back-btn">← キャンセル</a>
      <button type="submit" class="submit">📃 請求書を発行する</button>
    </div>
  </form>

  <script>
  const rowsBody = document.getElementById('rows');
  function addRow(desc='', qty=0, price=0, inboundId='') {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>
        <input type="text" name="description[]" placeholder="例: 支柱 1800mm 100本" value="${desc.replace(/"/g,'&quot;')}">
        <input type="hidden" name="inbound_record_id[]" value="${inboundId}">
      </td>
      <td class="num"><input type="number" class="qty" name="quantity[]" min="0" value="${qty}" oninput="recalc()"></td>
      <td class="num"><input type="number" class="price" name="unit_price[]" min="0" value="${price}" oninput="recalc()"></td>
      <td class="num subtotal">¥0</td>
      <td><button type="button" class="del-btn" onclick="this.closest('tr').remove();recalc();">×</button></td>`;
    rowsBody.appendChild(tr);
  }
  function recalc() {
    let subtotal = 0;
    rowsBody.querySelectorAll('tr').forEach(tr => {
      const q = parseInt(tr.querySelector('.qty').value) || 0;
      const p = parseInt(tr.querySelector('.price').value) || 0;
      const sub = q * p;
      tr.querySelector('.subtotal').textContent = '¥' + sub.toLocaleString();
      subtotal += sub;
    });
    const taxRate = parseFloat(document.querySelector('input[name="tax_rate"]').value) || 0;
    const tax = Math.floor(subtotal * taxRate / 100);
    const total = subtotal + tax;
    document.getElementById('subtotal-disp').textContent = '¥' + subtotal.toLocaleString();
    document.getElementById('tax-disp').textContent      = '¥' + tax.toLocaleString();
    document.getElementById('total-disp').textContent    = '¥' + total.toLocaleString();
  }
  document.querySelector('input[name="tax_rate"]').addEventListener('input', recalc);

  // 受注からのプリフィル
  const prefill = <?= json_encode($prefillItems, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  if (prefill && prefill.length > 0) {
    prefill.forEach(it => addRow(it.description, it.quantity, it.unit_price, it.inbound_record_id));
  } else {
    addRow();
  }
  recalc();
  </script>
</main>
</body></html>
