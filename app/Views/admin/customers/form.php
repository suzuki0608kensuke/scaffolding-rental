<?php
/** Admin 顧客 新規/編集フォーム */
declare(strict_types=1);
/** @var string $mode */
/** @var array|null $customer */
/** @var array $old */
/** @var int $reservationCount */
/** @var string|null $error */
$isEdit = ($mode === 'edit');
$action = $isEdit ? '/admin/customers/' . (int) $customer['id'] . '/edit' : '/admin/customers';
$title  = $isEdit ? '顧客編集' : '新規顧客登録';
$v = static function (string $key, array $old, ?array $row, $default = '') {
    if (array_key_exists($key, $old)) return $old[$key];
    if ($row !== null && array_key_exists($key, $row)) return $row[$key];
    return $default;
};
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#1f2937;color:#fff;padding:16px 24px}
header h1{margin:0;font-size:18px}
main{max-width:760px;margin:24px auto;padding:0 16px}
.alert{background:#fef2f2;color:#DC2626;padding:10px;border-radius:6px;margin-bottom:16px;font-size:14px}
.card{background:#fff;padding:24px;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px}
h2{margin:0 0 12px;font-size:16px;color:#7c3aed}
.row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
@media(max-width:640px){.row{grid-template-columns:1fr}}
label{display:block;margin-bottom:14px;font-size:14px}
label>span.lbl{display:block;margin-bottom:4px;font-weight:600}
label .req{color:#DC2626;font-size:12px;margin-left:4px}
input,textarea{width:100%;padding:10px;border:1px solid #d1d5db;border-radius:6px;font-size:14px}
.checkbox{display:flex;gap:8px;align-items:center}
.checkbox input{width:auto}
.actions{display:flex;justify-content:space-between;gap:8px;margin-top:8px}
button,.back-btn{padding:12px 24px;border-radius:8px;font-size:14px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-block}
button{background:#7c3aed;color:#fff;border:0}
button:hover{background:#6d28d9}
.back-btn{background:#e5e7eb;color:#1f2937}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header><h1>👥 <?= e($title) ?></h1></header>
<main>
  <?php if (!empty($error)): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="POST" action="<?= e($action) ?>">
    <?= csrf_field() ?>

    <div class="card">
      <h2>基本情報</h2>
      <label><span class="lbl">会社名 <span class="req">*</span></span>
        <input type="text" name="company_name" required maxlength="200"
               value="<?= e($v('company_name', $old, $customer)) ?>"
               placeholder="例: 株式会社○○建設"></label>
      <label><span class="lbl">会社名カナ</span>
        <input type="text" name="company_kana" maxlength="200"
               value="<?= e($v('company_kana', $old, $customer)) ?>"
               placeholder="マルマルケンセツ カブシキガイシャ"></label>
      <div class="row">
        <label><span class="lbl">郵便番号</span>
          <input type="text" name="postal_code" maxlength="8"
                 value="<?= e($v('postal_code', $old, $customer)) ?>" placeholder="123-4567"></label>
        <label><span class="lbl">電話番号</span>
          <input type="text" name="phone" maxlength="20"
                 value="<?= e($v('phone', $old, $customer)) ?>" placeholder="03-0000-0000"></label>
      </div>
      <label><span class="lbl">住所</span>
        <input type="text" name="address" maxlength="500"
               value="<?= e($v('address', $old, $customer)) ?>"></label>
    </div>

    <div class="card">
      <h2>連絡先</h2>
      <div class="row">
        <label><span class="lbl">FAX番号</span>
          <input type="text" name="fax" maxlength="20"
                 value="<?= e($v('fax', $old, $customer)) ?>"></label>
        <label><span class="lbl">代表メールアドレス</span>
          <input type="email" name="email" maxlength="255"
                 value="<?= e($v('email', $old, $customer)) ?>" placeholder="info@example.jp"></label>
      </div>
    </div>

    <div class="card">
      <h2>💴 与信・支払条件</h2>
      <div class="row">
        <label><span class="lbl">与信限度額(円)</span>
          <input type="number" name="credit_limit" min="0"
                 value="<?= e((string)$v('credit_limit', $old, $customer)) ?>" placeholder="例: 1000000(空欄=与信管理なし)"></label>
        <label><span class="lbl">支払条件(自由記述)</span>
          <input type="text" name="payment_terms" maxlength="100"
                 value="<?= e($v('payment_terms', $old, $customer)) ?>" placeholder="例: 月末締め翌月末払い"></label>
      </div>
    </div>

    <div class="card">
      <h2>備考</h2>
      <label><textarea name="note" rows="3"><?= e($v('note', $old, $customer)) ?></textarea></label>
      <?php if ($isEdit): ?>
        <label class="checkbox" style="margin-top:8px;">
          <input type="checkbox" name="is_active" value="1" <?= (int)$customer['is_active'] === 1 ? 'checked' : '' ?>>
          <span>有効</span>
        </label>
      <?php endif; ?>
    </div>

    <div class="actions">
      <a href="/admin/customers<?= $isEdit ? '/' . (int)$customer['id'] : '' ?>" class="back-btn">← キャンセル</a>
      <button type="submit"><?= $isEdit ? '更新する' : '登録する' ?></button>
    </div>
  </form>

  <?php if ($isEdit): ?>
  <div class="card" style="background:#f8fafc;">
    <h2 style="font-size:14px;color:#64748b;">📊 関連データ</h2>
    <p style="font-size:13px;color:#475569;margin:0;line-height:1.8;">
      予約履歴: <strong><?= (int) $reservationCount ?> 件</strong>
    </p>
    <p style="font-size:12px;color:#94a3b8;margin:8px 0 0;">
      💡 不要になった顧客は <strong>「無効化」</strong> で非表示にできます(過去の予約は残ります)。
      <br>🏗 現場(sites)管理は <a href="/admin/customers/<?= (int)$customer['id'] ?>" style="color:#7c3aed;font-weight:700;">顧客詳細画面</a> から行います。
    </p>
  </div>
  <?php endif; ?>
</main>
</body></html>
