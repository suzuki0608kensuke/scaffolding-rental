<?php
/** Customer 見積作成 STEP 2: 部材選択 (C-05) */
declare(strict_types=1);
/** @var string $start_date */
/** @var string $end_date */
/** @var array $stock */
/** @var array $selected */
/** @var int $transport_fee */
/** @var string|null $error */
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>見積作成 STEP2 | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#2563EB;color:#fff;padding:16px 24px;display:flex;justify-content:space-between;align-items:center}
header h1{margin:0;font-size:18px}header a{color:#fff;text-decoration:none;font-size:14px}
main{max-width:960px;margin:24px auto;padding:0 16px}
.steps{display:flex;gap:8px;margin-bottom:16px;font-size:13px}
.steps .step{flex:1;padding:10px;background:#fff;border-radius:6px;text-align:center;color:#9ca3af}
.steps .step.done{background:#16A34A;color:#fff}.steps .step.active{background:#2563EB;color:#fff;font-weight:600}
.card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px}
h2{margin:0 0 8px;font-size:16px}
.period{font-size:13px;color:#6b7280;margin:0 0 16px}
.alert{padding:10px;border-radius:6px;background:#fef2f2;color:#DC2626;margin-bottom:16px;font-size:14px}
table{width:100%;border-collapse:collapse;font-size:14px}
th,td{padding:8px 12px;text-align:left;border-bottom:1px solid #e5e7eb}
th{background:#f9fafb;font-weight:600;font-size:13px}
td.num{text-align:right;font-variant-numeric:tabular-nums}
input[type=number]{width:80px;padding:6px;border:1px solid #d1d5db;border-radius:6px;font-size:14px;text-align:right}
.transport{display:flex;align-items:center;gap:12px;font-size:14px}
.transport input{width:120px;padding:8px;border:1px solid #d1d5db;border-radius:6px;text-align:right}
.actions{display:flex;justify-content:space-between;gap:8px;margin-top:16px;flex-wrap:wrap}
.actions-right{display:flex;gap:8px;flex-wrap:wrap}
button,.back-btn{padding:10px 20px;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block}
button{background:#2563EB;color:#fff;border:0}button:hover{background:#1d4ed8}
.back-btn{background:#e5e7eb;color:#1f2937}
.warn{color:#D97706}.ng{color:#DC2626}
/* クリアボタン専用スタイル */
.clear-btn{
    background:#fff !important;color:#DC2626 !important;
    border:2px solid #fca5a5 !important;
    font-weight:700 !important;cursor:pointer;
}
.clear-btn:hover{background:#fef2f2 !important;border-color:#ef4444 !important}
.clear-bar{
    display:flex;justify-content:flex-end;align-items:center;gap:12px;
    margin-bottom:12px;
}
.clear-bar .hint{font-size:12px;color:#6b7280}
</style></head><body>
<?php require APP_PATH . '/Views/partials/customer_toolbar.php'; ?>
<header><h1>見積作成</h1></header>
<main>
  <div class="steps">
    <div class="step done">✓ 期間</div>
    <div class="step active">② 部材</div>
    <div class="step">③ 料金確認</div>
  </div>
  <?php if (!empty($error)): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>

  <form method="POST" action="/quotes/create/step2" id="step2-form">
    <?= csrf_field() ?>

    <div class="card">
      <h2>② 部材と数量を入力してください</h2>
      <p class="period">対象期間: <strong><?= e($start_date) ?></strong> 〜 <strong><?= e($end_date) ?></strong></p>

      <?php if (!empty($stock)): ?>
      <!-- 上部クリアバー -->
      <div class="clear-bar">
        <span class="hint">入力した数量をすべて 0 に戻します</span>
        <button type="button" class="clear-btn" onclick="clearAllQuantities()">🗑 すべてクリア</button>
      </div>
      <?php endif; ?>

      <?php if (empty($stock)): ?>
        <p>部材が登録されていません。管理者に問い合わせてください。</p>
      <?php else: ?>
        <table>
          <thead><tr>
            <th style="width:60px;">画像</th>
            <th>カテゴリ</th><th>部材名</th>
            <th class="num">単価/日</th><th class="num">利用可能</th><th class="num">数量</th>
          </tr></thead>
          <tbody>
          <?php foreach ($stock as $row): ?>
            <?php
              $mid = (int) $row['id'];
              $cur = (int) ($selected[$mid] ?? 0);
              $availClass = $row['available'] <= 0 ? 'ng' : ($row['available'] < $row['total_stock'] * 0.2 ? 'warn' : '');
            ?>
            <tr>
              <td><?= material_thumb($row['image_path'] ?? null, $row['category'] ?? null, 48) ?></td>
              <td><?= e($row['category'] ?? '—') ?></td>
              <td><?= e($row['name']) ?></td>
              <td class="num">¥<?= number_format((int)$row['default_price_per_day']) ?></td>
              <td class="num <?= $availClass ?>"><?= e((string)$row['available']) ?> <?= e($row['unit']) ?></td>
              <td class="num">
                <input type="number" name="quantities[<?= $mid ?>]" min="0" max="<?= (int)$row['available'] ?>"
                       value="<?= $cur ?>">
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <div class="card">
      <h2>運搬費</h2>
      <div class="transport">
        <label>金額(円):</label>
        <input type="number" name="transport_fee" min="0" value="<?= (int) $transport_fee ?>">
      </div>
      <p style="font-size:12px;color:#6b7280;margin-top:8px;">
        ※ 現在は一律 ¥5,000(テスト用)。本番では現場までの距離に応じて自動計算予定。
      </p>
    </div>

    <div class="actions">
      <a href="/quotes/create" class="back-btn">← 戻る</a>
      <div class="actions-right">
        <button type="button" class="clear-btn" onclick="clearAllQuantities()">🗑 すべてクリア</button>
        <button type="submit">次へ(料金を確認) →</button>
      </div>
    </div>
  </form>

  <script>
  function clearAllQuantities() {
    if (!confirm('入力した数量と運搬費をすべて初期値に戻します。よろしいですか?')) return;
    // 部材数量をすべて 0 に
    document.querySelectorAll('#step2-form input[name^="quantities["]').forEach(input => {
      input.value = 0;
    });
    // 運搬費をデフォルト(5000)に戻す
    const transport = document.querySelector('#step2-form input[name="transport_fee"]');
    if (transport) transport.value = 5000;
    // 分かりやすく最上部にスクロール
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }
  </script>
</main>
</body></html>
