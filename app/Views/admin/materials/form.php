<?php
/** Admin 部材マスタ 新規登録/編集フォーム (A-08) */
declare(strict_types=1);
/** @var string $mode        'create' | 'edit' */
/** @var array|null $material */
/** @var array $old           直前の入力値(エラー時に復元)*/
/** @var string|null $error */

$isEdit = ($mode === 'edit');
$action = $isEdit ? '/admin/materials/' . (int) $material['id'] . '/edit' : '/admin/materials';
$title  = $isEdit ? '部材編集' : '新規部材登録';

// 値の優先順位: フラッシュの old → 既存(編集時) → 既定値
function v(string $key, array $old, ?array $material, $default = '') {
    if (array_key_exists($key, $old)) return $old[$key];
    if ($material !== null && array_key_exists($key, $material)) return $material[$key];
    return $default;
}
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#1f2937;color:#fff;padding:16px 24px;display:flex;justify-content:space-between;align-items:center}
header h1{margin:0;font-size:18px}header a{color:#fff;text-decoration:none;font-size:14px}
main{max-width:760px;margin:24px auto;padding:0 16px}
.alert{background:#fef2f2;color:#DC2626;padding:10px;border-radius:6px;margin-bottom:16px;font-size:14px}
.card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px}
h2{margin:0 0 12px;font-size:16px}
.row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
@media(max-width:640px){.row{grid-template-columns:1fr}}
label{display:block;margin-bottom:14px;font-size:14px}
label>span.lbl{display:block;margin-bottom:4px;font-weight:600}
label .req{color:#DC2626;font-size:12px;margin-left:4px}
.help{font-size:12px;color:#6b7280;margin-top:4px}
input[type=text],input[type=number],textarea,select{
  width:100%;padding:10px;border:1px solid #d1d5db;border-radius:6px;font-size:14px
}
input:focus,textarea:focus,select:focus{outline:2px solid #1f2937;outline-offset:-2px}
.checkbox{display:flex;gap:8px;align-items:center}
.checkbox input{width:auto}
.actions{display:flex;justify-content:space-between;gap:8px;margin-top:8px}
button,.back-btn{padding:12px 24px;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block}
button{background:#16A34A;color:#fff;border:0}button:hover{background:#15803d}
.back-btn{background:#e5e7eb;color:#1f2937}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header><h1><?= e($title) ?></h1></header>
<main>
  <?php if (!empty($error)): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>

  <form method="POST" action="<?= e($action) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="card">
      <h2>基本情報</h2>
      <label>
        <span class="lbl">部材名 <span class="req">*</span></span>
        <input type="text" name="name" required maxlength="200"
               value="<?= e(v('name', $old, $material)) ?>"
               placeholder="例: 支柱 1800mm">
      </label>

      <div class="row">
        <label>
          <span class="lbl">部材コード</span>
          <input type="text" name="code" maxlength="50"
                 value="<?= e(v('code', $old, $material)) ?>"
                 placeholder="例: KSP-1800">
          <span class="help">社内管理用コード(任意・一意)</span>
        </label>

        <label>
          <span class="lbl">カテゴリ</span>
          <input type="text" name="category" list="cat-suggestions"
                 value="<?= e(v('category', $old, $material)) ?>"
                 placeholder="例: 支柱 / 踏板 / クランプ">
          <datalist id="cat-suggestions">
            <option value="支柱"><option value="ブラケット"><option value="手摺">
            <option value="踏板"><option value="幅木"><option value="構造材">
            <option value="ジャッキ・ベース"><option value="アダプター">
            <option value="階段"><option value="安全用品">
          </datalist>
        </label>
      </div>
    </div>

    <div class="card">
      <h2>在庫・単価</h2>
      <div class="row">
        <label>
          <span class="lbl">単位 <span class="req">*</span></span>
          <input type="text" name="unit" required maxlength="20"
                 value="<?= e(v('unit', $old, $material, '本')) ?>"
                 placeholder="本 / 枚 / 個 / セット">
        </label>
        <label>
          <span class="lbl">倉庫内置き場所</span>
          <input type="text" name="storage_location" maxlength="50"
                 value="<?= e(v('storage_location', $old, $material)) ?>"
                 placeholder="例: A-1-2">
          <span class="help">エリア-棚-段 形式 (例: A-2-3)。倉庫スタッフのピッキング画面に表示されます。</span>
        </label>
      </div>
      <div class="row">
        <label>
          <span class="lbl">総在庫数 <span class="req">*</span></span>
          <input type="number" name="total_stock" min="0" required
                 value="<?= e((string) v('total_stock', $old, $material, 0)) ?>">
          <?php if ($isEdit): ?>
            <span class="help">現在: <strong><?= (int) $material['total_stock'] ?></strong>。<br>変更すると自動的に在庫履歴(調整)が記録されます。</span>
          <?php else: ?>
            <span class="help">初期在庫数。0 を超える場合は入庫履歴に記録されます。</span>
          <?php endif; ?>
        </label>
      </div>
      <label>
        <span class="lbl">デフォルト日額単価(円) <span class="req">*</span></span>
        <input type="number" name="default_price_per_day" min="0" required
               value="<?= e((string) v('default_price_per_day', $old, $material, 0)) ?>">
        <span class="help">顧客別単価が設定されていない場合に適用される日額単価</span>
      </label>
    </div>

    <div class="card">
      <h2>商品画像</h2>
      <div style="display:flex;gap:20px;align-items:flex-start;flex-wrap:wrap;">
        <div>
          <span style="display:block;font-size:13px;color:#64748b;margin-bottom:6px;">現在の画像</span>
          <?= material_thumb($material['image_path'] ?? null, $material['category'] ?? null, 120) ?>
        </div>
        <div style="flex:1;min-width:240px;">
          <label>
            <span class="lbl">画像をアップロード(任意)</span>
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
            <span class="help">JPEG / PNG / WEBP / GIF、最大 5MB。<br>未アップロードの場合はカテゴリアイコンが表示されます。</span>
          </label>
          <?php if (!empty($material['image_path'])): ?>
            <label class="checkbox" style="margin-top:8px;">
              <input type="checkbox" name="remove_image" value="1">
              <span>現在の画像を削除する</span>
            </label>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <?php if ($isEdit && isset($suppliers)): ?>
    <div class="card" style="border-left:4px solid #2563EB;">
      <h2 style="display:flex;align-items:center;gap:8px;justify-content:space-between;">
        <span>📋 取扱仕入先 比較表 <span style="background:#dbeafe;color:#1e40af;font-size:13px;padding:3px 10px;border-radius:999px;margin-left:6px;"><?= count($suppliers) ?> 社</span></span>
      </h2>
      <p class="help" style="margin-bottom:12px;">
        この部材を取扱う仕入先一覧(参考情報)。<strong>推奨フラグ → 単価安い → 納期短い</strong> 順で並んでいます。
        <br>📥 実際の発注は「<a href="/admin/inbound/create" style="color:#2563EB;font-weight:700;">入荷 → 新規発注</a>」画面から行ってください。
      </p>
      <?php if (empty($suppliers)): ?>
        <div style="background:#fef3c7;color:#78350f;padding:14px;border-radius:8px;font-size:14px;border-left:4px solid #f59e0b;">
          ⚠ この部材を取扱う仕入先がまだ登録されていません。<br>
          <a href="/admin/suppliers" style="color:#1e40af;font-weight:600;">仕入先管理</a> から、各仕入先の「取扱部材」にこの部材を追加してください。
        </div>
      <?php else: ?>
        <table style="width:100%;border-collapse:collapse;font-size:14px;">
          <thead>
            <tr style="background:#f8fafc;">
              <th style="padding:10px;text-align:left;">仕入先</th>
              <th style="padding:10px;text-align:right;">単価</th>
              <th style="padding:10px;text-align:right;">納期</th>
              <th style="padding:10px;text-align:right;">最小発注</th>
              <th style="padding:10px;text-align:center;">推奨</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($suppliers as $idx => $sup):
            $isBest = ($idx === 0); ?>
            <tr style="border-top:1px solid #f1f5f9;<?= $isBest ? 'background:#f0fdf4;' : '' ?>">
              <td style="padding:12px;">
                <a href="/admin/suppliers/<?= (int)$sup['supplier_id'] ?>" style="color:#0f172a;font-weight:700;text-decoration:none;">
                  <?= e($sup['supplier_name']) ?>
                </a>
                <?php if (!empty($sup['contact_name'])): ?>
                  <div style="font-size:11px;color:#64748b;">👤 <?= e($sup['contact_name']) ?></div>
                <?php endif; ?>
                <?php if (!empty($sup['phone'])): ?>
                  <div style="font-size:11px;color:#64748b;">📞 <?= e($sup['phone']) ?></div>
                <?php endif; ?>
              </td>
              <td style="padding:12px;text-align:right;font-variant-numeric:tabular-nums;">
                <span style="font-size:18px;font-weight:800;<?= $isBest ? 'color:#16a34a;' : 'color:#0f172a;' ?>">¥<?= number_format((int)$sup['unit_price']) ?></span>
                <?php if ($isBest && count($suppliers) > 1): ?><div style="font-size:10px;color:#16a34a;font-weight:700;">⭐ ベスト</div><?php endif; ?>
              </td>
              <td style="padding:12px;text-align:right;">
                <?= $sup['lead_time_days'] !== null ? (int)$sup['lead_time_days'] . ' 日' : '<span style="color:#cbd5e1;">—</span>' ?>
              </td>
              <td style="padding:12px;text-align:right;">
                <?= $sup['min_order_qty'] !== null ? (int)$sup['min_order_qty'] : '<span style="color:#cbd5e1;">—</span>' ?>
              </td>
              <td style="padding:12px;text-align:center;">
                <?php if ((int)$sup['is_preferred'] === 1): ?>
                  <span style="background:linear-gradient(135deg,#fbbf24,#f59e0b);color:#fff;padding:4px 10px;border-radius:999px;font-size:11px;font-weight:700;box-shadow:0 2px 6px rgba(245,158,11,.4);">⭐ 推奨</span>
                <?php else: ?>
                  <span style="color:#cbd5e1;">—</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="card">
      <h2>備考</h2>
      <label>
        <span class="lbl">メモ(任意)</span>
        <textarea name="note" rows="3"><?= e(v('note', $old, $material)) ?></textarea>
      </label>
      <?php if ($isEdit): ?>
        <label class="checkbox" style="margin-top:12px;">
          <input type="checkbox" name="is_active" value="1" <?= (int) $material['is_active'] === 1 ? 'checked' : '' ?>>
          <span>有効(チェックを外すと顧客の在庫一覧・見積から非表示になります)</span>
        </label>
      <?php endif; ?>
    </div>

    <div class="actions">
      <a href="/admin/materials" class="back-btn">← キャンセル</a>
      <button type="submit"><?= $isEdit ? '更新する' : '登録する' ?></button>
    </div>
  </form>
</main>
</body></html>
