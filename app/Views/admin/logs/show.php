<?php
/** Admin 監査ログ詳細 */
declare(strict_types=1);
/** @var array $log */

$formatJson = static function (?string $raw): string {
    if ($raw === null || $raw === '') return '';
    $decoded = json_decode($raw, true);
    if ($decoded === null) return $raw;
    return json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
};

// before vs after の差分(キーごとに変化したフィールドだけ抽出)
$diffs = [];
$before = $log['before_data'] ? json_decode($log['before_data'], true) : null;
$after  = $log['after_data']  ? json_decode($log['after_data'], true)  : null;
if (is_array($before) && is_array($after)) {
    $allKeys = array_unique(array_merge(array_keys($before), array_keys($after)));
    foreach ($allKeys as $k) {
        $b = $before[$k] ?? null;
        $a = $after[$k]  ?? null;
        if ($b !== $a) $diffs[$k] = ['before' => $b, 'after' => $a];
    }
}
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>ログ #<?= (int)$log['id'] ?> | 監査ログ</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#1f2937;color:#fff;padding:18px 24px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px}
header h1{margin:0;font-size:18px}
.back-btn{background:rgba(255,255,255,.15);color:#fff;padding:8px 14px;border-radius:8px;
  text-decoration:none;font-size:13px;border:1px solid rgba(255,255,255,.3)}
main{max-width:1100px;margin:24px auto;padding:0 16px}
.card{background:#fff;padding:20px;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px}
h2{margin:0 0 12px;font-size:15px;color:#475569}
.kv{display:grid;grid-template-columns:140px 1fr;gap:8px 16px;font-size:14px}
.kv dt{color:#64748b;font-weight:600}
.kv dd{margin:0}
.tt{font-family:'SF Mono',Consolas,monospace;font-size:13px}

.diff-table{width:100%;border-collapse:collapse;font-size:13px}
.diff-table th,.diff-table td{padding:8px 10px;border-bottom:1px solid #f1f5f9;vertical-align:top}
.diff-table th{background:#f9fafb;font-weight:700;color:#475569}
.diff-table .key{font-family:'SF Mono',Consolas,monospace;color:#5b21b6}
.diff-table .v-before{color:#991b1b;background:#fef2f2;padding:4px 8px;border-radius:4px;font-family:'SF Mono',Consolas,monospace}
.diff-table .v-after{color:#166534;background:#f0fdf4;padding:4px 8px;border-radius:4px;font-family:'SF Mono',Consolas,monospace}

pre.json{background:#0f172a;color:#e2e8f0;padding:14px;border-radius:8px;overflow-x:auto;
  font-size:12px;line-height:1.6;white-space:pre-wrap;word-break:break-all;max-height:400px;overflow-y:auto}
.tag{display:inline-block;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;font-family:'SF Mono',Consolas,monospace}
.role-tag{display:inline-block;padding:1px 6px;border-radius:4px;font-size:10px;font-weight:700;margin-left:4px}
.role-admin{background:#fef3c7;color:#92400e}
.role-staff{background:#dbeafe;color:#1e40af}
.role-customer{background:#dcfce7;color:#166534}
.role-supplier{background:#d1fae5;color:#065f46}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header>
  <h1>📜 監査ログ詳細 <span style="opacity:.6;">#<?= (int)$log['id'] ?></span></h1>
  <a class="back-btn" href="/admin/logs">← 一覧へ戻る</a>
</header>
<main>
  <div class="card">
    <h2>基本情報</h2>
    <dl class="kv">
      <dt>日時</dt><dd class="tt"><?= e($log['created_at']) ?></dd>
      <dt>アクション</dt><dd><span class="tag" style="background:#f1f5f9;color:#475569;"><?= e($log['action']) ?></span></dd>
      <dt>対象テーブル</dt><dd class="tt"><?= e($log['target_table'] ?? '—') ?></dd>
      <dt>対象ID</dt><dd class="tt"><?= $log['target_id'] !== null ? '#' . (int)$log['target_id'] : '—' ?></dd>
      <dt>実行ユーザー</dt><dd>
        <?php if (!empty($log['user_name'])): ?>
          <strong><?= e($log['user_name']) ?></strong>
          <?php if (!empty($log['user_role'])): ?>
            <span class="role-tag role-<?= e($log['user_role']) ?>"><?= e($log['user_role']) ?></span>
          <?php endif; ?>
          <br><span style="font-size:12px;color:#94a3b8;"><?= e($log['user_email'] ?? '') ?></span>
          (id=<?= (int)$log['user_id'] ?>)
        <?php else: ?>
          <span style="color:#cbd5e1;">(システム/未認証)</span>
        <?php endif; ?>
      </dd>
      <dt>IPアドレス</dt><dd class="tt"><?= e($log['ip_address'] ?? '—') ?></dd>
    </dl>
  </div>

  <?php if (!empty($diffs)): ?>
  <div class="card">
    <h2>🔀 変更差分(before → after の異なるフィールドのみ)</h2>
    <table class="diff-table">
      <thead><tr><th style="width:200px;">フィールド</th><th>変更前</th><th>変更後</th></tr></thead>
      <tbody>
      <?php foreach ($diffs as $k => $d): ?>
        <tr>
          <td class="key"><?= e((string)$k) ?></td>
          <td><span class="v-before"><?= e(is_scalar($d['before']) ? (string)$d['before'] : json_encode($d['before'], JSON_UNESCAPED_UNICODE)) ?></span></td>
          <td><span class="v-after"><?= e(is_scalar($d['after']) ? (string)$d['after'] : json_encode($d['after'], JSON_UNESCAPED_UNICODE)) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

  <div class="card">
    <h2>📋 before_data(変更前データ)</h2>
    <?php if (!empty($log['before_data'])): ?>
      <pre class="json"><?= e($formatJson($log['before_data'])) ?></pre>
    <?php else: ?>
      <p style="color:#94a3b8;font-size:13px;">(なし)</p>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>📋 after_data(変更後データ)</h2>
    <?php if (!empty($log['after_data'])): ?>
      <pre class="json"><?= e($formatJson($log['after_data'])) ?></pre>
    <?php else: ?>
      <p style="color:#94a3b8;font-size:13px;">(なし)</p>
    <?php endif; ?>
  </div>
</main>
</body></html>
