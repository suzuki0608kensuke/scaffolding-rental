<?php
/** Customer 予約詳細 (C-10) */
declare(strict_types=1);
/** @var array $reservation */
/** @var array $items */
/** @var array $quotes */
/** @var string|null $success */

$statusLabel = [
    'pending' => '申請中', 'approved' => '承認済', 'rejected' => '却下',
    'lending' => '貸出中', 'returned' => '返却済', 'cancelled' => '取消',
];
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>予約詳細 | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#2563EB;color:#fff;padding:16px 24px;display:flex;justify-content:space-between;align-items:center}
header h1{margin:0;font-size:18px}header a{color:#fff;text-decoration:none;font-size:14px}
main{max-width:960px;margin:24px auto;padding:0 16px}
.success{background:#dcfce7;color:#166534;padding:12px;border-radius:6px;margin-bottom:16px}
.card{background:#fff;padding:20px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px}
h2{margin:0 0 12px;font-size:16px}
.kv{display:grid;grid-template-columns:140px 1fr;gap:8px 16px;font-size:14px}
.kv dt{color:#6b7280}
table{width:100%;border-collapse:collapse;font-size:14px;margin-top:8px}
th,td{padding:8px 12px;text-align:left;border-bottom:1px solid #e5e7eb}
th{background:#f9fafb;font-size:13px;font-weight:600}
td.num,th.num{text-align:right;font-variant-numeric:tabular-nums}
.badge{display:inline-block;padding:2px 8px;border-radius:999px;font-size:12px;font-weight:600;background:#e5e7eb}
</style></head><body>
<?php require APP_PATH . '/Views/partials/customer_toolbar.php'; ?>
<header><h1>予約詳細 <?= e($reservation['reservation_no']) ?></h1></header>
<main>
  <?php if (!empty($success)): ?><div class="success"><?= e($success) ?></div><?php endif; ?>

  <div class="card">
    <h2>基本情報</h2>
    <dl class="kv">
      <dt>ステータス</dt><dd><span class="badge"><?= e($statusLabel[$reservation['status']] ?? '?') ?></span></dd>
      <dt>貸出開始日</dt><dd><?= e($reservation['start_date']) ?></dd>
      <dt>貸出終了日</dt><dd><?= e($reservation['end_date']) ?></dd>
      <dt>現場</dt><dd><?= e($reservation['site_name'] ?? '—') ?></dd>
      <dt>運搬費</dt><dd>¥<?= number_format((int) $reservation['transport_fee']) ?></dd>
      <dt>備考</dt><dd><?= nl2br(e((string) ($reservation['note'] ?? '—'))) ?></dd>
      <?php if ($reservation['status'] === 'rejected' && !empty($reservation['rejected_reason'])): ?>
        <dt>却下理由</dt><dd style="color:#DC2626;"><?= nl2br(e($reservation['rejected_reason'])) ?></dd>
      <?php endif; ?>
    </dl>
  </div>

  <div class="card">
    <h2>申請部材</h2>
    <table>
      <thead><tr><th>部材</th><th class="num">申請数</th><th class="num">確定数</th><th class="num">単価/日</th></tr></thead>
      <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><?= e($it['material_name']) ?></td>
          <td class="num"><?= (int) $it['quantity'] ?> <?= e($it['unit']) ?></td>
          <td class="num"><?= $it['approved_quantity'] !== null ? (int) $it['approved_quantity'] . ' ' . e($it['unit']) : '—' ?></td>
          <td class="num">¥<?= number_format((int) $it['price_per_day']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if (!empty($quotes)): ?>
  <div class="card">
    <h2>関連書類</h2>
    <table>
      <thead><tr><th>書類番号</th><th>種別</th><th>発行日</th><th class="num">合計金額</th></tr></thead>
      <tbody>
      <?php foreach ($quotes as $q): ?>
        <tr>
          <td><?= e($q['document_no']) ?></td>
          <td><?= $q['type'] === 'invoice' ? '請求書' : '見積書' ?></td>
          <td><?= e($q['issued_date']) ?></td>
          <td class="num">¥<?= number_format((int) $q['total_amount']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</main>
</body></html>
