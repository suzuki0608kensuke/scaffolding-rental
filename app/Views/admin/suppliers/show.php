<?php
/** Admin 仕入先詳細(取扱部材管理) */
declare(strict_types=1);
/** @var array $supplier */
/** @var array $materials      取扱中の部材(SupplierMaterial JOIN materials) */
/** @var array $allMaterials   未取扱の部材リスト(追加用ドロップダウン) */
/** @var array $portalUsers    仕入先ポータル用ユーザー(role=supplier) */
/** @var array|null $newPassword 新規発行 or リセット直後の表示用 ['email'=>..,'password'=>..] */
/** @var string|null $success */
/** @var string|null $error */

$hue = static function (string $name): int {
    $h = 0;
    for ($i = 0, $l = strlen($name); $i < $l; $i++) $h = ($h + ord($name[$i]) * 17) % 360;
    return $h;
};
$h = $hue((string) $supplier['name']);
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($supplier['name']) ?> | 仕入先詳細</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f1f5f9;margin:0;color:#0f172a}

.hero{background:linear-gradient(135deg,#1e3a8a 0%,#2563EB 100%);color:#fff;padding:24px;position:relative;overflow:hidden}
.hero-inner{max-width:1200px;margin:0 auto;display:flex;align-items:center;gap:18px;flex-wrap:wrap}
.hero .avatar{
    width:64px;height:64px;border-radius:14px;
    background:linear-gradient(135deg,hsl(<?= $h ?>,65%,55%),hsl(<?= ($h+40)%360 ?>,65%,45%));
    display:flex;align-items:center;justify-content:center;color:#fff;font-size:28px;font-weight:800;
    box-shadow:0 4px 12px rgba(0,0,0,.25);
}
.hero h1{margin:0;font-size:24px;font-weight:800}
.hero .kana{margin:2px 0 0;font-size:12px;opacity:.7}
.hero .actions{margin-left:auto;display:flex;gap:8px}
.hero .actions a{padding:10px 18px;background:rgba(255,255,255,.15);color:#fff;text-decoration:none;border-radius:8px;font-size:14px;font-weight:600;border:1px solid rgba(255,255,255,.3)}
.hero .actions a:hover{background:rgba(255,255,255,.25);text-decoration:none}

main{max-width:1200px;margin:24px auto 48px;padding:0 24px}
.success{background:#dcfce7;color:#166534;padding:14px;border-radius:10px;margin-bottom:16px;border-left:4px solid #16a34a}
.error{background:#fef2f2;color:#DC2626;padding:14px;border-radius:10px;margin-bottom:16px;border-left:4px solid #DC2626}

.info-row{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:24px}
@media(max-width:720px){.info-row{grid-template-columns:repeat(2,1fr)}}
.info-card{background:#fff;padding:14px 16px;border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,.05);border:1px solid #e2e8f0}
.info-card .lbl{font-size:11px;color:#64748b;font-weight:600;text-transform:uppercase;letter-spacing:.05em}
.info-card .val{font-size:14px;color:#0f172a;font-weight:600;margin-top:2px}
.info-card .val.empty{color:#cbd5e1;font-weight:400;font-style:italic}

.section-title{font-size:17px;font-weight:800;color:#0f172a;margin:24px 0 12px;display:flex;align-items:center;gap:10px}
.section-title .badge-count{background:#dbeafe;color:#1e40af;font-size:13px;font-weight:700;padding:3px 10px;border-radius:999px;margin-left:auto}

.card{background:#fff;border-radius:12px;box-shadow:0 2px 6px rgba(0,0,0,.05);overflow:hidden;margin-bottom:16px}

table{width:100%;border-collapse:collapse;font-size:14px}
th,td{padding:12px;text-align:left;border-bottom:1px solid #f1f5f9;vertical-align:middle}
th{background:#f8fafc;font-weight:700;font-size:12px;color:#475569;text-transform:uppercase;letter-spacing:.03em}
.num,th.num{text-align:right;font-variant-numeric:tabular-nums}
input[type=text],input[type=number],textarea{
    padding:8px 10px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;width:100%;
}
.preferred-badge{
    display:inline-block;background:linear-gradient(135deg,#fbbf24,#f59e0b);color:#fff;
    padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;
    box-shadow:0 2px 6px rgba(245,158,11,.4);
}
.preferred-checkbox{display:inline-flex;align-items:center;gap:4px;font-size:12px;cursor:pointer}
.act-btns{display:flex;gap:6px;justify-content:flex-end}
.btn-mini{
    padding:8px 14px;border:0;border-radius:6px;font-size:12px;font-weight:700;cursor:pointer;
    text-decoration:none;display:inline-flex;align-items:center;gap:3px;
}
.btn-update{background:#2563EB;color:#fff}
.btn-update:hover{background:#1d4ed8}
.btn-remove{background:#fff;color:#DC2626;border:1px solid #fca5a5}
.btn-remove:hover{background:#fef2f2}

.add-row-form{
    background:#eff6ff;padding:18px;border-radius:10px;border:2px dashed #93c5fd;margin-top:12px;
}
.add-row-form h3{margin:0 0 12px;font-size:15px;color:#1e40af;display:flex;align-items:center;gap:6px}
.add-row-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin-bottom:12px}
.add-row-grid label{display:flex;flex-direction:column;gap:4px;font-size:12px;color:#475569;font-weight:600}
.add-row-grid select,.add-row-grid input{padding:8px 10px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;background:#fff}
.add-row-form .submit{padding:12px 24px;background:#2563EB;color:#fff;border:0;border-radius:8px;font-weight:700;cursor:pointer}

.empty-materials{text-align:center;padding:48px;color:#94a3b8}

form.inline{margin:0;display:inline}
.cat{display:inline-block;padding:2px 8px;border-radius:999px;font-size:10px;font-weight:700;margin-right:4px}
.cat-支柱{background:#dbeafe;color:#1e40af}.cat-ブラケット{background:#ede9fe;color:#5b21b6}
.cat-手摺{background:#fce7f3;color:#9d174d}.cat-踏板{background:#d1fae5;color:#065f46}
.cat-幅木{background:#fef3c7;color:#78350f}.cat-構造材{background:#fee2e2;color:#991b1b}
.cat-default{background:#e5e7eb;color:#374151}

/* カテゴリ絞り込みチップ */
.cat-filter{display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-bottom:12px;padding:12px 16px;background:#fff;border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,.05);border:1px solid #e2e8f0}
.cat-filter .label{font-size:12px;font-weight:700;color:#64748b;letter-spacing:.05em;margin-right:4px}
.cat-chip{
    display:inline-flex;align-items:center;gap:5px;
    padding:6px 12px;border-radius:999px;cursor:pointer;
    font-size:12px;font-weight:700;text-decoration:none;
    background:#fff;border:2px solid #e2e8f0;color:#475569;transition:all .12s;
}
.cat-chip:hover{border-color:#94a3b8;background:#f8fafc;text-decoration:none}
.cat-chip.active{background:#2563EB;color:#fff;border-color:#2563EB}
.cat-chip .badge{background:rgba(0,0,0,.06);padding:1px 7px;border-radius:999px;font-size:11px;font-weight:700}
.cat-chip.active .badge{background:rgba(255,255,255,.3);color:#fff}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>

<div class="hero">
    <div class="hero-inner">
        <div class="avatar"><?= e(mb_substr((string)$supplier['name'], 0, 1)) ?></div>
        <div>
            <h1><?= e($supplier['name']) ?></h1>
            <p class="kana"><?= e($supplier['name_kana'] ?? '') ?></p>
        </div>
        <div class="actions">
            <a href="/admin/suppliers">← 一覧</a>
            <a href="/admin/suppliers/<?= (int)$supplier['id'] ?>/edit">✏️ 仕入先情報を編集</a>
        </div>
    </div>
</div>

<main>
    <?php if (!empty($success)): ?><div class="success">✓ <?= e($success) ?></div><?php endif; ?>
    <?php if (!empty($error)): ?><div class="error">⚠ <?= e($error) ?></div><?php endif; ?>

    <!-- 基本情報 -->
    <div class="info-row">
        <div class="info-card"><div class="lbl">担当者</div><div class="val <?= empty($supplier['contact_name']) ? 'empty' : '' ?>"><?= e($supplier['contact_name'] ?? '未登録') ?></div></div>
        <div class="info-card"><div class="lbl">電話</div><div class="val <?= empty($supplier['phone']) ? 'empty' : '' ?>"><?= e($supplier['phone'] ?? '未登録') ?></div></div>
        <div class="info-card"><div class="lbl">メール</div><div class="val <?= empty($supplier['email']) ? 'empty' : '' ?>" style="overflow:hidden;text-overflow:ellipsis;"><?= e($supplier['email'] ?? '未登録') ?></div></div>
        <div class="info-card"><div class="lbl">支払条件</div><div class="val <?= empty($supplier['payment_terms']) ? 'empty' : '' ?>"><?= e($supplier['payment_terms'] ?? '未登録') ?></div></div>
    </div>

    <!-- 取扱部材一覧 -->
    <h2 class="section-title">📦 取扱部材<span class="badge-count"><?= count($materials) ?> 種</span></h2>

    <?php
    // カテゴリ別件数を集計
    $catCountsHere = [];
    foreach ($materials as $mr) {
        $c = (string) ($mr['category'] ?? '—');
        $catCountsHere[$c] = ($catCountsHere[$c] ?? 0) + 1;
    }
    ksort($catCountsHere);
    ?>
    <?php if (!empty($materials)): ?>
    <div class="cat-filter">
        <span class="label">📂 カテゴリで絞り込み:</span>
        <a class="cat-chip active" data-cat="" onclick="setSupCat('', this);return false;" href="#">
            すべて <span class="badge"><?= count($materials) ?></span>
        </a>
        <?php foreach ($catCountsHere as $cat => $cnt): ?>
            <a class="cat-chip" data-cat="<?= e($cat) ?>" onclick="setSupCat('<?= e(addslashes($cat)) ?>', this);return false;" href="#">
                <?= e($cat) ?> <span class="badge"><?= $cnt ?></span>
            </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="card">
        <?php if (empty($materials)): ?>
            <div class="empty-materials">
                取扱部材がまだ登録されていません。<br>
                下のフォームから追加してください。
            </div>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>部材コード / 名前</th>
                    <th>カテゴリ</th>
                    <th>仕入先側コード</th>
                    <th class="num" style="width:120px;">単価</th>
                    <th class="num" style="width:90px;">納期(日)</th>
                    <th class="num" style="width:90px;">最小発注</th>
                    <th style="width:100px;">推奨</th>
                    <th style="width:230px;">操作</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($materials as $m):
                $cat = (string) ($m['category'] ?? '—');
                $known = ['支柱','ブラケット','手摺','踏板','幅木','構造材'];
                $catCls = in_array($cat, $known, true) ? 'cat-' . $cat : 'cat-default';
            ?>
                <tr data-cat="<?= e($cat) ?>" class="sup-mat-row">
                    <form method="POST" action="/admin/suppliers/<?= (int)$supplier['id'] ?>/materials/<?= (int)$m['id'] ?>/edit" style="display:contents;">
                        <?= csrf_field() ?>
                        <td>
                            <code style="font-weight:700;"><?= e($m['material_code'] ?? '—') ?></code><br>
                            <small style="color:#64748b;"><?= e($m['material_name']) ?></small>
                        </td>
                        <td><span class="cat <?= e($catCls) ?>"><?= e($cat) ?></span></td>
                        <td><input type="text" name="supplier_code" value="<?= e($m['supplier_code'] ?? '') ?>" placeholder="任意"></td>
                        <td class="num"><input type="number" name="unit_price" min="0" value="<?= (int)$m['unit_price'] ?>" required></td>
                        <td class="num"><input type="number" name="lead_time_days" min="0" value="<?= $m['lead_time_days'] !== null ? (int)$m['lead_time_days'] : '' ?>" placeholder="—"></td>
                        <td class="num"><input type="number" name="min_order_qty" min="0" value="<?= $m['min_order_qty'] !== null ? (int)$m['min_order_qty'] : '' ?>" placeholder="—"></td>
                        <td>
                            <label class="preferred-checkbox">
                                <input type="checkbox" name="is_preferred" value="1" <?= (int)$m['is_preferred'] === 1 ? 'checked' : '' ?>>
                                <?php if ((int)$m['is_preferred'] === 1): ?><span class="preferred-badge">⭐ 推奨</span><?php else: ?><span style="color:#94a3b8;">主に発注</span><?php endif; ?>
                            </label>
                        </td>
                        <td>
                            <div class="act-btns">
                                <button type="submit" class="btn-mini btn-update">💾 保存</button>
                            </div>
                        </td>
                    </form>
                    <td style="position:relative;width:0;padding:0;">
                        <form method="POST" action="/admin/suppliers/<?= (int)$supplier['id'] ?>/materials/<?= (int)$m['id'] ?>/delete"
                              onsubmit="return confirm('「<?= e($m['material_name']) ?>」の取扱を解除します。よろしいですか?');"
                              style="position:absolute;top:50%;right:8px;transform:translateY(-50%);">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn-mini btn-remove" title="取扱解除">×</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>

        <!-- 新規追加フォーム -->
        <div class="add-row-form">
            <h3>＋ 取扱部材を追加</h3>
            <form method="POST" action="/admin/suppliers/<?= (int)$supplier['id'] ?>/materials">
                <?= csrf_field() ?>
                <div class="add-row-grid">
                    <label>部材 *
                        <select name="material_id" required>
                            <option value="">— 選択 —</option>
                            <?php foreach ($allMaterials as $m): ?>
                                <option value="<?= (int)$m['id'] ?>">[<?= e($m['code'] ?? '') ?>] <?= e($m['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>仕入先側コード
                        <input type="text" name="supplier_code" placeholder="任意">
                    </label>
                    <label>仕入単価(円) *
                        <input type="number" name="unit_price" min="0" value="0" required>
                    </label>
                    <label>納期(日)
                        <input type="number" name="lead_time_days" min="0" placeholder="例: 3">
                    </label>
                    <label>最小発注数
                        <input type="number" name="min_order_qty" min="0" placeholder="例: 10">
                    </label>
                    <label>主仕入先?
                        <label class="preferred-checkbox" style="padding-top:4px;">
                            <input type="checkbox" name="is_preferred" value="1">
                            <span>推奨フラグを立てる</span>
                        </label>
                    </label>
                </div>
                <button type="submit" class="submit">＋ 追加する</button>
            </form>
        </div>
    </div>

    <!-- ============== 仕入先ポータル ユーザー管理 ============== -->
    <h2 class="section-title">🔑 仕入先ポータル ユーザー
        <span class="badge-count" style="background:#d1fae5;color:#065f46;"><?= count($portalUsers) ?> 名</span>
    </h2>

    <?php if (!empty($newPassword)): ?>
    <div style="background:#fef3c7;border-left:4px solid #f59e0b;padding:14px 18px;
                border-radius:10px;margin-bottom:14px;">
      <div style="font-size:13px;color:#78350f;font-weight:700;margin-bottom:8px;">
        🔐 新しいパスワードを発行しました(この画面を閉じると確認できなくなります — 必ず控えてください)
      </div>
      <table style="font-size:14px;width:auto;">
        <tr><td style="padding:4px 12px 4px 0;color:#78350f;">メール</td>
            <td><code style="background:#fff;padding:4px 10px;border-radius:4px;border:1px solid #fcd34d;font-size:14px;"><?= e($newPassword['email']) ?></code></td></tr>
        <tr><td style="padding:4px 12px 4px 0;color:#78350f;">パスワード</td>
            <td><code style="background:#fff;padding:4px 10px;border-radius:4px;border:1px solid #fcd34d;font-size:16px;font-weight:700;"><?= e($newPassword['password']) ?></code>
              <button type="button" onclick="navigator.clipboard.writeText('<?= e($newPassword['password']) ?>');this.textContent='✓ コピー済';"
                      style="margin-left:8px;padding:6px 12px;background:#f59e0b;color:#fff;border:0;border-radius:6px;font-weight:700;cursor:pointer;font-size:12px;">📋 コピー</button>
            </td></tr>
      </table>
      <div style="font-size:12px;color:#78350f;margin-top:8px;">
        ログイン URL: <a href="/supplier/login" target="_blank" style="color:#0f766e;font-weight:700;">/supplier/login</a>
      </div>
    </div>
    <?php endif; ?>

    <div class="card" style="padding:0;">
      <?php if (empty($portalUsers)): ?>
        <div class="empty-materials">
          まだ専用ユーザーが発行されていません。<br>
          下のフォームから発行すると、この仕入先専用ポータル(/supplier/login)にログインできるようになります。
        </div>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>担当者名</th>
              <th>メール(ログイン ID)</th>
              <th>状態</th>
              <th>最終ログイン</th>
              <th>登録日</th>
              <th style="width:280px;">操作</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($portalUsers as $u): ?>
            <tr>
              <td><strong><?= e($u['name']) ?></strong></td>
              <td><code><?= e($u['email']) ?></code></td>
              <td>
                <?php if ((int)$u['is_active'] === 1): ?>
                  <span style="display:inline-block;padding:3px 10px;border-radius:999px;background:#dcfce7;color:#166534;font-size:11px;font-weight:700;">✓ 有効</span>
                <?php else: ?>
                  <span style="display:inline-block;padding:3px 10px;border-radius:999px;background:#fee2e2;color:#991b1b;font-size:11px;font-weight:700;">✗ 無効</span>
                <?php endif; ?>
              </td>
              <td style="font-size:12px;color:#64748b;"><?= e($u['last_login_at'] ?? '未ログイン') ?></td>
              <td style="font-size:12px;color:#64748b;"><?= e(substr((string)$u['created_at'], 0, 10)) ?></td>
              <td>
                <div class="act-btns" style="justify-content:flex-start;">
                  <form class="inline" method="POST"
                        action="/admin/suppliers/<?= (int)$supplier['id'] ?>/users/<?= (int)$u['id'] ?>/reset-password"
                        onsubmit="return confirm('「<?= e($u['email']) ?>」のパスワードを再発行します。\n旧パスワードは無効になります。よろしいですか?');">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-mini btn-update" style="background:#f59e0b;">🔐 パスワード再発行</button>
                  </form>
                  <form class="inline" method="POST"
                        action="/admin/suppliers/<?= (int)$supplier['id'] ?>/users/<?= (int)$u['id'] ?>/toggle"
                        onsubmit="return confirm('<?= (int)$u['is_active'] === 1 ? 'このユーザーを無効化します(ログイン不可)' : 'このユーザーを再有効化します' ?>。よろしいですか?');">
                    <?= csrf_field() ?>
                    <?php if ((int)$u['is_active'] === 1): ?>
                      <button type="submit" class="btn-mini btn-remove">⏸ 無効化</button>
                    <?php else: ?>
                      <button type="submit" class="btn-mini" style="background:#16a34a;color:#fff;">▶ 有効化</button>
                    <?php endif; ?>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>

      <!-- 新規発行フォーム -->
      <div class="add-row-form" style="background:#ecfdf5;border-color:#86efac;">
        <h3 style="color:#065f46;">🔑 新しい専用ユーザーを発行</h3>
        <form method="POST" action="/admin/suppliers/<?= (int)$supplier['id'] ?>/users" id="user-form">
          <?= csrf_field() ?>
          <div class="add-row-grid">
            <label>担当者名 *
              <input type="text" name="name"
                     value="<?= e((string)($supplier['contact_name'] ?? '')) ?>"
                     placeholder="例: 山田 太郎" required>
            </label>
            <label>メール(ログイン ID) *
              <input type="email" name="email"
                     value="<?= e((string)($supplier['email'] ?? '')) ?>"
                     placeholder="例: tanto@supplier.example.jp" required>
            </label>
            <label>パスワード生成方法
              <label class="preferred-checkbox" style="padding-top:6px;">
                <input type="checkbox" name="generate_password" value="1" checked id="gen-pw" onchange="togglePw()">
                <span>自動生成(12文字)</span>
              </label>
            </label>
            <label id="manual-pw-wrap" style="display:none;">手動指定パスワード(8文字以上)
              <input type="text" name="password" placeholder="8文字以上" minlength="8">
            </label>
          </div>
          <button type="submit" class="submit" style="background:#0f766e;">🔑 ユーザーを発行する</button>
          <p style="font-size:12px;color:#065f46;margin:8px 0 0;">
            💡 発行後、ログイン情報は <strong>1度だけ</strong> 画面上部に表示されます。仕入先にメール等で安全に共有してください。
          </p>
        </form>
      </div>
    </div>
</main>

<script>
function setSupCat(cat, btn) {
    document.querySelectorAll('.cat-chip').forEach(c => c.classList.toggle('active', c.dataset.cat === cat));
    document.querySelectorAll('.sup-mat-row').forEach(r => {
        r.style.display = (!cat || r.dataset.cat === cat) ? '' : 'none';
    });
}
function togglePw() {
    const gen = document.getElementById('gen-pw').checked;
    document.getElementById('manual-pw-wrap').style.display = gen ? 'none' : '';
    document.querySelector('input[name="password"]').required = !gen;
}
</script>
</body></html>
