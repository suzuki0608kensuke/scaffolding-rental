<?php
/** Admin パスワードリセット申請 一覧 */
declare(strict_types=1);
/** @var array $requests */
/** @var string $status */
/** @var array|null $newPassword */
/** @var string|null $success */
/** @var string|null $error */

$lbl = [
    'pending'   => ['未対応',  '#fef3c7', '#92400e'],
    'fulfilled' => ['対応済',  '#dcfce7', '#166534'],
    'cancelled' => ['取消',    '#e5e7eb', '#6b7280'],
    'expired'   => ['期限切れ','#fce7f3', '#9d174d'],
];
$counts = ['pending'=>0,'fulfilled'=>0,'cancelled'=>0,'expired'=>0];
foreach ($requests as $r) { $counts[$r['status']] = ($counts[$r['status']] ?? 0) + 1; }
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>パスワードリセット申請 | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#1f2937;color:#fff;padding:16px 24px}
header h1{margin:0;font-size:18px}
main{max-width:1200px;margin:24px auto;padding:0 16px}
.success{background:#dcfce7;color:#166534;padding:12px;border-radius:6px;margin-bottom:14px;border-left:4px solid #16a34a}
.error{background:#fef2f2;color:#DC2626;padding:12px;border-radius:6px;margin-bottom:14px;border-left:4px solid #DC2626}

.pw-box{background:#fef3c7;border-left:4px solid #f59e0b;padding:14px 18px;
        border-radius:10px;margin-bottom:16px}
.pw-box .ttl{font-size:13px;color:#78350f;font-weight:700;margin-bottom:8px}
.pw-box code{background:#fff;padding:5px 12px;border-radius:4px;border:1px solid #fcd34d;
             font-size:15px;font-weight:700}
.pw-box .copy{margin-left:8px;padding:6px 12px;background:#f59e0b;color:#fff;border:0;
              border-radius:6px;font-weight:700;cursor:pointer;font-size:12px}
.pw-box table{width:auto;font-size:14px}
.pw-box td{padding:4px 12px 4px 0;color:#78350f}

.tabs{display:flex;gap:6px;margin-bottom:14px;flex-wrap:wrap}
.tabs a{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:8px;
  background:#fff;color:#374151;font-weight:600;font-size:13px;text-decoration:none;
  border:1px solid #e5e7eb}
.tabs a:hover{background:#f3f4f6;text-decoration:none}
.tabs a.active{background:#1f2937;color:#fff;border-color:#1f2937}
.tabs a .b{background:rgba(0,0,0,.08);padding:1px 8px;border-radius:999px;font-size:11px;font-weight:700}
.tabs a.active .b{background:rgba(255,255,255,.25)}

.guide{background:#eff6ff;border-left:4px solid #2563EB;padding:12px 16px;
       border-radius:6px;margin-bottom:14px;font-size:13px;color:#1e3a8a;line-height:1.7}

.panel{background:#fff;padding:0;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);overflow:hidden}
table{width:100%;border-collapse:collapse;font-size:13px}
th,td{padding:10px;text-align:left;border-bottom:1px solid #e5e7eb;vertical-align:middle}
th{background:#f9fafb;color:#374151;font-weight:700;font-size:12px}
tr:hover td{background:#f9fafb}
.tag{display:inline-block;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700}
.empty{padding:50px;text-align:center;color:#9ca3af}
.act-btns{display:flex;gap:6px}
.btn-mini{padding:8px 14px;border:0;border-radius:6px;font-size:12px;font-weight:700;cursor:pointer;font-family:inherit}
.btn-fulfill{background:#16A34A;color:#fff}
.btn-cancel{background:#fff;color:#DC2626;border:1px solid #fca5a5}
.warn-no-user{font-size:11px;color:#dc2626;font-weight:700}
.message-cell{font-size:12px;color:#475569;max-width:240px;white-space:pre-wrap;line-height:1.5}
form.inline{margin:0;display:inline}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header><h1>🔐 パスワードリセット申請</h1></header>
<main>
  <?php if (!empty($success)): ?><div class="success">✓ <?= e($success) ?></div><?php endif; ?>
  <?php if (!empty($error)): ?><div class="error">⚠ <?= e($error) ?></div><?php endif; ?>

  <?php if (!empty($newPassword)): ?>
  <div class="pw-box">
    <div class="ttl">🔐 新しいパスワードを発行しました(この画面を離れると確認できなくなります)</div>
    <table>
      <tr><td>メール(ログイン ID)</td>
          <td><code><?= e($newPassword['email']) ?></code></td></tr>
      <tr><td>新パスワード</td>
          <td><code><?= e($newPassword['password']) ?></code>
              <button class="copy" type="button"
                      onclick="navigator.clipboard.writeText('<?= e($newPassword['password']) ?>');this.textContent='✓ コピー済';">📋 コピー</button>
          </td></tr>
    </table>
    <div style="font-size:12px;color:#78350f;margin-top:8px;">
      📞 上記を仕入先へ <strong>お電話 または メール</strong> で安全にお伝えください。
    </div>
  </div>
  <?php endif; ?>

  <div class="guide">
    💡 仕入先がログインパスワードを忘れた場合の申請が一覧表示されます。<br>
    申請を確認のうえ「✅ 新パスワード発行」を押すと、<strong>新パスワードが画面に1度だけ表示</strong>されます。
    その値を仕入先へお電話/メールでお伝えください。
  </div>

  <div class="tabs">
    <a href="/admin/password-resets?status=pending" class="<?= $status === 'pending' ? 'active' : '' ?>">
      ⏳ 未対応 <span class="b"><?= $status === 'pending' ? count($requests) : '?' ?></span>
    </a>
    <a href="/admin/password-resets?status=fulfilled" class="<?= $status === 'fulfilled' ? 'active' : '' ?>">
      ✅ 対応済
    </a>
    <a href="/admin/password-resets?status=cancelled" class="<?= $status === 'cancelled' ? 'active' : '' ?>">
      ✗ 取消
    </a>
    <a href="/admin/password-resets?status=expired" class="<?= $status === 'expired' ? 'active' : '' ?>">
      ⌛ 期限切れ
    </a>
    <a href="/admin/password-resets?status=" class="<?= $status === '' ? 'active' : '' ?>">
      📋 すべて
    </a>
  </div>

  <div class="panel">
    <?php if (empty($requests)): ?>
      <div class="empty">該当する申請はありません。</div>
    <?php else: ?>
    <table>
      <thead><tr>
        <th>申請日時</th>
        <th>メール</th>
        <th>仕入先</th>
        <th>状態</th>
        <th>連絡事項</th>
        <th style="width:240px;">操作 / 対応情報</th>
      </tr></thead>
      <tbody>
      <?php foreach ($requests as $r):
        $st = $lbl[$r['status']] ?? ['?', '#e5e7eb', '#6b7280'];
      ?>
        <tr>
          <td style="font-size:12px;"><?= e($r['requested_at']) ?></td>
          <td>
            <code><?= e($r['email']) ?></code>
            <?php if (empty($r['user_id'])): ?>
              <br><span class="warn-no-user">⚠ 未登録メール</span>
            <?php elseif ((int)($r['user_active'] ?? 1) === 0): ?>
              <br><span class="warn-no-user">⚠ ユーザー無効化中</span>
            <?php endif; ?>
          </td>
          <td>
            <?php if (!empty($r['supplier_id'])): ?>
              <a href="/admin/suppliers/<?= (int)$r['supplier_id'] ?>" style="color:#2563EB;font-weight:700;">
                <?= e($r['supplier_name'] ?? '') ?>
              </a>
            <?php else: ?>
              <span style="color:#9ca3af;">—</span>
            <?php endif; ?>
          </td>
          <td><span class="tag" style="background:<?= e($st[1]) ?>;color:<?= e($st[2]) ?>;"><?= e($st[0]) ?></span></td>
          <td class="message-cell"><?= e($r['requester_message'] ?? '') ?></td>
          <td>
            <?php if ($r['status'] === 'pending'): ?>
              <div class="act-btns">
                <?php if (!empty($r['user_id'])): ?>
                  <form class="inline" method="POST"
                        action="/admin/password-resets/<?= (int)$r['id'] ?>/fulfill"
                        onsubmit="return confirm('「<?= e($r['email']) ?>」の新しいパスワードを発行します。\n旧パスワードは無効になります。よろしいですか?');">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-mini btn-fulfill">✅ 新パスワード発行</button>
                  </form>
                <?php else: ?>
                  <span style="font-size:11px;color:#9ca3af;">対象ユーザー無し</span>
                <?php endif; ?>
                <form class="inline" method="POST"
                      action="/admin/password-resets/<?= (int)$r['id'] ?>/cancel"
                      onsubmit="return confirm('この申請を取消します。よろしいですか?');">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn-mini btn-cancel">✗ 取消</button>
                </form>
              </div>
            <?php elseif ($r['status'] === 'fulfilled' || $r['status'] === 'cancelled'): ?>
              <div style="font-size:11px;color:#64748b;">
                <?= e($r['fulfilled_at']) ?><br>
                対応者: <strong><?= e($r['fulfilled_by_name'] ?? '—') ?></strong>
                <?php if (!empty($r['note'])): ?>
                  <br>📝 <?= e($r['note']) ?>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</main>
</body></html>
