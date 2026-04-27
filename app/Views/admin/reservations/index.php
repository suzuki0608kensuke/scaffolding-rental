<?php
/** Admin 予約一覧 (A-03) */
declare(strict_types=1);
/** @var array $reservations */
/** @var string $status_filter */

$statusList = [
    'pending'   => ['申請中',  '#fef3c7', '#92400e'],
    'approved'  => ['承認済',  '#dcfce7', '#166534'],
    'rejected'  => ['却下',    '#fee2e2', '#991b1b'],
    'lending'   => ['貸出中',  '#dbeafe', '#1e40af'],
    'returned'  => ['返却済',  '#e5e7eb', '#374151'],
    'cancelled' => ['取消',    '#f3f4f6', '#6b7280'],
];
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>予約一覧 (管理) | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#1f2937;color:#fff;padding:16px 24px;display:flex;justify-content:space-between;align-items:center}
header h1{margin:0;font-size:18px}header a{color:#fff;text-decoration:none;font-size:14px}
main{max-width:1100px;margin:24px auto;padding:0 16px}
.card{background:#fff;padding:16px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px}
.filters a{display:inline-block;padding:6px 12px;margin-right:6px;border-radius:999px;background:#e5e7eb;color:#1f2937;text-decoration:none;font-size:13px}
.filters a.active{background:#1f2937;color:#fff}
.view-switch{display:flex;gap:6px}
.view-switch a{padding:6px 14px;background:rgba(255,255,255,.1);color:#fff;
  text-decoration:none;border-radius:6px;font-size:12px;font-weight:600;
  border:1px solid rgba(255,255,255,.2)}
.view-switch a:hover{background:rgba(255,255,255,.2);text-decoration:none;color:#fff}
.view-switch a.active{background:#fff;color:#1f2937;border-color:#fff}
table{width:100%;border-collapse:collapse;font-size:14px}
th,td{padding:10px 12px;text-align:left;border-bottom:1px solid #e5e7eb}
th{background:#f9fafb;font-weight:600;font-size:13px}
.badge{display:inline-block;padding:2px 8px;border-radius:999px;font-size:12px;font-weight:600}
a.detail{color:#2563EB;text-decoration:none}
.empty{text-align:center;color:#6b7280;padding:40px 0}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header>
  <h1>📋 予約一覧</h1>
  <div class="view-switch">
    <a href="/admin/reservations" class="active">📋 一覧表示</a>
    <a href="/admin/reservations/gantt">📊 ガント</a>
  </div>
</header>
<main>
  <div class="card">
    <div class="filters">
      <?php foreach ($statusList as $key => [$lbl,,]): ?>
        <a href="/admin/reservations?status=<?= e($key) ?>" class="<?= $status_filter === $key ? 'active' : '' ?>"><?= e($lbl) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="card">
    <?php if (empty($reservations)): ?>
      <p class="empty">該当する予約はありません。</p>
    <?php else: ?>
      <table>
        <thead><tr><th>予約番号</th><th>顧客</th><th>ステータス</th><th>期間</th><th>現場</th><th>申請日時</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($reservations as $r):
          $s = $statusList[$r['status']] ?? ['?', '#e5e7eb', '#1f2937']; ?>
          <tr>
            <td><strong><?= e($r['reservation_no']) ?></strong></td>
            <td><?= e($r['company_name'] ?? '—') ?></td>
            <td><span class="badge" style="background:<?= e($s[1]) ?>;color:<?= e($s[2]) ?>;"><?= e($s[0]) ?></span></td>
            <td><?= e($r['start_date']) ?> 〜 <?= e($r['end_date']) ?></td>
            <td><?= e($r['site_name'] ?? '—') ?></td>
            <td><?= e(substr((string) $r['created_at'], 0, 16)) ?></td>
            <td><a class="detail" href="/admin/reservations/<?= (int) $r['id'] ?>">詳細 →</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</main>
</body></html>
