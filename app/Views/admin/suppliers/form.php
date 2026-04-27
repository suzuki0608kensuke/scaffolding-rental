<?php
/** Admin 仕入先 新規/編集フォーム */
declare(strict_types=1);
/** @var string $mode */
/** @var array|null $supplier */
/** @var array $old */
/** @var string|null $error */

$isEdit = ($mode === 'edit');
$action = $isEdit ? '/admin/suppliers/' . (int) $supplier['id'] . '/edit' : '/admin/suppliers';
$title  = $isEdit ? '仕入先編集' : '新規仕入先登録';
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
header{background:#1f2937;color:#fff;padding:16px 24px;display:flex;justify-content:space-between;align-items:center}
header h1{margin:0;font-size:18px}
main{max-width:760px;margin:24px auto;padding:0 16px}
.alert{background:#fef2f2;color:#DC2626;padding:10px;border-radius:6px;margin-bottom:16px;font-size:14px}
.card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px}
h2{margin:0 0 12px;font-size:16px}
.row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
@media(max-width:640px){.row{grid-template-columns:1fr}}
label{display:block;margin-bottom:14px;font-size:14px}
label>span.lbl{display:block;margin-bottom:4px;font-weight:600}
label .req{color:#DC2626;font-size:12px;margin-left:4px}
input,textarea{width:100%;padding:10px;border:1px solid #d1d5db;border-radius:6px;font-size:14px}
.checkbox{display:flex;gap:8px;align-items:center}
.checkbox input{width:auto}
.actions{display:flex;justify-content:space-between;gap:8px;margin-top:8px}
button,.back-btn{padding:12px 24px;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block}
button{background:#16A34A;color:#fff;border:0}
.back-btn{background:#e5e7eb;color:#1f2937}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header><h1><?= e($title) ?></h1></header>
<main>
  <?php if (!empty($error)): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="POST" action="<?= e($action) ?>">
    <?= csrf_field() ?>
    <div class="card">
      <h2>基本情報</h2>
      <label><span class="lbl">仕入先名 <span class="req">*</span></span>
        <input type="text" name="name" required maxlength="200" value="<?= e($v('name', $old, $supplier)) ?>" placeholder="例: 足場部材商事 株式会社"></label>
      <label><span class="lbl">仕入先名カナ</span>
        <input type="text" name="name_kana" maxlength="200" value="<?= e($v('name_kana', $old, $supplier)) ?>" placeholder="アシバブザイショウジ カブシキガイシャ"></label>
      <div class="row">
        <label><span class="lbl">郵便番号</span>
          <input type="text" name="postal_code" maxlength="8" value="<?= e($v('postal_code', $old, $supplier)) ?>" placeholder="123-4567"></label>
        <label><span class="lbl">電話番号</span>
          <input type="text" name="phone" maxlength="20" value="<?= e($v('phone', $old, $supplier)) ?>" placeholder="03-0000-0000"></label>
      </div>
      <label><span class="lbl">住所</span>
        <input type="text" name="address" maxlength="500" value="<?= e($v('address', $old, $supplier)) ?>"></label>
    </div>
    <div class="card">
      <h2>担当者・連絡先</h2>
      <div class="row">
        <label><span class="lbl">担当者氏名</span>
          <input type="text" name="contact_name" maxlength="100" value="<?= e($v('contact_name', $old, $supplier)) ?>"></label>
        <label><span class="lbl">FAX番号</span>
          <input type="text" name="fax" maxlength="20" value="<?= e($v('fax', $old, $supplier)) ?>"></label>
      </div>
      <label><span class="lbl">メールアドレス</span>
        <input type="email" name="email" maxlength="255" value="<?= e($v('email', $old, $supplier)) ?>"></label>
      <label><span class="lbl">支払条件(自由記述・メモ)</span>
        <input type="text" name="payment_terms" maxlength="100" value="<?= e($v('payment_terms', $old, $supplier)) ?>" placeholder="例: 月末締め翌月末払い"></label>
    </div>

    <div class="card">
      <h2>💴 支払方法(構造化・支払期日自動算出に使用)</h2>
      <label><span class="lbl">支払タイプ</span>
        <select name="payment_method">
          <option value="closing_date"     <?= ($v('payment_method', $old, $supplier, 'closing_date') === 'closing_date') ? 'selected' : '' ?>>締め日払い(月次まとめ)</option>
          <option value="per_transaction"  <?= ($v('payment_method', $old, $supplier, '') === 'per_transaction') ? 'selected' : '' ?>>都度払い(個別振込)</option>
        </select>
      </label>
      <div class="row">
        <label><span class="lbl">締め日</span>
          <select name="closing_day">
            <option value="">—</option>
            <?php for ($d=1; $d<=31; $d++): ?>
              <option value="<?= $d ?>" <?= ((int)$v('closing_day', $old, $supplier, 31) === $d) ? 'selected' : '' ?>><?= $d === 31 ? '月末' : $d.'日' ?></option>
            <?php endfor; ?>
          </select>
        </label>
        <label><span class="lbl">支払月</span>
          <select name="payment_offset_month">
            <option value="0" <?= ((int)$v('payment_offset_month', $old, $supplier, 1) === 0) ? 'selected' : '' ?>>当月</option>
            <option value="1" <?= ((int)$v('payment_offset_month', $old, $supplier, 1) === 1) ? 'selected' : '' ?>>翌月</option>
            <option value="2" <?= ((int)$v('payment_offset_month', $old, $supplier, 1) === 2) ? 'selected' : '' ?>>翌々月</option>
          </select>
        </label>
        <label><span class="lbl">支払日</span>
          <select name="payment_day">
            <option value="">—</option>
            <?php for ($d=1; $d<=31; $d++): ?>
              <option value="<?= $d ?>" <?= ((int)$v('payment_day', $old, $supplier, 31) === $d) ? 'selected' : '' ?>><?= $d === 31 ? '月末' : $d.'日' ?></option>
            <?php endfor; ?>
          </select>
        </label>
      </div>
      <p style="font-size:12px;color:#6b7280;margin:0;">💡 例: 「月末締め翌月末払い」なら 締め日=月末 / 支払月=翌月 / 支払日=月末</p>
    </div>
    <div class="card">
      <h2>備考</h2>
      <label><textarea name="note" rows="3"><?= e($v('note', $old, $supplier)) ?></textarea></label>
      <?php if ($isEdit): ?>
        <label class="checkbox" style="margin-top:8px;">
          <input type="checkbox" name="is_active" value="1" <?= (int)$supplier['is_active'] === 1 ? 'checked' : '' ?>>
          <span>有効</span>
        </label>
      <?php endif; ?>
    </div>

    <?php if (!$isEdit): ?>
    <!-- 仕入先ポータル ID 同時発行(任意) -->
    <div class="card" style="background:#ecfdf5;border:2px dashed #86efac;">
      <h2 style="color:#065f46;">🔑 仕入先ポータル専用 ID(同時発行・任意)</h2>
      <p style="font-size:13px;color:#065f46;margin:0 0 12px;">
        この仕入先専用のログイン ID を <strong>同時に発行</strong> できます。発行すると、仕入先側が
        <a href="/supplier/login" target="_blank" style="color:#0f766e;font-weight:700;">/supplier/login</a>
        から自社の発注を確認・請求書を発行できるようになります。
        <br>※ 後から詳細画面でも発行可能です。
      </p>
      <label class="checkbox" style="margin-bottom:14px;">
        <input type="checkbox" name="issue_user" value="1" id="issue-user" onchange="togglePortalUser()">
        <span style="font-weight:700;">この仕入先の専用 ID を同時に発行する</span>
      </label>
      <div id="portal-user-fields" style="display:none;">
        <div class="row">
          <label><span class="lbl">担当者名 <span class="req">*</span></span>
            <input type="text" name="user_name" placeholder="例: 山田 太郎"
                   value="<?= e((string)($old['user_name'] ?? '')) ?>"></label>
          <label><span class="lbl">ログイン用メール <span class="req">*</span></span>
            <input type="email" name="user_email" placeholder="例: tanto@supplier.example.jp"
                   value="<?= e((string)($old['user_email'] ?? '')) ?>"></label>
        </div>
        <p style="font-size:12px;color:#065f46;margin:0;">
          🔐 パスワードは <strong>自動生成(12文字)</strong> され、登録完了後の画面に <strong>1度だけ</strong> 表示されます。
        </p>
      </div>
    </div>
    <?php endif; ?>

    <div class="actions">
      <a href="/admin/suppliers" class="back-btn">← キャンセル</a>
      <button type="submit"><?= $isEdit ? '更新する' : '登録する' ?></button>
    </div>
  </form>

  <?php if ($isEdit): ?>
  <!-- 補足情報(取扱部材数・入荷履歴数) -->
  <div class="card" style="background:#f8fafc;">
    <h2 style="font-size:14px;color:#64748b;">📊 関連データ</h2>
    <p style="font-size:13px;color:#475569;margin:0;line-height:1.8;">
      取扱部材マッピング: <strong><?= (int) $materialCount ?> 件</strong> /
      入荷履歴: <strong><?= (int) $inboundCount ?> 件</strong>
    </p>
    <p style="font-size:12px;color:#94a3b8;margin:8px 0 0;">
      💡 不要になった仕入先は左下の <strong>「無効化」</strong> ボタンで非表示にできます(論理削除・後で復元可能)。
      <br>🔑 専用 ID(ログイン)の発行・パスワード再発行は <a href="/admin/suppliers/<?= (int)$supplier['id'] ?>" style="color:#2563EB;font-weight:700;">仕入先詳細画面</a> で行えます。
    </p>
  </div>
  <?php endif; ?>

  <?php if (!$isEdit): ?>
  <script>
  function togglePortalUser() {
    const on = document.getElementById('issue-user').checked;
    document.getElementById('portal-user-fields').style.display = on ? '' : 'none';
    document.querySelector('input[name="user_name"]').required = on;
    document.querySelector('input[name="user_email"]').required = on;
  }
  </script>
  <?php endif; ?>
</main>
</body></html>
