<?php
/** Admin 予約詳細・承認/却下 (A-04) */
declare(strict_types=1);
/** @var array $reservation */
/** @var array $items */
/** @var array $quotes */
/** @var array $stockInfo */
/** @var string|null $error */
/** @var string|null $success */

$statusLabel = [
    'pending' => '申請中', 'approved' => '承認済', 'rejected' => '却下',
    'lending' => '貸出中', 'returned' => '返却済', 'cancelled' => '取消',
];
$canApprove = $reservation['status'] === 'pending';
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>予約詳細 (管理) | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#1f2937;color:#fff;padding:16px 24px;display:flex;justify-content:space-between;align-items:center}
header h1{margin:0;font-size:18px}header a{color:#fff;text-decoration:none;font-size:14px}
main{max-width:1100px;margin:24px auto;padding:0 16px}
.alert{padding:12px;border-radius:6px;margin-bottom:16px;font-size:14px}
.alert.error{background:#fef2f2;color:#DC2626}.alert.success{background:#dcfce7;color:#166534}
.card{background:#fff;padding:20px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px}
h2{margin:0 0 12px;font-size:16px}
.kv{display:grid;grid-template-columns:140px 1fr;gap:8px 16px;font-size:14px}
.kv dt{color:#6b7280}
table{width:100%;border-collapse:collapse;font-size:14px;margin-top:8px}
th,td{padding:8px 12px;text-align:left;border-bottom:1px solid #e5e7eb}
th{background:#f9fafb;font-size:13px;font-weight:600}
td.num,th.num{text-align:right;font-variant-numeric:tabular-nums}
.badge{display:inline-block;padding:2px 8px;border-radius:999px;font-size:12px;font-weight:600;background:#e5e7eb}
input[type=number]{width:80px;padding:6px;border:1px solid #d1d5db;border-radius:6px;text-align:right;font-size:14px}
textarea{width:100%;padding:8px;border:1px solid #d1d5db;border-radius:6px;font-size:14px}
.actions{display:flex;gap:8px;justify-content:flex-end;margin-top:16px}
button{padding:10px 20px;border:0;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;color:#fff}
.approve{background:#16A34A}.approve:hover{background:#15803d}
.reject{background:#DC2626}.reject:hover{background:#b91c1c}
.warn{color:#D97706}.ng{color:#DC2626}
.split{display:grid;grid-template-columns:1fr 1fr;gap:16px}
@media(max-width:760px){.split{grid-template-columns:1fr}}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header><h1>予約詳細 <?= e($reservation['reservation_no']) ?></h1></header>
<main>
  <?php if (!empty($error)): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
  <?php if (!empty($success)): ?><div class="alert success"><?= e($success) ?></div><?php endif; ?>

  <div class="card">
    <h2>基本情報 <span class="badge" style="margin-left:8px;"><?= e($statusLabel[$reservation['status']] ?? '?') ?></span></h2>
    <dl class="kv">
      <dt>顧客</dt><dd><?= e($reservation['company_name']) ?></dd>
      <dt>現場</dt><dd><?= e($reservation['site_name'] ?? '—') ?></dd>
      <dt>貸出期間</dt><dd><?= e($reservation['start_date']) ?> 〜 <?= e($reservation['end_date']) ?></dd>
      <dt>運搬費</dt><dd>¥<?= number_format((int) $reservation['transport_fee']) ?></dd>
      <dt>顧客備考</dt><dd><?= nl2br(e((string) ($reservation['note'] ?? '—'))) ?></dd>
      <?php if (!empty($reservation['rejected_reason'])): ?>
        <dt>却下理由</dt><dd style="color:#DC2626;"><?= nl2br(e($reservation['rejected_reason'])) ?></dd>
      <?php endif; ?>
    </dl>
  </div>

  <?php if ($canApprove): ?>
  <form method="POST" action="/admin/reservations/<?= (int) $reservation['id'] ?>/approve">
    <?= csrf_field() ?>
    <div class="card">
      <h2>申請部材 — 確定数量を入力して承認</h2>
      <table>
        <thead><tr>
          <th>部材</th><th class="num">申請数</th><th class="num">利用可能</th>
          <th class="num">確定数</th><th class="num">単価/日</th>
        </tr></thead>
        <tbody>
        <?php foreach ($items as $it):
          $avail = (int) ($stockInfo[(int) $it['material_id']] ?? 0);
          $availClass = $avail < (int) $it['quantity'] ? 'ng' : ($avail < (int) $it['quantity'] * 1.2 ? 'warn' : ''); ?>
          <tr>
            <td><?= e($it['material_name']) ?></td>
            <td class="num"><?= (int) $it['quantity'] ?> <?= e($it['unit']) ?></td>
            <td class="num <?= $availClass ?>"><?= $avail ?></td>
            <td class="num">
              <input type="number" name="approved_quantity[<?= (int) $it['id'] ?>]"
                     min="1" max="<?= $avail ?>"
                     value="<?= (int) ($it['approved_quantity'] ?? $it['quantity']) ?>" required>
            </td>
            <td class="num">¥<?= number_format((int) $it['price_per_day']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <div class="actions">
        <button type="submit" class="approve">この内容で承認する</button>
      </div>
    </div>
  </form>

  <form method="POST" action="/admin/reservations/<?= (int) $reservation['id'] ?>/reject">
    <?= csrf_field() ?>
    <div class="card">
      <h2>却下する場合</h2>
      <textarea name="reason" rows="3" placeholder="却下理由を入力してください(顧客通知メールにも使用)"></textarea>
      <div class="actions">
        <button type="submit" class="reject" onclick="return confirm('本当に却下しますか?')">却下する</button>
      </div>
    </div>
  </form>
  <?php else: ?>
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

  <div class="card">
    <h2>関連アクション</h2>
    <?php if ($reservation['status'] === 'approved'): ?>
      <p><a href="/admin/reservations/<?= (int) $reservation['id'] ?>/lend">→ 貸出登録へ進む</a></p>
    <?php elseif ($reservation['status'] === 'lending'): ?>
      <p><a href="/admin/reservations/<?= (int) $reservation['id'] ?>/return">→ 返却登録へ進む</a></p>
    <?php elseif ($reservation['status'] === 'returned'): ?>
      <p><a href="/admin/quotes/<?= (int) $reservation['id'] ?>/invoice">→ 請求書を発行する</a></p>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if (!empty($quotes)): ?>
  <div class="card">
    <h2>関連書類</h2>
    <table>
      <thead><tr><th>書類番号</th><th>種別</th><th>発行日</th><th class="num">合計</th></tr></thead>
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
