<?php
/** Supplier 請求書一覧 */
declare(strict_types=1);
/** @var array $invoices */
/** @var array $counts */
/** @var string $status */
/** @var string|null $success */
/** @var string|null $error */
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>請求書一覧 | 仕入先ポータル</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f0fdfa;margin:0;color:#1f2937}
header{background:#0f766e;color:#fff;padding:16px 24px;display:flex;
  justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap}
header h1{margin:0;font-size:18px}
.btn-new{background:#fff;color:#0f766e;padding:10px 18px;border-radius:8px;font-weight:700;
  text-decoration:none;font-size:14px}
.btn-new:hover{background:#d1fae5;text-decoration:none;color:#0f766e}
main{max-width:1100px;margin:24px auto;padding:0 16px}
.success{background:#dcfce7;color:#166534;padding:12px;border-radius:6px;margin-bottom:14px;
  border-left:4px solid #16a34a}
.error{background:#fef2f2;color:#DC2626;padding:12px;border-radius:6px;margin-bottom:14px;
  border-left:4px solid #DC2626}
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
th{background:#f0fdfa;color:#0f766e;font-weight:700;font-size:12px}
tr:hover td{background:#f9fafb}
.num-c{text-align:right;font-variant-numeric:tabular-nums}
a{color:#0f766e;text-decoration:none}
a:hover{text-decoration:underline}
.tag{display:inline-block;padding:2px 10px;border-radius:999px;font-size:11px;font-weight:700}
.tag-iss{background:#fef3c7;color:#92400e}
.tag-paid{background:#dcfce7;color:#166534}
.tag-can{background:#e5e7eb;color:#6b7280}
.empty{padding:50px;text-align:center;color:#9ca3af}
</style></head><body>
<?php require APP_PATH . '/Views/partials/supplier_toolbar.php'; ?>
<header>
  <h1>📃 請求書一覧</h1>
  <a class="btn-new" href="/supplier/invoices/create">＋ 新しい請求書を作成</a>
</header>
<main>
  <?php if (!empty($success)): ?><div class="success">✓ <?= e($success) ?></div><?php endif; ?>
  <?php if (!empty($error)): ?><div class="error">⚠ <?= e($error) ?></div><?php endif; ?>

  <div class="tabs">
    <a href="/supplier/invoices" class="<?= $status === '' ? 'active' : '' ?>">
      📋 すべて <span class="b"><?= (int)$counts['issued']['count'] + (int)$counts['paid']['count'] + (int)$counts['cancelled']['count'] ?></span>
    </a>
    <a href="/supplier/invoices?status=issued" class="<?= $status === 'issued' ? 'active' : '' ?>">
      ⏳ 入金待ち <span class="b"><?= (int)$counts['issued']['count'] ?></span>
    </a>
    <a href="/supplier/invoices?status=paid" class="<?= $status === 'paid' ? 'active' : '' ?>">
      ✅ 入金済 <span class="b"><?= (int)$counts['paid']['count'] ?></span>
    </a>
    <a href="/supplier/invoices?status=cancelled" class="<?= $status === 'cancelled' ? 'active' : '' ?>">
      ✗ 取消 <span class="b"><?= (int)$counts['cancelled']['count'] ?></span>
    </a>
  </div>

  <div class="panel">
    <?php if (empty($invoices)): ?>
      <div class="empty">該当する請求書はありません。</div>
    <?php else: ?>
      <table>
        <thead><tr>
          <th>発行日</th><th>請求書No</th><th>支払期日</th>
          <th>状態</th><th class="num-c">合計(税込)</th><th></th>
        </tr></thead>
        <tbody>
        <?php $today = date('Y-m-d');
        foreach ($invoices as $iv):
          $st = (string)$iv['status'];
          $cls = $st === 'issued' ? 'tag-iss' : ($st === 'paid' ? 'tag-paid' : 'tag-can');
          $lbl = $st === 'issued' ? '入金待ち' : ($st === 'paid' ? '入金済' : '取消');
          $isOverdue = $st === 'issued' && $iv['due_date'] <= $today;
        ?>
          <tr>
            <td><?= e($iv['issued_date']) ?></td>
            <td><strong><a href="/supplier/invoices/<?= (int)$iv['id'] ?>"><?= e((string)($iv['invoice_no'] ?? '#'.$iv['id'])) ?></a></strong></td>
            <td><?= e($iv['due_date']) ?>
              <?php if ($isOverdue): ?><span style="color:#DC2626;font-weight:700;">⚠ 期日超過</span><?php endif; ?>
            </td>
            <td><span class="tag <?= $cls ?>"><?= $lbl ?></span></td>
            <td class="num-c"><strong>¥<?= number_format((int)$iv['total_amount']) ?></strong></td>
            <td><a href="/supplier/invoices/<?= (int)$iv['id'] ?>">詳細 →</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</main>
</body></html>
