<?php
/** Customer 見積作成 STEP 3: 料金確認 (C-05) */
declare(strict_types=1);
/** @var array $draft */
/** @var array $result */
/** @var array $materials */
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>見積確認 STEP3 | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#2563EB;color:#fff;padding:16px 24px;display:flex;justify-content:space-between;align-items:center}
header h1{margin:0;font-size:18px}header a{color:#fff;text-decoration:none;font-size:14px}
main{max-width:960px;margin:24px auto;padding:0 16px}
.steps{display:flex;gap:8px;margin-bottom:16px;font-size:13px}
.steps .step{flex:1;padding:10px;background:#fff;border-radius:6px;text-align:center;color:#9ca3af}
.steps .step.done{background:#16A34A;color:#fff}.steps .step.active{background:#2563EB;color:#fff;font-weight:600}
.card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px}
h2{margin:0 0 12px;font-size:16px}
.meta{font-size:13px;color:#6b7280;margin:0 0 16px}
table{width:100%;border-collapse:collapse;font-size:14px}
th,td{padding:8px 12px;text-align:left;border-bottom:1px solid #e5e7eb}
th{background:#f9fafb;font-weight:600;font-size:13px}
td.num,th.num{text-align:right;font-variant-numeric:tabular-nums}
.summary{display:flex;flex-direction:column;gap:8px;font-size:14px}
.summary .row{display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px dashed #e5e7eb}
.summary .total{font-size:20px;font-weight:700;color:#2563EB;border-top:2px solid #1f2937;border-bottom:0;padding-top:12px}
.rules{font-size:13px;color:#6b7280;margin-top:8px}
.rules .tag{display:inline-block;padding:2px 8px;background:#dbeafe;color:#1e40af;border-radius:999px;margin:2px}
.actions{display:flex;justify-content:space-between;gap:8px;margin-top:16px}
button,.back-btn{padding:12px 24px;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block}
button{background:#16A34A;color:#fff;border:0}button:hover{background:#15803d}
.back-btn{background:#e5e7eb;color:#1f2937}
</style></head><body>
<?php require APP_PATH . '/Views/partials/customer_toolbar.php'; ?>
<header><h1>見積作成</h1></header>
<main>
  <div class="steps">
    <div class="step done">✓ 期間</div>
    <div class="step done">✓ 部材</div>
    <div class="step active">③ 料金確認</div>
  </div>

  <div class="card">
    <h2>③ 料金内訳</h2>
    <p class="meta">期間: <strong><?= e($draft['start_date']) ?></strong> 〜 <strong><?= e($draft['end_date']) ?></strong>
       (<?= (int) $result['days'] ?>日間)</p>
    <table>
      <thead><tr>
        <th>部材</th><th class="num">数量</th><th class="num">単価/日</th>
        <th class="num">基本料金</th><th class="num">繁忙期+</th><th class="num">長期−</th>
        <th class="num">割引−</th><th class="num">小計</th>
      </tr></thead>
      <tbody>
      <?php foreach ($result['items'] as $it):
        $m = $materials[$it['material_id']] ?? null; ?>
        <tr>
          <td><?= e($m['name'] ?? ('ID:' . $it['material_id'])) ?></td>
          <td class="num"><?= (int) $it['quantity'] ?> <?= e($m['unit'] ?? '') ?></td>
          <td class="num">¥<?= number_format((int) $it['price_per_day']) ?></td>
          <td class="num">¥<?= number_format((int) $it['base_amount']) ?></td>
          <td class="num">+¥<?= number_format((int) $it['busy_season_add']) ?></td>
          <td class="num">−¥<?= number_format((int) $it['long_term_off']) ?></td>
          <td class="num">−¥<?= number_format((int) $it['campaign_off']) ?></td>
          <td class="num"><strong>¥<?= number_format((int) $it['amount']) ?></strong></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div class="rules">
      適用ルール:
      <?php if (!empty($result['applied_rules']['busy_season'])): ?>
        <?php foreach ($result['applied_rules']['busy_season'] as $r): ?>
          <span class="tag">繁忙期: <?= e($r['name']) ?> (+<?= e((string) $r['value']) ?>%)</span>
        <?php endforeach; ?>
      <?php endif; ?>
      <?php if (!empty($result['applied_rules']['long_term'])): ?>
        <span class="tag">長期: <?= e($result['applied_rules']['long_term']['name']) ?>
          (<?= e((string) $result['applied_rules']['long_term']['value']) ?>%)</span>
      <?php endif; ?>
      <?php if (!empty($result['applied_rules']['campaign'])): ?>
        <span class="tag">キャンペーン: <?= e($result['applied_rules']['campaign']['name']) ?>
          (<?= e((string) $result['applied_rules']['campaign']['value']) ?>%)</span>
      <?php endif; ?>
      <?php if (empty($result['applied_rules']['busy_season']) && empty($result['applied_rules']['long_term']) && empty($result['applied_rules']['campaign'])): ?>
        <span style="color:#9ca3af;">なし</span>
      <?php endif; ?>
    </div>
  </div>

  <div class="card">
    <h2>合計金額</h2>
    <div class="summary">
      <div class="row"><span>小計(部材費)</span><span>¥<?= number_format((int) $result['subtotal']) ?></span></div>
      <div class="row"><span>運搬費</span><span>¥<?= number_format((int) $result['transport_fee']) ?></span></div>
      <div class="row"><span>消費税(<?= e((string) $result['tax_rate']) ?>%)</span><span>¥<?= number_format((int) $result['tax_amount']) ?></span></div>
      <div class="row total"><span>合計(税込)</span><span>¥<?= number_format((int) $result['total_amount']) ?></span></div>
    </div>
  </div>

  <div class="actions" style="flex-wrap:wrap;gap:10px;">
    <a href="/quotes/create/step2" class="back-btn">← 数量を修正</a>
    <a href="/quotes/preview" target="_blank" class="back-btn" style="background:#2563EB;color:#fff;">
      👁 見積書をプレビュー
    </a>
    <a href="/quotes/download" class="back-btn" style="background:#1f2937;color:#fff;">
      📥 見積書をPDFでダウンロード
    </a>
    <a href="/reservations/create" class="back-btn" style="background:#16A34A;color:#fff;">
      予約申請へ進む →
    </a>
  </div>
  <p style="font-size:13px;color:#64748b;margin-top:12px;text-align:center;">
    ※ 見積書プレビュー/ダウンロードは、予約を申請しなくても利用できます(仮見積)。<br>
    正式な予約・在庫確保には「予約申請へ進む」をご利用ください。
  </p>
</main>
</body></html>
