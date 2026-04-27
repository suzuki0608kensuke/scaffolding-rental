<?php
/** Admin 顧客マスタ一覧 */
declare(strict_types=1);
/** @var array $customers */
/** @var string|null $success */
/** @var string|null $error */
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>顧客マスタ | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#1f2937;color:#fff;padding:18px 24px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px}
header h1{margin:0;font-size:20px}
.btn-new{background:#7c3aed;color:#fff;padding:10px 20px;border-radius:8px;font-weight:700;
  text-decoration:none;font-size:14px}
.btn-new:hover{background:#6d28d9;text-decoration:none;color:#fff}
main{max-width:1200px;margin:24px auto;padding:0 16px}
.success{background:#dcfce7;color:#166534;padding:12px;border-radius:6px;margin-bottom:14px;border-left:4px solid #16a34a}
.error{background:#fef2f2;color:#DC2626;padding:12px;border-radius:6px;margin-bottom:14px;border-left:4px solid #DC2626}

.search-bar{display:flex;gap:10px;margin-bottom:14px;align-items:center;flex-wrap:wrap}
.search-bar input{padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:13px;flex:1;max-width:340px}

.panel{background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);overflow:hidden}
table{width:100%;border-collapse:collapse;font-size:14px}
th,td{padding:12px;text-align:left;border-bottom:1px solid #f1f5f9;vertical-align:middle}
th{background:#f9fafb;font-weight:700;font-size:12px;color:#475569}
tr:hover td{background:#f9fafb}
tr.inactive td{opacity:.5}
.num,th.num{text-align:right;font-variant-numeric:tabular-nums}
a.detail{color:#7c3aed;text-decoration:none;font-weight:700}
a.detail:hover{text-decoration:underline}
.empty{padding:60px;text-align:center;color:#9ca3af}
.tag{display:inline-block;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700}
.tag-active{background:#dcfce7;color:#166534}
.tag-inactive{background:#fee2e2;color:#991b1b}
.code{font-family:'SF Mono',Consolas,monospace;font-size:11px;color:#94a3b8}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header>
  <h1>👥 顧客マスタ</h1>
  <a href="/admin/customers/create" class="btn-new">+ 新規顧客を登録</a>
</header>
<main>
  <?php if (!empty($success)): ?><div class="success">✓ <?= e($success) ?></div><?php endif; ?>
  <?php if (!empty($error)): ?><div class="error">⚠ <?= e($error) ?></div><?php endif; ?>

  <div class="search-bar">
    <input type="search" id="filter" placeholder="🔍 会社名・カナで絞込" oninput="filterRows()">
    <span style="font-size:13px;color:#64748b;">登録: <strong><?= count($customers) ?></strong> 社</span>
  </div>

  <div class="panel">
    <?php if (empty($customers)): ?>
      <div class="empty">顧客が登録されていません。「+ 新規顧客を登録」から追加してください。</div>
    <?php else: ?>
      <table id="cust-table">
        <thead>
          <tr>
            <th>会社名</th><th>連絡先</th><th>支払条件</th>
            <th class="num">現場</th><th class="num">予約</th><th class="num">ユーザー</th>
            <th>状態</th><th></th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($customers as $c): ?>
          <tr class="row <?= (int)$c['is_active'] === 0 ? 'inactive' : '' ?>"
              data-name="<?= e(strtolower(($c['company_name'] ?? '') . ' ' . ($c['company_kana'] ?? ''))) ?>">
            <td>
              <strong><?= e($c['company_name']) ?></strong>
              <?php if (!empty($c['company_kana'])): ?>
                <br><span class="code"><?= e($c['company_kana']) ?></span>
              <?php endif; ?>
            </td>
            <td style="font-size:12px;">
              <?= !empty($c['phone']) ? '📞 ' . e($c['phone']) . '<br>' : '' ?>
              <?= !empty($c['email']) ? '✉ ' . e($c['email']) : '' ?>
            </td>
            <td style="font-size:12px;"><?= e($c['payment_terms'] ?? '—') ?></td>
            <td class="num"><?= (int)$c['site_count'] ?></td>
            <td class="num"><?= (int)$c['reservation_count'] ?></td>
            <td class="num"><?= (int)$c['user_count'] ?></td>
            <td>
              <?php if ((int)$c['is_active'] === 1): ?>
                <span class="tag tag-active">✓ 有効</span>
              <?php else: ?>
                <span class="tag tag-inactive">✗ 無効</span>
              <?php endif; ?>
            </td>
            <td><a class="detail" href="/admin/customers/<?= (int)$c['id'] ?>">詳細 →</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</main>
<script>
function filterRows() {
  const q = document.getElementById('filter').value.trim().toLowerCase();
  document.querySelectorAll('tr.row').forEach(r => {
    r.style.display = (!q || r.dataset.name.includes(q)) ? '' : 'none';
  });
}
</script>
</body></html>
