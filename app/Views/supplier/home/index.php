<?php
/** Supplier ダッシュボード */
declare(strict_types=1);
/** @var array $supplier */
/** @var array $orderCounts ['ordered'=>n,'received'=>n,'cancelled'=>n] */
/** @var array $invoiceCounts ['issued'=>['count'=>n,'total'=>n], ...] */
/** @var array $recentOrders */
/** @var array $recentInvoices */
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>仕入先ホーム | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f0fdfa;margin:0;color:#1f2937}
header{background:#0f766e;color:#fff;padding:16px 24px}
header h1{margin:0;font-size:18px}
header .sub{font-size:12px;opacity:.85;margin-top:2px}
main{max-width:1100px;margin:24px auto;padding:0 16px}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin-bottom:24px}
.card{background:#fff;padding:16px;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);
      border-left:5px solid #0f766e}
.card.warn{border-left-color:#f59e0b}
.card.bad{border-left-color:#DC2626}
.card.ok{border-left-color:#16a34a}
.card .label{font-size:12px;color:#6b7280;font-weight:600;letter-spacing:.05em}
.card .num{font-size:30px;font-weight:800;margin-top:4px;color:#0f766e}
.card.warn .num{color:#92400e}.card.bad .num{color:#991b1b}.card.ok .num{color:#166534}
.card .sub{font-size:11px;color:#9ca3af;margin-top:2px}
.row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
@media(max-width:780px){.row{grid-template-columns:1fr}}
.panel{background:#fff;padding:16px 18px;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06)}
.panel h2{margin:0 0 10px;font-size:15px;color:#0f766e;display:flex;align-items:center;gap:6px}
.panel .empty{color:#9ca3af;font-size:13px;padding:20px;text-align:center}
table{width:100%;border-collapse:collapse;font-size:13px}
th,td{padding:8px 6px;text-align:left;border-bottom:1px solid #e5e7eb}
th{background:#f0fdfa;font-weight:600;font-size:12px;color:#0f766e}
.num-c{text-align:right;font-variant-numeric:tabular-nums}
a{color:#0f766e;text-decoration:none}
a:hover{text-decoration:underline}
.tag{display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700}
.tag-ord{background:#fef3c7;color:#92400e}     /* 受注 */
.tag-prog{background:#dbeafe;color:#1e40af}    /* 対応中 */
.tag-rec{background:#dcfce7;color:#166534}     /* 納品完了 */
.tag-can{background:#e5e7eb;color:#6b7280}     /* 取消 */
.tag-iss{background:#fef3c7;color:#92400e}
.tag-paid{background:#dcfce7;color:#166534}
.bar-actions{display:flex;gap:10px;margin-top:14px;flex-wrap:wrap}
.btn-primary{background:#0f766e;color:#fff;padding:10px 16px;border-radius:8px;font-weight:700;
             border:0;cursor:pointer;font-size:14px}
.btn-primary:hover{background:#115e59;text-decoration:none;color:#fff}
.welcome{background:#fff;padding:14px 18px;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);
         margin-bottom:18px;border-left:5px solid #0f766e}
.welcome h2{margin:0;font-size:16px;color:#0f766e}
.welcome p{margin:4px 0 0;font-size:13px;color:#6b7280}
</style>
</head><body>
<?php require APP_PATH . '/Views/partials/supplier_toolbar.php'; ?>
<header>
  <h1>🏠 ホーム</h1>
  <div class="sub"><?= e($supplier['name'] ?? '') ?> 様</div>
</header>
<main>
  <div class="welcome">
    <h2>ようこそ、<?= e($supplier['name'] ?? '') ?> 様</h2>
    <p>このポータルでは、お取引先様からの<strong>受注内容の確認</strong>と<strong>請求書の発行</strong>を行えます。</p>
  </div>

  <div class="cards">
    <div class="card warn">
      <div class="label">📥 新規受注</div>
      <div class="num"><?= (int)$orderCounts['received'] ?></div>
      <div class="sub">未着手・対応をお願いします</div>
    </div>
    <div class="card warn" style="border-left-color:#3b82f6;">
      <div class="label">🛠 対応中</div>
      <div class="num" style="color:#1e40af;"><?= (int)$orderCounts['in_progress'] ?></div>
      <div class="sub">出荷準備中</div>
    </div>
    <div class="card ok">
      <div class="label">✅ 納品完了</div>
      <div class="num"><?= (int)$orderCounts['shipped'] ?></div>
      <div class="sub">出荷済(案件終了)</div>
    </div>
    <div class="card bad">
      <div class="label">💰 入金待ちの請求書</div>
      <div class="num"><?= (int)$invoiceCounts['issued']['count'] ?></div>
      <div class="sub">¥<?= number_format((int)$invoiceCounts['issued']['total']) ?></div>
    </div>
    <div class="card">
      <div class="label">💴 入金済の請求書</div>
      <div class="num"><?= (int)$invoiceCounts['paid']['count'] ?></div>
      <div class="sub">¥<?= number_format((int)$invoiceCounts['paid']['total']) ?></div>
    </div>
  </div>

  <div class="bar-actions">
    <a class="btn-primary" href="/supplier/orders">📥 受注一覧を見る</a>
    <a class="btn-primary" href="/supplier/invoices/create">📃 新しい請求書を作成</a>
  </div>

  <div class="row" style="margin-top:18px;">
    <section class="panel">
      <h2>📥 最近の受注</h2>
      <?php if (empty($recentOrders)): ?>
        <div class="empty">まだ受注はありません。</div>
      <?php else: ?>
        <table>
          <thead><tr><th>受注番号</th><th>受注日</th><th>状態</th><th class="num-c">合計</th></tr></thead>
          <tbody>
          <?php foreach ($recentOrders as $o): ?>
            <tr>
              <td><a href="/supplier/orders/<?= (int)$o['id'] ?>"><?= e($o['inbound_no']) ?></a></td>
              <td><?= e(date('Y-m-d', strtotime((string)$o['received_at']))) ?></td>
              <td>
                <?php
                $s = (string)$o['status'];
                $w = (string)($o['supplier_workflow_status'] ?? 'received');
                if ($s === 'cancelled')        { $cls='tag-can';  $lbl='取消'; }
                elseif ($w === 'shipped')       { $cls='tag-rec';  $lbl='納品完了'; }
                elseif ($w === 'in_progress')   { $cls='tag-prog'; $lbl='対応中'; }
                else                            { $cls='tag-ord';  $lbl='受注'; }
                ?>
                <span class="tag <?= $cls ?>"><?= $lbl ?></span>
              </td>
              <td class="num-c">¥<?= number_format((int)$o['total_amount']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>

    <section class="panel">
      <h2>📃 最近の請求書</h2>
      <?php if (empty($recentInvoices)): ?>
        <div class="empty">まだ請求書はありません。</div>
      <?php else: ?>
        <table>
          <thead><tr><th>発行日</th><th>請求書No</th><th>状態</th><th class="num-c">合計</th></tr></thead>
          <tbody>
          <?php foreach ($recentInvoices as $iv): ?>
            <tr>
              <td><?= e($iv['issued_date']) ?></td>
              <td><a href="/supplier/invoices/<?= (int)$iv['id'] ?>"><?= e((string)($iv['invoice_no'] ?? '#'.$iv['id'])) ?></a></td>
              <td>
                <?php $s = (string)$iv['status'];
                $cls = $s === 'issued' ? 'tag-iss' : ($s === 'paid' ? 'tag-paid' : 'tag-can');
                $lbl = $s === 'issued' ? '未払い' : ($s === 'paid' ? '支払済' : '取消'); ?>
                <span class="tag <?= $cls ?>"><?= $lbl ?></span>
              </td>
              <td class="num-c">¥<?= number_format((int)$iv['total_amount']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>
  </div>
</main>
</body></html>
