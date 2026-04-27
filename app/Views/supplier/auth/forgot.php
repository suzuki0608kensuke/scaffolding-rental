<?php
/** Supplier パスワード再発行 申請フォーム */
declare(strict_types=1);
/** @var string|null $error */
/** @var string|null $success */
/** @var string $email */
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>パスワード再発行 | 仕入先ポータル</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#0f766e;margin:0;min-height:100vh;
     display:flex;align-items:center;justify-content:center;color:#f3f4f6;padding:16px}
.card{background:#fff;padding:32px;border-radius:12px;box-shadow:0 12px 32px rgba(0,0,0,.3);
      width:100%;max-width:480px;color:#1f2937}
h1{margin:0 0 4px;font-size:20px;text-align:center;color:#0f766e}
.badge{display:inline-block;background:#0f766e;color:#fff;font-size:11px;padding:2px 10px;
       border-radius:999px;letter-spacing:.05em;font-weight:700}
.header{text-align:center;margin-bottom:20px}
.alert{padding:12px;border-radius:6px;margin-bottom:14px;font-size:14px}
.alert.error{background:#fef2f2;color:#DC2626;border-left:4px solid #DC2626}
.alert.success{background:#dcfce7;color:#166534;border-left:4px solid #16a34a}
.guide{background:#ecfdf5;color:#065f46;padding:12px 14px;border-radius:8px;
       font-size:13px;margin-bottom:18px;border-left:4px solid #0f766e;line-height:1.6}
label{display:block;margin-bottom:14px;font-size:14px}
label>span{display:block;margin-bottom:4px;font-weight:600}
input[type=email],textarea{
    width:100%;padding:10px;border:1px solid #d1d5db;border-radius:6px;font-size:16px;
    font-family:inherit}
textarea{font-size:14px;min-height:80px}
input:focus,textarea:focus{outline:2px solid #0f766e;outline-offset:-2px}
button{width:100%;padding:14px;background:#0f766e;color:#fff;border:none;border-radius:8px;
       font-size:16px;font-weight:700;cursor:pointer;margin-top:6px}
button:hover{background:#115e59}
.hint{text-align:center;color:#6b7280;font-size:13px;margin:14px 0 0}
.hint a{color:#0f766e;font-weight:700}
</style></head><body>
<main class="card">
  <div class="header">
    <span class="badge">SUPPLIER</span>
    <h1>🔐 パスワード再発行のご依頼</h1>
  </div>

  <?php if (!empty($success)): ?>
    <div class="alert success">✓ <?= e($success) ?></div>
  <?php endif; ?>
  <?php if (!empty($error)): ?>
    <div class="alert error">⚠ <?= e($error) ?></div>
  <?php endif; ?>

  <div class="guide">
    💡 ご登録のメールアドレスを入力してご送信ください。<br>
    自社担当者にて内容を確認のうえ、新しいパスワードを<strong>お電話またはメール</strong>にてご連絡いたします
    (通常 1営業日以内)。
  </div>

  <form method="POST" action="/supplier/forgot-password" novalidate>
    <?= csrf_field() ?>
    <label>
      <span>ご登録のメールアドレス *</span>
      <input type="email" name="email" required autofocus
             value="<?= e($email ?? '') ?>"
             placeholder="例: tanto@supplier.example.jp">
    </label>
    <label>
      <span>ご連絡事項(任意)</span>
      <textarea name="message" placeholder="ご連絡先電話番号など、お伝えしたい内容があればご記入ください"></textarea>
    </label>
    <button type="submit">📨 申請を送信する</button>
  </form>

  <p class="hint">
    ← <a href="/supplier/login">ログイン画面に戻る</a>
  </p>
</main>
</body></html>
