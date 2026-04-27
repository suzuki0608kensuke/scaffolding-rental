<?php
/** Admin 入荷登録(新規) */
declare(strict_types=1);
/** @var array $suppliers */
/** @var array $materials */
/** @var string $today */
/** @var int|null $prefillSupplierId */
/** @var int|null $prefillMaterialId */
/** @var int|null $prefillUnitPrice */
/** @var string|null $error */
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>新規発注登録 | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#1f2937;color:#fff;padding:16px 24px;display:flex;justify-content:space-between;align-items:center}
header h1{margin:0;font-size:18px}
main{max-width:1100px;margin:24px auto;padding:0 16px}
.alert{background:#fef2f2;color:#DC2626;padding:10px;border-radius:6px;margin-bottom:16px;font-size:14px}
.card{background:#fff;padding:20px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px}
h2{margin:0 0 12px;font-size:16px}
label{display:block;margin-bottom:14px;font-size:14px}
label>span.lbl{display:block;margin-bottom:4px;font-weight:600}
input,select,textarea{width:100%;padding:10px;border:1px solid #d1d5db;border-radius:6px;font-size:14px}
.row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
table{width:100%;border-collapse:collapse;font-size:14px;margin-top:8px}
th,td{padding:8px 8px;text-align:left;border-bottom:1px solid #e5e7eb;vertical-align:middle}
th{background:#f9fafb;font-weight:600;font-size:13px}
td.num,th.num{text-align:right;font-variant-numeric:tabular-nums}
input.qty,input.price{width:100%;text-align:right}
.add-btn,.del-btn{padding:6px 10px;border-radius:6px;cursor:pointer;font-size:12px;border:0;font-weight:600}
.add-btn{background:#16A34A;color:#fff}
.del-btn{background:#fee2e2;color:#DC2626;border:1px solid #fca5a5}
.totals{display:flex;justify-content:flex-end;align-items:center;gap:14px;padding:14px;background:#f9fafb;border-radius:8px;margin-top:14px}
.totals .label{font-size:14px;color:#475569}
.totals .total{font-size:24px;font-weight:800;color:#0f766e}
.actions{display:flex;justify-content:space-between;gap:8px;margin-top:8px}
button.submit,.back-btn{padding:14px 24px;border-radius:8px;font-size:15px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-block;border:0}
button.submit{background:#16A34A;color:#fff}
.back-btn{background:#e5e7eb;color:#1f2937}

/* ============ 確認モーダル ============ */
.modal-overlay{
  display:none;position:fixed;inset:0;background:rgba(15,23,42,.6);z-index:1000;
  align-items:center;justify-content:center;padding:16px;
  animation:fadeIn .15s ease-out
}
.modal-overlay.show{display:flex}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
.modal{
  background:#fff;border-radius:14px;box-shadow:0 20px 50px rgba(0,0,0,.3);
  max-width:680px;width:100%;max-height:90vh;overflow:hidden;
  display:flex;flex-direction:column;animation:slideUp .2s ease-out
}
@keyframes slideUp{from{transform:translateY(20px);opacity:0}to{transform:translateY(0);opacity:1}}
.modal-header{padding:18px 24px;background:#16A34A;color:#fff;font-size:18px;font-weight:800;
  display:flex;align-items:center;gap:8px}
.modal-body{padding:20px 24px;overflow-y:auto;flex:1}
.modal-body .lead{background:#fef3c7;color:#78350f;padding:12px 14px;border-radius:8px;
  font-size:13px;margin-bottom:16px;border-left:4px solid #f59e0b;line-height:1.6}
.modal-kv{display:grid;grid-template-columns:120px 1fr;gap:8px 16px;font-size:14px;
  margin-bottom:16px}
.modal-kv dt{color:#64748b;font-weight:600}
.modal-kv dd{margin:0;color:#0f172a;font-weight:600}
.modal-kv dd.empty{color:#cbd5e1;font-weight:400;font-style:italic}
.modal-items{width:100%;border-collapse:collapse;font-size:13px;margin-bottom:14px}
.modal-items th,.modal-items td{padding:8px 10px;border-bottom:1px solid #f1f5f9;text-align:left}
.modal-items th{background:#f9fafb;font-weight:700;font-size:12px;color:#475569}
.modal-items .num{text-align:right;font-variant-numeric:tabular-nums}
.modal-total{display:flex;justify-content:space-between;align-items:center;padding:14px 16px;
  background:#ecfdf5;border-radius:8px;border:2px solid #86efac}
.modal-total .lbl{font-size:14px;color:#166534;font-weight:700}
.modal-total .val{font-size:28px;color:#0f766e;font-weight:800}
.modal-footer{padding:16px 24px;border-top:1px solid #e5e7eb;display:flex;
  justify-content:space-between;gap:10px;background:#f9fafb}
.modal-footer button{padding:14px 24px;border-radius:8px;font-size:15px;font-weight:700;
  cursor:pointer;border:0;font-family:inherit}
.modal-footer .btn-cancel{background:#fff;color:#475569;border:1px solid #cbd5e1}
.modal-footer .btn-confirm{background:#16A34A;color:#fff;flex:1}
.modal-footer .btn-confirm:hover{background:#15803d}
.modal-error{background:#fef2f2;color:#DC2626;padding:10px 14px;border-radius:6px;
  font-size:13px;margin-bottom:12px;border-left:4px solid #DC2626}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header><h1>📝 新規発注登録 <span style="font-size:12px;opacity:.7;margin-left:8px;">登録時点では在庫加算されません(入荷確認後に加算)</span></h1></header>
<main>
  <?php if (!empty($error)): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
  <div style="background:#ecfdf5;border-left:4px solid #0f766e;padding:12px 16px;border-radius:6px;
              margin-bottom:16px;font-size:13px;color:#065f46;">
    💡 仕入先を指定して登録すると、その仕入先の <strong>専用ポータル(/supplier/orders)</strong>
    に受注として表示されます。商品到着後に「入荷確認」を行うと、在庫が加算され、仕入先側で請求書が発行できるようになります。
  </div>

  <form method="POST" action="/admin/inbound" id="inbound-form">
    <?= csrf_field() ?>

    <div class="card">
      <h2>発注情報</h2>
      <div class="row">
        <label>
          <span class="lbl">仕入先</span>
          <select name="supplier_id">
            <option value="">— 選択(任意)—</option>
            <?php foreach ($suppliers as $s): ?>
              <option value="<?= (int)$s['id'] ?>" <?= ($prefillSupplierId === (int)$s['id']) ? 'selected' : '' ?>><?= e($s['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>
          <span class="lbl">入荷予定日 *</span>
          <input type="date" name="received_at" value="<?= e($today) ?>" required>
        </label>
      </div>
      <label>
        <span class="lbl">備考</span>
        <textarea name="note" rows="2" placeholder="検品メモなど"></textarea>
      </label>
    </div>

    <div class="card">
      <h2>入荷部材</h2>
      <table>
        <thead>
          <tr>
            <th style="width:45%;">部材</th>
            <th class="num" style="width:18%;">数量</th>
            <th class="num" style="width:18%;">仕入単価</th>
            <th class="num" style="width:14%;">小計</th>
            <th style="width:5%;"></th>
          </tr>
        </thead>
        <tbody id="rows"></tbody>
      </table>
      <p style="margin-top:12px;"><button type="button" class="add-btn" onclick="addRow()">+ 部材を追加</button></p>
      <div class="totals">
        <span class="label">合計金額(税抜)</span>
        <span class="total" id="grand-total">¥0</span>
      </div>
    </div>

    <div class="actions">
      <a href="/admin/inbound" class="back-btn">← キャンセル</a>
      <button type="button" class="submit" onclick="openConfirm()">📝 発注を確定する</button>
    </div>
  </form>

  <!-- 確認モーダル -->
  <div class="modal-overlay" id="confirm-modal" onclick="if(event.target===this)closeConfirm()">
    <div class="modal" role="dialog" aria-labelledby="modal-title" aria-modal="true">
      <div class="modal-header" id="modal-title">
        📝 この内容で発注を確定しますか?
      </div>
      <div class="modal-body" id="modal-body">
        <div class="lead">
          ⚠ 確定後は仕入先側の専用ポータルに <strong>即時表示</strong> されます。
          内容に誤りがないかご確認ください。
        </div>
        <div id="modal-error-box"></div>
        <dl class="modal-kv">
          <dt>仕入先</dt><dd id="m-supplier"></dd>
          <dt>入荷予定日</dt><dd id="m-date"></dd>
          <dt>備考</dt><dd id="m-note"></dd>
        </dl>
        <table class="modal-items">
          <thead><tr>
            <th>部材</th>
            <th class="num">数量</th>
            <th class="num">単価</th>
            <th class="num">小計</th>
          </tr></thead>
          <tbody id="m-items"></tbody>
        </table>
        <div class="modal-total">
          <span class="lbl">合計金額(税抜)</span>
          <span class="val" id="m-total">¥0</span>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-cancel" onclick="closeConfirm()">← 修正に戻る</button>
        <button type="button" class="btn-confirm" id="m-confirm-btn" onclick="submitForm()">✓ この内容で発注する</button>
      </div>
    </div>
  </div>

  <!-- データ: 部材リスト -->
  <script id="materials-data" type="application/json"><?= json_encode(array_map(static fn($m) => [
      'id' => (int)$m['id'],
      'name' => (string)$m['name'],
      'code' => (string)($m['code'] ?? ''),
      'price' => (int)$m['default_price_per_day'],
      'unit' => (string)$m['unit'],
  ], $materials), JSON_UNESCAPED_UNICODE) ?></script>

  <script>
  const materials = JSON.parse(document.getElementById('materials-data').textContent);
  const rowsBody = document.getElementById('rows');
  const grandTotalEl = document.getElementById('grand-total');

  function addRow(presetMaterialId = '') {
    const idx = rowsBody.querySelectorAll('tr').length;
    const tr = document.createElement('tr');
    const options = ['<option value="">— 部材を選択 —</option>']
      .concat(materials.map(m => `<option value="${m.id}" data-price="${m.price}" data-unit="${m.unit}">[${m.code}] ${m.name}</option>`));
    tr.innerHTML = `
      <td><select name="material_id[]" class="material-sel" onchange="onMaterialChange(this)">${options.join('')}</select></td>
      <td class="num"><input type="number" name="quantity[]" class="qty" min="0" value="0" oninput="recalc()"></td>
      <td class="num"><input type="number" name="unit_price[]" class="price" min="0" value="0" oninput="recalc()"></td>
      <td class="num subtotal">¥0</td>
      <td><button type="button" class="del-btn" onclick="this.closest('tr').remove(); recalc();">×</button></td>
    `;
    rowsBody.appendChild(tr);
    if (presetMaterialId) tr.querySelector('select').value = presetMaterialId;
  }

  function onMaterialChange(sel) {
    const opt = sel.options[sel.selectedIndex];
    const tr = sel.closest('tr');
    const priceInput = tr.querySelector('input.price');
    const unitDefault = parseInt(opt.dataset.price || '0');
    if (parseInt(priceInput.value) === 0 && unitDefault > 0) {
      priceInput.value = unitDefault;  // 既定単価をプリセット
    }
    recalc();
  }

  function recalc() {
    let total = 0;
    rowsBody.querySelectorAll('tr').forEach(tr => {
      const q = parseInt(tr.querySelector('input.qty').value) || 0;
      const p = parseInt(tr.querySelector('input.price').value) || 0;
      const sub = q * p;
      tr.querySelector('.subtotal').textContent = '¥' + sub.toLocaleString();
      total += sub;
    });
    grandTotalEl.textContent = '¥' + total.toLocaleString();
  }

  // 初期表示で1行追加(プリフィルがあれば適用)
  const prefillMid   = <?= $prefillMaterialId !== null ? (int)$prefillMaterialId : 'null' ?>;
  const prefillPrice = <?= $prefillUnitPrice  !== null ? (int)$prefillUnitPrice  : 'null' ?>;
  addRow(prefillMid !== null ? String(prefillMid) : '');
  if (prefillPrice !== null) {
    const priceInput = rowsBody.querySelector('input.price');
    if (priceInput) priceInput.value = prefillPrice;
    onMaterialChange(rowsBody.querySelector('select.material-sel')); // 単価表示更新
    if (priceInput) priceInput.value = prefillPrice;  // 上書き
    recalc();
  }

  // ============ 確認モーダル ============
  const form        = document.getElementById('inbound-form');
  const modal       = document.getElementById('confirm-modal');
  const errorBox    = document.getElementById('modal-error-box');
  const supplierSel = form.querySelector('select[name="supplier_id"]');
  const dateInput   = form.querySelector('input[name="received_at"]');
  const noteInput   = form.querySelector('textarea[name="note"]');

  function openConfirm() {
    errorBox.innerHTML = '';

    // バリデーション
    if (!dateInput.value) {
      alert('入荷予定日を入力してください。');
      dateInput.focus();
      return;
    }
    const validRows = [];
    rowsBody.querySelectorAll('tr').forEach(tr => {
      const sel = tr.querySelector('select.material-sel');
      const q = parseInt(tr.querySelector('input.qty').value) || 0;
      const p = parseInt(tr.querySelector('input.price').value) || 0;
      if (sel.value && q > 0) {
        validRows.push({
          name: sel.options[sel.selectedIndex].textContent.trim(),
          unit: sel.options[sel.selectedIndex].dataset.unit || '',
          qty: q, price: p, sub: q * p
        });
      }
    });
    if (validRows.length === 0) {
      alert('部材を 1 つ以上選択し、数量を入力してください。');
      return;
    }

    // 仕入先表示(任意なので未選択時は警告)
    const supplierName = supplierSel.value
      ? supplierSel.options[supplierSel.selectedIndex].textContent.trim()
      : '';
    const supEl = document.getElementById('m-supplier');
    if (supplierName) {
      supEl.textContent = supplierName;
      supEl.classList.remove('empty');
    } else {
      supEl.innerHTML = '⚠ 未選択(仕入先ポータルには表示されません)';
      supEl.classList.add('empty');
    }

    document.getElementById('m-date').textContent = dateInput.value;
    const noteEl = document.getElementById('m-note');
    if (noteInput.value.trim()) {
      noteEl.textContent = noteInput.value;
      noteEl.classList.remove('empty');
    } else {
      noteEl.textContent = '(なし)';
      noteEl.classList.add('empty');
    }

    // 明細
    const itemsTbody = document.getElementById('m-items');
    itemsTbody.innerHTML = '';
    let total = 0;
    validRows.forEach(r => {
      total += r.sub;
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${r.name}</td>
        <td class="num">${r.qty.toLocaleString()} ${r.unit}</td>
        <td class="num">¥${r.price.toLocaleString()}</td>
        <td class="num"><strong>¥${r.sub.toLocaleString()}</strong></td>`;
      itemsTbody.appendChild(tr);
    });
    document.getElementById('m-total').textContent = '¥' + total.toLocaleString();

    modal.classList.add('show');
    document.body.style.overflow = 'hidden';
    document.getElementById('m-confirm-btn').focus();
  }

  function closeConfirm() {
    modal.classList.remove('show');
    document.body.style.overflow = '';
  }

  // ESC で閉じる
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && modal.classList.contains('show')) closeConfirm();
  });

  let submitting = false;
  function submitForm() {
    if (submitting) return;
    submitting = true;
    const btn = document.getElementById('m-confirm-btn');
    btn.disabled = true;
    btn.textContent = '送信中...';
    form.submit();
  }
  </script>
</main>
</body></html>
