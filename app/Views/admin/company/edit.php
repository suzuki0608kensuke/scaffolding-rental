<?php
/** Admin 自社マスタ編集 */
declare(strict_types=1);
/** @var array $company */
/** @var string|null $success */
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>自社マスタ | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#1f2937;color:#fff;padding:16px 24px}
header h1{margin:0;font-size:18px}
main{max-width:880px;margin:24px auto;padding:0 16px}
.success{background:#dcfce7;color:#166534;padding:12px;border-radius:6px;margin-bottom:16px;border-left:4px solid #16a34a}
.card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px}
h2{margin:0 0 14px;font-size:16px;display:flex;align-items:center;gap:8px}
.row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
@media(max-width:640px){.row{grid-template-columns:1fr}}
label{display:block;margin-bottom:14px;font-size:14px}
label>span.lbl{display:block;margin-bottom:4px;font-weight:600}
label .req{color:#DC2626;font-size:12px;margin-left:4px}
input,select,textarea{width:100%;padding:10px;border:1px solid #d1d5db;border-radius:6px;font-size:14px}
.actions{display:flex;justify-content:flex-end;margin-top:8px}
button{background:#16A34A;color:#fff;border:0;padding:14px 28px;border-radius:8px;font-weight:700;cursor:pointer}
.help{font-size:12px;color:#6b7280;margin-top:4px}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header><h1>🏢 自社マスタ(請求書発行者情報)</h1></header>
<main>
  <?php if (!empty($success)): ?><div class="success">✓ <?= e($success) ?></div><?php endif; ?>

  <form method="POST" action="/admin/company">
    <?= csrf_field() ?>

    <div class="card">
      <h2>📇 基本情報</h2>
      <label><span class="lbl">自社名 <span class="req">*</span></span>
        <input type="text" name="name" required value="<?= e($company['name']) ?>"></label>
      <label><span class="lbl">自社名カナ</span>
        <input type="text" name="name_kana" value="<?= e($company['name_kana'] ?? '') ?>"></label>
      <div class="row">
        <label><span class="lbl">代表者氏名</span>
          <input type="text" name="representative_name" value="<?= e($company['representative_name'] ?? '') ?>"></label>
        <label><span class="lbl">適格請求書発行事業者番号</span>
          <input type="text" name="tax_registration_number" value="<?= e($company['tax_registration_number'] ?? '') ?>" placeholder="T1234567890123">
          <span class="help">インボイス制度の「T+13桁」</span>
        </label>
      </div>
    </div>

    <div class="card">
      <h2>📞 連絡先</h2>
      <div class="row">
        <label><span class="lbl">郵便番号</span>
          <input type="text" name="postal_code" value="<?= e($company['postal_code'] ?? '') ?>" placeholder="123-4567"></label>
        <label><span class="lbl">電話番号</span>
          <input type="text" name="phone" value="<?= e($company['phone'] ?? '') ?>"></label>
      </div>
      <label><span class="lbl">住所</span>
        <input type="text" name="address" value="<?= e($company['address'] ?? '') ?>"></label>
      <div class="row">
        <label><span class="lbl">FAX</span>
          <input type="text" name="fax" value="<?= e($company['fax'] ?? '') ?>"></label>
        <label><span class="lbl">メール</span>
          <input type="email" name="email" value="<?= e($company['email'] ?? '') ?>"></label>
      </div>
    </div>

    <div class="card">
      <h2>🏦 振込先(請求書フッターに記載)</h2>
      <div class="row">
        <label><span class="lbl">銀行名</span>
          <input type="text" name="bank_name" value="<?= e($company['bank_name'] ?? '') ?>" placeholder="〇〇銀行"></label>
        <label><span class="lbl">支店名</span>
          <input type="text" name="bank_branch" value="<?= e($company['bank_branch'] ?? '') ?>" placeholder="〇〇支店"></label>
      </div>
      <div class="row">
        <label><span class="lbl">口座種別</span>
          <select name="bank_account_type">
            <?php foreach (['普通','当座','貯蓄'] as $t): ?>
              <option value="<?= e($t) ?>" <?= ($company['bank_account_type'] ?? '普通') === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label><span class="lbl">口座番号</span>
          <input type="text" name="bank_account_number" value="<?= e($company['bank_account_number'] ?? '') ?>"></label>
      </div>
      <label><span class="lbl">口座名義</span>
        <input type="text" name="bank_account_holder" value="<?= e($company['bank_account_holder'] ?? '') ?>"></label>
    </div>

    <div class="card">
      <h2>📝 備考</h2>
      <label><textarea name="note" rows="3"><?= e($company['note'] ?? '') ?></textarea>
        <span class="help">請求書フッターに表示するメッセージ等</span>
      </label>
    </div>

    <div class="actions"><button type="submit">💾 保存する</button></div>
  </form>
</main>
</body></html>
