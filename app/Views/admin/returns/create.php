<?php
/** Admin 返却登録 (A-06) */
declare(strict_types=1);
/** @var array $reservation */
/** @var array $items */
/** @var string $today */
/** @var string|null $error */
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>返却登録 | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#1f2937;color:#fff;padding:16px 24px;display:flex;justify-content:space-between;align-items:center}
header h1{margin:0;font-size:18px}header a{color:#fff;text-decoration:none;font-size:14px}
main{max-width:960px;margin:24px auto;padding:0 16px}
.alert{padding:10px;border-radius:6px;background:#fef2f2;color:#DC2626;margin-bottom:16px;font-size:14px}
.card{background:#fff;padding:20px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px}
h2{margin:0 0 12px;font-size:16px}
.kv{display:grid;grid-template-columns:140px 1fr;gap:8px 16px;font-size:14px;margin-bottom:8px}
.kv dt{color:#6b7280}
label{display:block;margin-bottom:14px;font-size:14px}
label>span{display:block;margin-bottom:4px;font-weight:600}
input,textarea,select{width:100%;padding:10px;border:1px solid #d1d5db;border-radius:6px;font-size:14px}
table{width:100%;border-collapse:collapse;font-size:14px}
th,td{padding:8px 12px;text-align:left;border-bottom:1px solid #e5e7eb}
th{background:#f9fafb;font-size:13px}
td.num,th.num{text-align:right}
input[type=number]{width:100px;text-align:right}
select.cond{width:120px}
.actions{display:flex;justify-content:flex-end;margin-top:8px}
button{padding:12px 24px;background:#16A34A;color:#fff;border:0;border-radius:8px;font-weight:600;cursor:pointer}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header><h1>返却登録 <?= e($reservation['reservation_no']) ?></h1></header>
<main>
  <?php if (!empty($error)): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
  <div class="card">
    <h2>予約情報</h2>
    <dl class="kv">
      <dt>顧客</dt><dd><?= e($reservation['company_name']) ?></dd>
      <dt>現場</dt><dd><?= e($reservation['site_name'] ?? '—') ?></dd>
      <dt>予定期間</dt><dd><?= e($reservation['start_date']) ?> 〜 <?= e($reservation['end_date']) ?></dd>
      <dt>実貸出日</dt><dd><?= e($reservation['actual_start_date'] ?? '—') ?></dd>
    </dl>
  </div>

  <form method="POST" action="/admin/reservations/<?= (int) $reservation['id'] ?>/return">
    <?= csrf_field() ?>
    <div class="card">
      <h2>返却情報</h2>
      <label><span>返却日 *</span><input type="date" name="returned_at" value="<?= e($today) ?>" required></label>
      <label><span>損傷・紛失の説明(任意)</span><textarea name="damage_note" rows="2"></textarea></label>
      <label><span>備考(任意)</span><textarea name="note" rows="2"></textarea></label>
    </div>

    <div class="card">
      <h2>返却部材 — 状態と追加料金を入力</h2>
      <table>
        <thead><tr>
          <th>部材</th><th class="num">貸出数</th><th class="num">返却数</th>
          <th>状態</th><th class="num">追加料金(円)</th>
        </tr></thead>
        <tbody>
        <?php foreach ($items as $it):
          $approved = (int) ($it['approved_quantity'] ?? $it['quantity']); ?>
          <tr>
            <td><?= e($it['material_name']) ?></td>
            <td class="num"><?= $approved ?> <?= e($it['unit']) ?></td>
            <td class="num">
              <input type="number" name="quantities[<?= (int) $it['id'] ?>]" min="0" value="<?= $approved ?>">
            </td>
            <td>
              <select class="cond" name="conditions[<?= (int) $it['id'] ?>]">
                <option value="good">良好</option>
                <option value="damaged">損傷</option>
                <option value="lost">紛失</option>
              </select>
            </td>
            <td class="num">
              <input type="number" name="extra_charges[<?= (int) $it['id'] ?>]" min="0" value="0">
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="actions">
      <button type="submit">返却を確定する</button>
    </div>
  </form>
</main>
</body></html>
