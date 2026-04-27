<?php
/** Supplier 受注一覧 */
declare(strict_types=1);
/** @var array $supplier */
/** @var array $orders */
/** @var array $counts ['received'=>n,'in_progress'=>n,'shipped'=>n,'cancelled'=>n] */
/** @var string $status */
/** @var string|null $success */
/** @var string|null $error */
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>受注一覧 | 仕入先ポータル</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f0fdfa;margin:0;color:#1f2937}
header{background:#0f766e;color:#fff;padding:16px 24px}
header h1{margin:0;font-size:18px}
main{max-width:1100px;margin:24px auto;padding:0 16px}
.tabs{display:flex;gap:6px;margin-bottom:14px;flex-wrap:wrap}
.tabs a{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:8px;
  background:#fff;color:#0f766e;font-weight:600;font-size:13px;text-decoration:none;
  border:1px solid #d1fae5}
.tabs a:hover{background:#d1fae5;text-decoration:none}
.tabs a.active{background:#0f766e;color:#fff;border-color:#0f766e}
.tabs a .b{background:rgba(0,0,0,.1);padding:1px 8px;border-radius:999px;font-size:11px;font-weight:700}
.tabs a.active .b{background:rgba(255,255,255,.25)}
.panel{background:#fff;padding:0;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);overflow:hidden}
table{width:100%;border-collapse:collapse;font-size:13px}
th,td{padding:10px;text-align:left;border-bottom:1px solid #e5e7eb}
th{background:#f0fdfa;color:#0f766e;font-weight:700;font-size:12px;letter-spacing:.05em}
tr:hover td{background:#f9fafb}
.num-c{text-align:right;font-variant-numeric:tabular-nums}
a{color:#0f766e;text-decoration:none}
a:hover{text-decoration:underline}
.tag{display:inline-block;padding:2px 10px;border-radius:999px;font-size:11px;font-weight:700}
.tag-rec  {background:#fef3c7;color:#92400e}  /* 受注 */
.tag-prog {background:#dbeafe;color:#1e40af}  /* 対応中 */
.tag-ship {background:#dcfce7;color:#166534}  /* 出荷=納品完了 */
.tag-can  {background:#e5e7eb;color:#6b7280}  /* 取消 */
.empty{padding:50px;text-align:center;color:#9ca3af}
</style></head><body>
<?php require APP_PATH . '/Views/partials/supplier_toolbar.php'; ?>
<header><h1>📥 受注一覧</h1></header>
<main>
  <?php if (!empty($success)): ?>
    <div style="background:#dcfce7;color:#166534;padding:12px 16px;border-radius:8px;
                margin-bottom:14px;border-left:4px solid #16a34a;font-weight:600;">
      ✓ <?= e($success) ?>
    </div>
  <?php endif; ?>
  <?php if (!empty($error)): ?>
    <div style="background:#fef2f2;color:#DC2626;padding:12px 16px;border-radius:8px;
                margin-bottom:14px;border-left:4px solid #DC2626;font-weight:600;">
      ⚠ <?= e($error) ?>
    </div>
  <?php endif; ?>

  <div class="tabs">
    <a href="/supplier/orders" class="<?= $status === '' ? 'active' : '' ?>">
      📋 すべて <span class="b"><?= array_sum(array_map('intval',$counts)) ?></span>
    </a>
    <a href="/supplier/orders?status=received" class="<?= $status === 'received' ? 'active' : '' ?>">
      📥 受注 <span class="b"><?= (int)$counts['received'] ?></span>
    </a>
    <a href="/supplier/orders?status=in_progress" class="<?= $status === 'in_progress' ? 'active' : '' ?>">
      🛠 対応中 <span class="b"><?= (int)$counts['in_progress'] ?></span>
    </a>
    <a href="/supplier/orders?status=shipped" class="<?= $status === 'shipped' ? 'active' : '' ?>">
      ✅ 納品完了 <span class="b"><?= (int)$counts['shipped'] ?></span>
    </a>
    <a href="/supplier/orders?status=cancelled" class="<?= $status === 'cancelled' ? 'active' : '' ?>">
      ✗ 取消 <span class="b"><?= (int)$counts['cancelled'] ?></span>
    </a>
  </div>

  <div class="panel">
    <?php if (empty($orders)): ?>
      <div class="empty">該当する受注はありません。</div>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>受注番号</th><th>受注日</th><th>納品希望日</th>
            <th class="num-c">部材種類</th><th class="num-c">合計数量</th>
            <th>状態</th><th class="num-c">合計(税抜)</th><th></th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td><strong><a href="/supplier/orders/<?= (int)$o['id'] ?>"><?= e($o['inbound_no']) ?></a></strong></td>
            <td><?= e(date('Y-m-d', strtotime((string)$o['received_at']))) ?></td>
            <td><?= e($o['expected_arrival'] ?? '—') ?></td>
            <td class="num-c"><?= (int)$o['item_count'] ?> 種</td>
            <td class="num-c"><strong><?= number_format((int)($o['total_quantity'] ?? 0)) ?></strong> <span style="color:#94a3b8;font-size:11px;">点</span></td>
            <td>
              <?php
              $s = (string)$o['status'];
              $w = (string)($o['supplier_workflow_status'] ?? 'received');
              if ($s === 'cancelled') {
                  $cls = 'tag-can';   $lbl = '取消';
              } elseif ($w === 'shipped') {
                  $cls = 'tag-ship';  $lbl = '納品完了';
              } elseif ($w === 'in_progress') {
                  $cls = 'tag-prog';  $lbl = '対応中';
              } else {
                  $cls = 'tag-rec';   $lbl = '受注';
              }
              ?>
              <span class="tag <?= $cls ?>"><?= $lbl ?></span>
            </td>
            <td class="num-c">¥<?= number_format((int)$o['total_amount']) ?></td>
            <td><a href="/supplier/orders/<?= (int)$o['id'] ?>">詳細 →</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</main>
</body></html>
