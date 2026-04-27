<?php
/** Admin 請求書発行 — 内容確認 (A-13) */
declare(strict_types=1);
/** @var array $reservation */
/** @var array $items */
/** @var array $calc */
/** @var string|null $error */
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>請求書発行 | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#1f2937;color:#fff;padding:16px 24px;display:flex;justify-content:space-between;align-items:center}
header h1{margin:0;font-size:18px}header a{color:#fff;text-decoration:none;font-size:14px}
main{max-width:880px;margin:24px auto;padding:0 16px}
.alert{padding:10px;border-radius:6px;background:#fef2f2;color:#DC2626;margin-bottom:16px;font-size:14px}
.warn{background:#fef3c7;color:#92400e;padding:12px;border-radius:6px;margin-bottom:16px;font-size:14px}
.card{background:#fff;padding:20px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px}
h2{margin:0 0 12px;font-size:16px}
.kv{display:grid;grid-template-columns:140px 1fr;gap:8px 16px;font-size:14px}
.kv dt{color:#6b7280}
table{width:100%;border-collapse:collapse;font-size:14px}
th,td{padding:8px 12px;text-align:left;border-bottom:1px solid #e5e7eb}
th{background:#f9fafb;font-size:13px}
td.num,th.num{text-align:right;font-variant-numeric:tabular-nums}
.summary{display:flex;flex-direction:column;gap:8px;font-size:14px}
.summary .row{display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px dashed #e5e7eb}
.summary .total{font-size:20px;font-weight:700;color:#1f2937;border-top:2px solid #1f2937;border-bottom:0;padding-top:12px}
.actions{display:flex;justify-content:space-between;margin-top:16px}
button,.back-btn{padding:12px 24px;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block}
button{background:#1f2937;color:#fff;border:0}button:hover{background:#111827}
.back-btn{background:#e5e7eb;color:#1f2937}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header><h1>請求書発行 <?= e($reservation['reservation_no']) ?></h1></header>
<main>
  <?php if (!empty($error)): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
  <div class="warn">⚠ 請求書発行後は金額の変更ができません。内容を十分に確認してください。</div>

  <div class="card">
    <h2>請求対象</h2>
    <dl class="kv">
      <dt>顧客</dt><dd><?= e($reservation['company_name']) ?></dd>
      <dt>現場</dt><dd><?= e($reservation['site_name'] ?? '—') ?></dd>
      <dt>貸出期間</dt><dd><?= e($reservation['start_date']) ?> 〜 <?= e($reservation['end_date']) ?></dd>
      <dt>実貸出日</dt><dd><?= e($reservation['actual_start_date'] ?? '—') ?></dd>
      <dt>実返却日</dt><dd><?= e($reservation['actual_end_date'] ?? '—') ?></dd>
    </dl>
  </div>

  <div class="card">
    <h2>請求明細</h2>
    <table>
      <thead><tr><th>部材</th><th class="num">数量</th><th class="num">単価/日</th><th class="num">日数</th><th class="num">金額</th></tr></thead>
      <tbody>
      <?php foreach ($calc['items'] as $i => $it):
        $name = $items[$i]['material_name'] ?? '—';
        $unit = $items[$i]['unit'] ?? ''; ?>
        <tr>
          <td><?= e($name) ?></td>
          <td class="num"><?= (int) $it['quantity'] ?> <?= e($unit) ?></td>
          <td class="num">¥<?= number_format((int) $it['price_per_day']) ?></td>
          <td class="num"><?= (int) $calc['days'] ?></td>
          <td class="num"><strong>¥<?= number_format((int) $it['amount']) ?></strong></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <h2>合計金額</h2>
    <div class="summary">
      <div class="row"><span>小計</span><span>¥<?= number_format((int) $calc['subtotal']) ?></span></div>
      <div class="row"><span>運搬費</span><span>¥<?= number_format((int) $calc['transport_fee']) ?></span></div>
      <div class="row"><span>消費税(<?= e((string) $calc['tax_rate']) ?>%)</span><span>¥<?= number_format((int) $calc['tax_amount']) ?></span></div>
      <div class="row total"><span>合計(税込)</span><span>¥<?= number_format((int) $calc['total_amount']) ?></span></div>
    </div>
  </div>

  <form method="POST" action="/admin/reservations/<?= (int) $reservation['id'] ?>/invoice">
    <?= csrf_field() ?>
    <div class="actions">
      <a href="/admin/reservations/<?= (int) $reservation['id'] ?>" class="back-btn">← 戻る</a>
      <button type="submit" onclick="return confirm('この内容で請求書を発行します。よろしいですか?')">請求書を発行する</button>
    </div>
  </form>
</main>
</body></html>
