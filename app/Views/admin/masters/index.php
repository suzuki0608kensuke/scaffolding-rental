<?php
/** Admin マスタ管理ハブ */
declare(strict_types=1);
/** @var int $matCount, $matInactive, $supCount, $supInactive, $custCount, $custInactive, $companySet */
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>マスタ管理 | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#1f2937;color:#fff;padding:18px 24px}
header h1{margin:0;font-size:20px}
header .sub{font-size:12px;opacity:.7;margin-top:2px}
main{max-width:1100px;margin:24px auto;padding:0 16px}

/* 注意書き */
.warning{background:#fef3c7;color:#78350f;padding:16px 20px;border-radius:10px;
  border-left:5px solid #f59e0b;margin-bottom:24px;font-size:14px;line-height:1.7}
.warning strong{color:#92400e}

/* カード */
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:18px}
.card{background:#fff;border-radius:14px;box-shadow:0 4px 14px rgba(0,0,0,.07);
  padding:24px;text-decoration:none;color:#1f2937;display:flex;flex-direction:column;
  transition:transform .15s, box-shadow .15s;border-top:6px solid #e5e7eb}
.card:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(0,0,0,.12);text-decoration:none}
.card.material{border-top-color:#2563EB}
.card.supplier{border-top-color:#0f766e}
.card.customer{border-top-color:#7c3aed}
.card.company{border-top-color:#dc2626}

.card-icon{font-size:42px;margin-bottom:6px;line-height:1}
.card-title{font-size:18px;font-weight:800;margin:0 0 6px;color:#1f2937}
.card-desc{font-size:13px;color:#64748b;margin:0 0 14px;line-height:1.7;flex:1}
.card-stats{display:flex;gap:16px;font-size:12px;color:#64748b;margin-bottom:14px}
.card-stats strong{color:#1f2937;font-size:16px;font-weight:800}
.card-stats .inactive{color:#dc2626}
.card-go{display:inline-block;padding:10px 18px;background:#1f2937;color:#fff;
  border-radius:8px;font-weight:700;font-size:13px;text-align:center;margin-top:auto}
.card.material .card-go{background:#2563EB}
.card.supplier .card-go{background:#0f766e}
.card.customer .card-go{background:#7c3aed}
.card.company  .card-go{background:#dc2626}

.flow-note{margin-top:24px;background:#eff6ff;border-left:4px solid #2563EB;
  padding:14px 18px;border-radius:8px;font-size:13px;color:#1e3a8a;line-height:1.7}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header>
  <h1>⚙ マスタ管理</h1>
  <div class="sub">部材 / 仕入先 / 自社情報の登録・編集</div>
</header>
<main>

  <div class="warning">
    ⚠️ <strong>マスタは取扱注意です。</strong>
    すでに発注・予約・請求書で利用されているデータを編集・削除すると、過去の記録に影響することがあります。
    変更は <strong>管理者(admin ロール)権限で慎重に</strong>行ってください。
    <br>※ 通常の業務(発注・入荷・予約承認など)は <a href="/admin" style="color:#92400e;font-weight:700;">ダッシュボード</a> から行います。
  </div>

  <div class="cards">

    <!-- 部材マスタ -->
    <a class="card material" href="/admin/materials">
      <div class="card-icon">📦</div>
      <h2 class="card-title">部材マスタ</h2>
      <p class="card-desc">
        足場部材(支柱・ブラケット・踏板等)の名称・規格・在庫数・単価を登録します。
        画像、保管場所、QRコード対応。
      </p>
      <div class="card-stats">
        <span>有効: <strong><?= number_format($matCount) ?></strong> 件</span>
        <?php if ($matInactive > 0): ?>
          <span>無効: <strong class="inactive"><?= number_format($matInactive) ?></strong> 件</span>
        <?php endif; ?>
      </div>
      <span class="card-go">📦 部材マスタを開く →</span>
    </a>

    <!-- 顧客マスタ -->
    <a class="card customer" href="/admin/customers">
      <div class="card-icon">👥</div>
      <h2 class="card-title">顧客マスタ</h2>
      <p class="card-desc">
        顧客企業の情報・支払条件・与信限度額を管理します。
        現場(sites)・ログインユーザーも顧客ごとに紐付けて管理できます。
      </p>
      <div class="card-stats">
        <span>有効: <strong><?= number_format($custCount) ?></strong> 社</span>
        <?php if ($custInactive > 0): ?>
          <span>無効: <strong class="inactive"><?= number_format($custInactive) ?></strong> 社</span>
        <?php endif; ?>
      </div>
      <span class="card-go">👥 顧客マスタを開く →</span>
    </a>

    <!-- 仕入先マスタ -->
    <a class="card supplier" href="/admin/suppliers">
      <div class="card-icon">🏢</div>
      <h2 class="card-title">仕入先マスタ</h2>
      <p class="card-desc">
        仕入先の情報・支払条件(都度払い/締め日払い)、取扱部材、専用ポータル ID を管理します。
      </p>
      <div class="card-stats">
        <span>有効: <strong><?= number_format($supCount) ?></strong> 社</span>
        <?php if ($supInactive > 0): ?>
          <span>無効: <strong class="inactive"><?= number_format($supInactive) ?></strong> 社</span>
        <?php endif; ?>
      </div>
      <span class="card-go">🏢 仕入先マスタを開く →</span>
    </a>

    <!-- 自社マスタ -->
    <a class="card company" href="/admin/company">
      <div class="card-icon">⚙</div>
      <h2 class="card-title">自社マスタ</h2>
      <p class="card-desc">
        自社名・住所・適格請求書番号・振込先銀行口座など、請求書の発行者情報を設定します。
      </p>
      <div class="card-stats">
        <?php if ($companySet > 0): ?>
          <span>状態: <strong style="color:#16a34a;">✓ 登録済</strong></span>
        <?php else: ?>
          <span>状態: <strong style="color:#dc2626;">⚠ 未登録</strong></span>
        <?php endif; ?>
      </div>
      <span class="card-go">⚙ 自社情報を開く →</span>
    </a>

  </div>

  <div class="flow-note">
    💡 <strong>マスタを使った業務フロー:</strong>
    <br>① 部材マスタに在庫を登録 → ② 仕入先マスタで取扱部材を紐付け → ③ <a href="/admin/inbound/create" style="color:#2563EB;font-weight:700;">📥 入荷</a> から発注 → ④ 仕入先が出荷・請求書を発行 → ⑤ 自社で支払処理
  </div>

</main>
</body></html>
