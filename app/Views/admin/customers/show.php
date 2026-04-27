<?php
/** Admin 顧客詳細(現場一覧管理付き) */
declare(strict_types=1);
/** @var array $customer */
/** @var array $sites */
/** @var int $reservationCount */
/** @var string|null $success */
/** @var string|null $error */

$hue = static function (string $name): int {
    $h = 0;
    for ($i = 0, $l = strlen($name); $i < $l; $i++) $h = ($h + ord($name[$i]) * 17) % 360;
    return $h;
};
$h = $hue((string) $customer['company_name']);
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($customer['company_name']) ?> | 顧客詳細</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f1f5f9;margin:0;color:#0f172a}

.hero{background:linear-gradient(135deg,#5b21b6 0%,#7c3aed 100%);color:#fff;padding:24px}
.hero-inner{max-width:1200px;margin:0 auto;display:flex;align-items:center;gap:18px;flex-wrap:wrap}
.avatar{width:64px;height:64px;border-radius:14px;
  background:linear-gradient(135deg,hsl(<?= $h ?>,65%,55%),hsl(<?= ($h+40)%360 ?>,65%,45%));
  display:flex;align-items:center;justify-content:center;color:#fff;font-size:28px;font-weight:800;
  box-shadow:0 4px 12px rgba(0,0,0,.25)}
.hero h1{margin:0;font-size:24px;font-weight:800}
.hero .kana{margin:2px 0 0;font-size:12px;opacity:.7}
.hero .actions{margin-left:auto;display:flex;gap:8px}
.hero .actions a{padding:10px 18px;background:rgba(255,255,255,.15);color:#fff;text-decoration:none;border-radius:8px;font-size:14px;font-weight:600;border:1px solid rgba(255,255,255,.3)}
.hero .actions a:hover{background:rgba(255,255,255,.25);text-decoration:none}

main{max-width:1200px;margin:24px auto 48px;padding:0 24px}
.success{background:#dcfce7;color:#166534;padding:14px;border-radius:10px;margin-bottom:16px;border-left:4px solid #16a34a}
.error{background:#fef2f2;color:#DC2626;padding:14px;border-radius:10px;margin-bottom:16px;border-left:4px solid #DC2626}

.info-row{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:24px}
@media(max-width:720px){.info-row{grid-template-columns:repeat(2,1fr)}}
.info-card{background:#fff;padding:14px 16px;border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,.05);border:1px solid #e2e8f0}
.info-card .lbl{font-size:11px;color:#64748b;font-weight:600;text-transform:uppercase;letter-spacing:.05em}
.info-card .val{font-size:14px;color:#0f172a;font-weight:600;margin-top:2px;word-break:break-all}
.info-card .val.empty{color:#cbd5e1;font-weight:400;font-style:italic}

.section-title{font-size:17px;font-weight:800;color:#0f172a;margin:24px 0 12px;display:flex;align-items:center;gap:10px}
.section-title .badge-count{background:#ede9fe;color:#5b21b6;font-size:13px;font-weight:700;padding:3px 10px;border-radius:999px;margin-left:auto}

.card{background:#fff;border-radius:12px;box-shadow:0 2px 6px rgba(0,0,0,.05);overflow:hidden;margin-bottom:16px}
table{width:100%;border-collapse:collapse;font-size:14px}
th,td{padding:12px;text-align:left;border-bottom:1px solid #f1f5f9;vertical-align:middle}
th{background:#f8fafc;font-weight:700;font-size:12px;color:#475569;text-transform:uppercase}
.num,th.num{text-align:right;font-variant-numeric:tabular-nums}
input[type=text],input[type=number]{padding:8px 10px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;width:100%}
.act-btns{display:flex;gap:6px;justify-content:flex-end}
.btn-mini{padding:8px 14px;border:0;border-radius:6px;font-size:12px;font-weight:700;cursor:pointer;
  text-decoration:none;display:inline-flex;align-items:center;gap:3px;font-family:inherit}
.btn-update{background:#7c3aed;color:#fff}
.btn-remove{background:#fff;color:#DC2626;border:1px solid #fca5a5}
.empty-block{text-align:center;padding:48px;color:#94a3b8}

.add-row-form{background:#f5f3ff;padding:18px;border-radius:10px;border:2px dashed #c4b5fd;margin-top:12px}
.add-row-form h3{margin:0 0 12px;font-size:15px;color:#5b21b6;display:flex;align-items:center;gap:6px}
.add-row-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;margin-bottom:12px}
.add-row-grid label{display:flex;flex-direction:column;gap:4px;font-size:12px;color:#475569;font-weight:600}
.add-row-form .submit{padding:12px 24px;background:#7c3aed;color:#fff;border:0;border-radius:8px;font-weight:700;cursor:pointer}
form.inline{margin:0;display:inline}
.tag-inactive{background:#fee2e2;color:#991b1b;padding:2px 8px;border-radius:999px;font-size:10px;font-weight:700;margin-left:6px}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>

<div class="hero">
  <div class="hero-inner">
    <div class="avatar"><?= e(mb_substr((string)$customer['company_name'], 0, 1)) ?></div>
    <div>
      <h1>
        <?= e($customer['company_name']) ?>
        <?php if ((int)$customer['is_active'] === 0): ?>
          <span class="tag-inactive">無効</span>
        <?php endif; ?>
      </h1>
      <p class="kana"><?= e($customer['company_kana'] ?? '') ?></p>
    </div>
    <div class="actions">
      <a href="/admin/customers">← 一覧</a>
      <a href="/admin/customers/<?= (int)$customer['id'] ?>/edit">✏️ 編集</a>
    </div>
  </div>
</div>

<main>
  <?php if (!empty($success)): ?><div class="success">✓ <?= e($success) ?></div><?php endif; ?>
  <?php if (!empty($error)): ?><div class="error">⚠ <?= e($error) ?></div><?php endif; ?>

  <div class="info-row">
    <div class="info-card"><div class="lbl">電話</div>
      <div class="val <?= empty($customer['phone']) ? 'empty' : '' ?>"><?= e($customer['phone'] ?? '未登録') ?></div></div>
    <div class="info-card"><div class="lbl">メール</div>
      <div class="val <?= empty($customer['email']) ? 'empty' : '' ?>" style="overflow:hidden;text-overflow:ellipsis;"><?= e($customer['email'] ?? '未登録') ?></div></div>
    <div class="info-card"><div class="lbl">住所</div>
      <div class="val <?= empty($customer['address']) ? 'empty' : '' ?>"><?= e(($customer['postal_code'] ? '〒' . $customer['postal_code'] . ' ' : '') . ($customer['address'] ?? '未登録')) ?></div></div>
    <div class="info-card"><div class="lbl">支払条件</div>
      <div class="val <?= empty($customer['payment_terms']) ? 'empty' : '' ?>"><?= e($customer['payment_terms'] ?? '未登録') ?></div></div>
  </div>

  <div class="info-row">
    <div class="info-card"><div class="lbl">与信限度額</div>
      <div class="val"><?= $customer['credit_limit'] !== null ? '¥' . number_format((int)$customer['credit_limit']) : '<span class="empty">設定なし</span>' ?></div></div>
    <div class="info-card"><div class="lbl">予約履歴</div>
      <div class="val"><?= number_format($reservationCount) ?> 件</div></div>
    <div class="info-card"><div class="lbl">現場</div>
      <div class="val"><?= count(array_filter($sites, fn($s) => (int)$s['is_active'] === 1)) ?> 箇所(有効)</div></div>
    <div class="info-card"><div class="lbl">FAX</div>
      <div class="val <?= empty($customer['fax']) ? 'empty' : '' ?>"><?= e($customer['fax'] ?? '未登録') ?></div></div>
  </div>

  <?php if (!empty($customer['note'])): ?>
  <div class="card" style="padding:16px;font-size:13px;color:#475569;line-height:1.7;">
    📝 <?= nl2br(e($customer['note'])) ?>
  </div>
  <?php endif; ?>

  <!-- 現場一覧 -->
  <h2 class="section-title">🏗 現場一覧
    <span class="badge-count"><?= count($sites) ?> 件</span>
  </h2>

  <div class="card">
    <?php if (empty($sites)): ?>
      <div class="empty-block">
        まだ現場が登録されていません。<br>
        下のフォームから追加してください。
      </div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>現場名</th>
          <th>住所</th>
          <th>現場担当</th>
          <th class="num">予約</th>
          <th>状態</th>
          <th style="width:240px;">操作</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($sites as $s): ?>
        <tr>
          <form method="POST" action="/admin/customers/<?= (int)$customer['id'] ?>/sites/<?= (int)$s['id'] ?>/edit" style="display:contents;">
            <?= csrf_field() ?>
            <td>
              <input type="text" name="name" required value="<?= e($s['name']) ?>">
              <input type="hidden" name="postal_code" value="<?= e($s['postal_code'] ?? '') ?>">
              <input type="hidden" name="note" value="<?= e($s['note'] ?? '') ?>">
              <input type="hidden" name="is_active" value="<?= (int)$s['is_active'] ?>">
            </td>
            <td>
              <input type="text" name="address" value="<?= e($s['address'] ?? '') ?>" placeholder="住所">
            </td>
            <td>
              <input type="text" name="contact_name" value="<?= e($s['contact_name'] ?? '') ?>" placeholder="担当者">
              <input type="text" name="contact_phone" value="<?= e($s['contact_phone'] ?? '') ?>" placeholder="電話" style="margin-top:4px;">
            </td>
            <td class="num"><?= (int)$s['reservation_count'] ?></td>
            <td>
              <?php if ((int)$s['is_active'] === 1): ?>
                <span style="color:#166534;font-weight:700;font-size:11px;">✓ 有効</span>
              <?php else: ?>
                <span class="tag-inactive">無効</span>
              <?php endif; ?>
            </td>
            <td>
              <div class="act-btns">
                <button type="submit" class="btn-mini btn-update">💾 保存</button>
              </div>
            </td>
          </form>
          <td style="position:relative;width:0;padding:0;">
            <?php if ((int)$s['is_active'] === 1): ?>
              <form method="POST" action="/admin/customers/<?= (int)$customer['id'] ?>/sites/<?= (int)$s['id'] ?>/delete"
                    onsubmit="return confirm('現場「<?= e($s['name']) ?>」を無効化します。よろしいですか?');"
                    style="position:absolute;top:50%;right:8px;transform:translateY(-50%);">
                <?= csrf_field() ?>
                <button type="submit" class="btn-mini btn-remove" title="無効化">×</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>

    <!-- 新規追加 -->
    <div class="add-row-form">
      <h3>＋ 現場を追加</h3>
      <form method="POST" action="/admin/customers/<?= (int)$customer['id'] ?>/sites">
        <?= csrf_field() ?>
        <div class="add-row-grid">
          <label>現場名 <span style="color:#DC2626;">*</span>
            <input type="text" name="name" required placeholder="例: ○○マンション新築工事">
          </label>
          <label>郵便番号
            <input type="text" name="postal_code" placeholder="123-4567">
          </label>
          <label>住所
            <input type="text" name="address" placeholder="東京都...">
          </label>
          <label>現場担当者
            <input type="text" name="contact_name" placeholder="氏名">
          </label>
          <label>担当者電話
            <input type="text" name="contact_phone" placeholder="090-...">
          </label>
        </div>
        <button type="submit" class="submit">＋ 追加する</button>
      </form>
    </div>
  </div>
</main>
</body></html>
