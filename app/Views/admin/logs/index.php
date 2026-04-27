<?php
/** Admin 監査ログ一覧 */
declare(strict_types=1);
/** @var array $logs */
/** @var int   $total, $page, $pageSize, $totalPages */
/** @var array $filters */
/** @var array $actions */
/** @var array $targetTables */

$buildQuery = static function (array $overrides) use ($filters, $page): string {
    $q = array_merge([
        'action' => $filters['action'],
        'table'  => $filters['target_table'],
        'user_id'=> $filters['user_id'],
        'from'   => $filters['from'],
        'to'     => $filters['to'],
        'page'   => $page,
    ], $overrides);
    $q = array_filter($q, fn($v) => $v !== '' && $v !== null && $v !== 0 && $v !== '0');
    return http_build_query($q);
};

$actionColor = static function (string $a): array {
    if (str_contains($a, 'delete'))  return ['#fee2e2', '#991b1b'];
    if (str_contains($a, 'update'))  return ['#dbeafe', '#1e40af'];
    if (str_contains($a, 'create'))  return ['#dcfce7', '#166534'];
    if (str_contains($a, 'paid') || str_contains($a, 'fulfill')) return ['#fef3c7', '#92400e'];
    if (str_contains($a, 'cancel'))  return ['#e5e7eb', '#374151'];
    if (str_contains($a, 'login'))   return ['#ede9fe', '#5b21b6'];
    return ['#f1f5f9', '#475569'];
};
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>監査ログ | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#1f2937;color:#fff;padding:18px 24px}
header h1{margin:0;font-size:20px}
header .sub{font-size:12px;opacity:.7;margin-top:2px}
main{max-width:1400px;margin:24px auto;padding:0 16px}

.guide{background:#fffbeb;border-left:4px solid #f59e0b;padding:12px 16px;
  border-radius:6px;margin-bottom:14px;font-size:13px;color:#78350f;line-height:1.6}

.filter-card{background:#fff;border-radius:10px;padding:16px;box-shadow:0 1px 3px rgba(0,0,0,.05);margin-bottom:14px}
.filter-card form{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px;align-items:end}
.filter-card label{display:flex;flex-direction:column;gap:4px;font-size:12px;color:#475569;font-weight:600}
.filter-card input,.filter-card select{padding:8px 10px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;background:#fff}
.filter-card .actions{display:flex;gap:6px;align-items:end}
.filter-card button{padding:9px 16px;background:#1f2937;color:#fff;border:0;border-radius:6px;font-weight:700;font-size:13px;cursor:pointer;font-family:inherit}
.filter-card .reset{padding:9px 16px;background:#fff;color:#475569;border:1px solid #cbd5e1;border-radius:6px;font-weight:700;font-size:13px;text-decoration:none}

.summary{font-size:13px;color:#64748b;margin-bottom:10px}
.summary strong{color:#0f172a;font-weight:800;font-size:15px}

.panel{background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);overflow:hidden}
table{width:100%;border-collapse:collapse;font-size:13px}
th,td{padding:10px;text-align:left;border-bottom:1px solid #f1f5f9;vertical-align:top}
th{background:#f9fafb;color:#475569;font-weight:700;font-size:12px}
tr:hover td{background:#fafbfc}
.tag{display:inline-block;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;font-family:'SF Mono',Consolas,monospace}
.role-tag{display:inline-block;padding:1px 6px;border-radius:4px;font-size:10px;font-weight:700;margin-left:4px}
.role-admin{background:#fef3c7;color:#92400e}
.role-staff{background:#dbeafe;color:#1e40af}
.role-customer{background:#dcfce7;color:#166534}
.role-supplier{background:#d1fae5;color:#065f46}
a.detail{color:#2563EB;text-decoration:none;font-weight:700}
a.detail:hover{text-decoration:underline}
.empty{padding:60px;text-align:center;color:#9ca3af}
.tt{font-family:'SF Mono',Consolas,monospace;font-size:12px;color:#475569}
.dt{font-size:12px;color:#475569;white-space:nowrap}

.pager{display:flex;justify-content:center;gap:6px;padding:14px;border-top:1px solid #f1f5f9}
.pager a,.pager span{padding:6px 12px;border-radius:6px;text-decoration:none;font-size:13px;font-weight:600;color:#475569;background:#f9fafb;border:1px solid #e5e7eb}
.pager a:hover{background:#e5e7eb;text-decoration:none}
.pager .current{background:#1f2937;color:#fff;border-color:#1f2937}
.pager .disabled{color:#cbd5e1;pointer-events:none}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header>
  <h1>📜 監査ログ</h1>
  <div class="sub">システム上の主要な操作の追跡(INSERT のみ・改竄不可)</div>
</header>
<main>
  <div class="guide">
    💡 監査ログは <strong>admin ロールのみ閲覧可能</strong> です。
    記録された情報は変更・削除できません(設計の絶対不変条件)。トラブルシュートや内部統制にご活用ください。
  </div>

  <!-- フィルタ -->
  <div class="filter-card">
    <form method="GET" action="/admin/logs">
      <label>アクション(前方一致)
        <select name="action">
          <option value="">— すべて —</option>
          <?php foreach ($actions as $a): ?>
            <option value="<?= e((string)$a) ?>" <?= $filters['action'] === $a ? 'selected' : '' ?>><?= e((string)$a) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>対象テーブル
        <select name="table">
          <option value="">— すべて —</option>
          <?php foreach ($targetTables as $t): ?>
            <option value="<?= e((string)$t) ?>" <?= $filters['target_table'] === $t ? 'selected' : '' ?>><?= e((string)$t) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>ユーザーID
        <input type="number" name="user_id" min="1" value="<?= e((string)($filters['user_id'] ?? '')) ?>" placeholder="例: 3">
      </label>
      <label>開始日
        <input type="date" name="from" value="<?= e((string)$filters['from']) ?>">
      </label>
      <label>終了日
        <input type="date" name="to"   value="<?= e((string)$filters['to']) ?>">
      </label>
      <div class="actions">
        <button type="submit">🔍 絞込</button>
        <a class="reset" href="/admin/logs">クリア</a>
      </div>
    </form>
  </div>

  <p class="summary">該当: <strong><?= number_format($total) ?></strong> 件 / 表示: <?= count($logs) ?> 件 (<?= $page ?>/<?= $totalPages ?>ページ)</p>

  <div class="panel">
    <?php if (empty($logs)): ?>
      <div class="empty">該当する操作ログはありません。</div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th style="width:140px;">日時</th>
          <th style="width:170px;">ユーザー</th>
          <th style="width:200px;">アクション</th>
          <th>対象テーブル</th>
          <th class="num" style="width:100px;">対象ID</th>
          <th style="width:110px;">IP</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($logs as $l):
        [$bg, $fg] = $actionColor($l['action']);
      ?>
        <tr>
          <td class="dt"><?= e($l['created_at']) ?></td>
          <td>
            <?php if (!empty($l['user_name'])): ?>
              <strong><?= e($l['user_name']) ?></strong>
              <?php if (!empty($l['user_role'])): ?>
                <span class="role-tag role-<?= e($l['user_role']) ?>"><?= e($l['user_role']) ?></span>
              <?php endif; ?>
              <br><span style="font-size:11px;color:#94a3b8;"><?= e($l['user_email'] ?? '') ?></span>
            <?php else: ?>
              <span style="color:#cbd5e1;">(システム/未認証)</span>
            <?php endif; ?>
          </td>
          <td><span class="tag" style="background:<?= e($bg) ?>;color:<?= e($fg) ?>;"><?= e($l['action']) ?></span></td>
          <td class="tt"><?= e($l['target_table'] ?? '—') ?></td>
          <td class="num tt"><?= $l['target_id'] !== null ? '#' . (int)$l['target_id'] : '—' ?></td>
          <td class="tt"><?= e($l['ip_address'] ?? '—') ?></td>
          <td><a class="detail" href="/admin/logs/<?= (int)$l['id'] ?>">詳細 →</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <!-- ページャ -->
    <?php if ($totalPages > 1): ?>
    <div class="pager">
      <?php if ($page > 1): ?>
        <a href="?<?= e($buildQuery(['page' => $page - 1])) ?>">← 前</a>
      <?php else: ?>
        <span class="disabled">← 前</span>
      <?php endif; ?>

      <?php
      $start = max(1, $page - 3);
      $end   = min($totalPages, $page + 3);
      for ($p = $start; $p <= $end; $p++):
      ?>
        <?php if ($p === $page): ?>
          <span class="current"><?= $p ?></span>
        <?php else: ?>
          <a href="?<?= e($buildQuery(['page' => $p])) ?>"><?= $p ?></a>
        <?php endif; ?>
      <?php endfor; ?>

      <?php if ($page < $totalPages): ?>
        <a href="?<?= e($buildQuery(['page' => $page + 1])) ?>">次 →</a>
      <?php else: ?>
        <span class="disabled">次 →</span>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
  </div>
</main>
</body></html>
