<?php
/** Customer 見積作成 STEP 1: 期間入力 (C-05) */
declare(strict_types=1);
/** @var string $start_date */
/** @var string $end_date */
/** @var string|null $error */
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>見積作成 STEP1 | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#2563EB;color:#fff;padding:16px 24px;display:flex;justify-content:space-between;align-items:center}
header h1{margin:0;font-size:18px}header a{color:#fff;text-decoration:none;font-size:14px}
main{max-width:720px;margin:24px auto;padding:0 16px}
.steps{display:flex;gap:8px;margin-bottom:16px;font-size:13px}
.steps .step{flex:1;padding:10px;background:#fff;border-radius:6px;text-align:center;color:#9ca3af}
.steps .step.active{background:#2563EB;color:#fff;font-weight:600}
.card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05)}
h2{margin:0 0 16px;font-size:16px}
.alert{padding:10px;border-radius:6px;background:#fef2f2;color:#DC2626;margin-bottom:16px;font-size:14px}
label{display:block;margin-bottom:16px}
label>span{display:block;margin-bottom:4px;font-size:13px;font-weight:600}
input[type=date]{width:100%;padding:10px;border:1px solid #d1d5db;border-radius:6px;font-size:16px}
.actions{display:flex;justify-content:flex-end;margin-top:8px}
button{padding:12px 24px;background:#2563EB;color:#fff;border:0;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer}
button:hover{background:#1d4ed8}
</style></head><body>
<?php require APP_PATH . '/Views/partials/customer_toolbar.php'; ?>
<header><h1>見積作成</h1></header>
<main>
  <div class="steps"><div class="step active">① 期間</div><div class="step">② 部材</div><div class="step">③ 料金確認</div></div>
  <div class="card">
    <h2>① 貸出期間を入力してください</h2>
    <?php if (!empty($error)): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="POST" action="/quotes/create/step1">
      <?= csrf_field() ?>
      <label><span>貸出開始日</span>
        <input type="date" name="start_date" value="<?= e($start_date) ?>" required>
      </label>
      <label><span>貸出終了日</span>
        <input type="date" name="end_date" value="<?= e($end_date) ?>" required>
      </label>
      <div class="actions"><button type="submit">次へ(部材選択) →</button></div>
    </form>
  </div>
</main>
</body></html>
