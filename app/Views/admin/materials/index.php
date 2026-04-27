<?php
/** Admin 部材マスタ一覧 (A-07) */
declare(strict_types=1);
/** @var array $materials */
/** @var string|null $success */

// カテゴリごとの件数を集計(チップに表示)
$catCounts = [];
foreach ($materials as $m) {
    $c = (string) ($m['category'] ?? '—');
    $catCounts[$c] = ($catCounts[$c] ?? 0) + 1;
}
ksort($catCounts);
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>部材マスタ管理 | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#1f2937;color:#fff;padding:16px 24px;display:flex;justify-content:space-between;align-items:center}
header h1{margin:0;font-size:18px}header a{color:#fff;text-decoration:none;font-size:14px}
main{max-width:1200px;margin:24px auto;padding:0 16px}
.success{background:#dcfce7;color:#166534;padding:12px;border-radius:6px;margin-bottom:16px}
.toolbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;gap:8px;flex-wrap:wrap}
.btn-primary{padding:10px 20px;background:#16A34A;color:#fff;border:0;border-radius:8px;font-weight:600;text-decoration:none;font-size:14px;display:inline-block}
.btn-primary:hover{background:#15803d}
.btn-secondary{padding:8px 14px;background:#e5e7eb;color:#1f2937;border:0;border-radius:6px;text-decoration:none;font-size:13px;display:inline-block}
.btn-edit{padding:6px 12px;background:#2563EB;color:#fff;border:0;border-radius:6px;font-size:12px;text-decoration:none;cursor:pointer}
.btn-delete{padding:6px 12px;background:#DC2626;color:#fff;border:0;border-radius:6px;font-size:12px;cursor:pointer}
.card{background:#fff;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05);overflow:hidden}
table{width:100%;border-collapse:collapse;font-size:14px}
th,td{padding:10px 12px;text-align:left;border-bottom:1px solid #e5e7eb}
th{background:#f9fafb;font-weight:600;font-size:13px;color:#374151}
td.num,th.num{text-align:right;font-variant-numeric:tabular-nums}
.cat{display:inline-block;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;white-space:nowrap}
.cat-支柱{background:#dbeafe;color:#1e40af}
.cat-ブラケット{background:#ede9fe;color:#5b21b6}
.cat-手摺{background:#fce7f3;color:#9d174d}
.cat-踏板{background:#d1fae5;color:#065f46}
.cat-幅木{background:#fef3c7;color:#78350f}
.cat-構造材{background:#fee2e2;color:#991b1b}
.cat-ジャッキ\.\・ベース{background:#e0e7ff;color:#3730a3}
.cat-アダプター{background:#fde68a;color:#78350f}
.cat-階段{background:#cffafe;color:#155e75}
.cat-安全用品{background:#fbcfe8;color:#831843}
.cat-default{background:#e5e7eb;color:#374151}
.badge-active{background:#dcfce7;color:#166534;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:600}
.badge-inactive{background:#fee2e2;color:#991b1b;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:600}
tr.inactive{opacity:.55}
.empty{text-align:center;color:#6b7280;padding:60px 0}
.summary{font-size:13px;color:#6b7280;margin-bottom:8px}
form.inline{display:inline}

/* ─── カテゴリ絞り込みチップ + 検索 ─── */
.filter-card{
    background:#fff;padding:14px 18px;border-radius:10px;
    box-shadow:0 1px 3px rgba(0,0,0,.05);margin-bottom:16px;
    border:1px solid #e2e8f0;
}
.filter-row{display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:10px}
.filter-row:last-child{margin-bottom:0}
.filter-label{font-size:12px;font-weight:700;color:#64748b;letter-spacing:.05em;flex-shrink:0}
.search-box{
    display:flex;align-items:center;gap:8px;flex:1;min-width:220px;
    border:1px solid #e2e8f0;border-radius:8px;padding:6px 12px;background:#f8fafc;
}
.search-box:focus-within{border-color:#2563EB;background:#fff}
.search-box input{flex:1;border:0;background:transparent;font-size:14px;outline:none}

.cat-chips{display:flex;gap:6px;flex-wrap:wrap;flex:1}
.cat-chip{
    display:inline-flex;align-items:center;gap:5px;
    padding:8px 14px;border-radius:999px;cursor:pointer;
    font-size:13px;font-weight:700;text-decoration:none;
    background:#fff;border:2px solid #e2e8f0;color:#475569;
    transition:all .12s;
}
.cat-chip:hover{border-color:#94a3b8;background:#f8fafc;text-decoration:none}
.cat-chip.active{background:#2563EB !important;color:#fff !important;border-color:#2563EB !important}
.cat-chip .badge{
    background:rgba(255,255,255,.6);color:inherit;
    padding:1px 8px;border-radius:999px;font-size:11px;font-weight:700;
}
.cat-chip.active .badge{background:rgba(255,255,255,.3);color:#fff}
/* カテゴリ別の色付け */
.cat-chip[data-cat="支柱"]            { border-color:#bfdbfe; color:#1e40af }
.cat-chip[data-cat="ブラケット"]      { border-color:#ddd6fe; color:#5b21b6 }
.cat-chip[data-cat="手摺"]            { border-color:#fbcfe8; color:#9d174d }
.cat-chip[data-cat="踏板"]            { border-color:#a7f3d0; color:#065f46 }
.cat-chip[data-cat="幅木"]            { border-color:#fde68a; color:#78350f }
.cat-chip[data-cat="構造材"]          { border-color:#fecaca; color:#991b1b }
.cat-chip[data-cat="ジャッキ・ベース"]{ border-color:#c7d2fe; color:#3730a3 }
.cat-chip[data-cat="アダプター"]      { border-color:#fcd34d; color:#78350f }
.cat-chip[data-cat="階段"]            { border-color:#a5f3fc; color:#155e75 }
.cat-chip[data-cat="安全用品"]        { border-color:#f9a8d4; color:#831843 }

.result-count{font-size:13px;color:#64748b;font-weight:700}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header><h1>部材マスタ管理</h1></header>
<main>
  <?php if (!empty($success)): ?><div class="success"><?= e($success) ?></div><?php endif; ?>

  <div class="toolbar">
    <p class="summary">登録部材: <strong><?= count($materials) ?></strong> 件
      (有効: <?= count(array_filter($materials, fn($m) => (int)$m['is_active'] === 1)) ?> /
       無効: <?= count(array_filter($materials, fn($m) => (int)$m['is_active'] === 0)) ?>)</p>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="/admin/materials/bulk-upload" class="btn-primary" style="background:#0f766e;">📦 画像ZIP一括</a>
      <a href="/admin/materials/create" class="btn-primary">+ 新規部材を登録</a>
    </div>
  </div>

  <!-- カテゴリ絞り込み + 検索 -->
  <?php if (!empty($materials)): ?>
  <div class="filter-card">
    <div class="filter-row">
      <span class="filter-label">🔍 検索</span>
      <div class="search-box">
        <span>🔎</span><input type="text" id="search" placeholder="部材名・コードで絞り込み..." oninput="applyFilters()">
      </div>
      <span class="result-count" id="result-count"><?= count($materials) ?> 件</span>
    </div>
    <div class="filter-row">
      <span class="filter-label">📂 カテゴリ</span>
      <div class="cat-chips">
        <a class="cat-chip active" data-cat="" onclick="setCat('', this); return false;" href="#">
          すべて <span class="badge"><?= count($materials) ?></span>
        </a>
        <?php foreach ($catCounts as $cat => $cnt): ?>
          <a class="cat-chip" data-cat="<?= e($cat) ?>" onclick="setCat('<?= e(addslashes($cat)) ?>', this); return false;" href="#">
            <?= e($cat) ?> <span class="badge"><?= $cnt ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="card">
    <?php if (empty($materials)): ?>
      <p class="empty">部材が登録されていません。<br><a href="/admin/materials/create">新規登録</a> から追加してください。</p>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th style="width:60px;">画像</th>
            <th>カテゴリ</th><th>部材コード</th><th>部材名</th>
            <th class="num">在庫</th><th>単位</th>
            <th class="num">単価/日</th><th>状態</th><th>操作</th>
          </tr>
        </thead>
        <tbody id="material-rows">
        <?php foreach ($materials as $m):
          $cat = (string)($m['category'] ?? '—');
          $known = ['支柱','ブラケット','手摺','踏板','幅木','構造材','ジャッキ・ベース','アダプター','階段','安全用品'];
          $catCls = in_array($cat, $known, true) ? 'cat-' . $cat : 'cat-default';
          $searchKey = mb_strtolower(($m['name'] ?? '') . ' ' . ($m['code'] ?? '')); ?>
          <tr class="<?= (int)$m['is_active'] === 0 ? 'inactive' : '' ?>"
              data-cat="<?= e($cat) ?>"
              data-search="<?= e($searchKey) ?>">
            <td><?= material_thumb($m['image_path'] ?? null, $cat, 48) ?></td>
            <td><span class="cat <?= e($catCls) ?>"><?= e($cat) ?></span></td>
            <td><code><?= e($m['code'] ?? '—') ?></code></td>
            <td><?= e($m['name']) ?></td>
            <td class="num"><strong><?= (int)$m['total_stock'] ?></strong></td>
            <td><?= e($m['unit']) ?></td>
            <td class="num">¥<?= number_format((int)$m['default_price_per_day']) ?></td>
            <td>
              <?php if ((int)$m['is_active'] === 1): ?>
                <span class="badge-active">有効</span>
              <?php else: ?>
                <span class="badge-inactive">無効</span>
              <?php endif; ?>
            </td>
            <td>
              <a class="btn-edit" href="/admin/materials/<?= (int)$m['id'] ?>/edit">編集</a>
              <?php if ((int)$m['is_active'] === 1): ?>
                <form class="inline" method="POST" action="/admin/materials/<?= (int)$m['id'] ?>/delete"
                      onsubmit="return confirm('「<?= e($m['name']) ?>」を無効化します。よろしいですか?\n(物理削除ではないので後で再有効化できます)');">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn-delete">無効化</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

  <script>
  let activeCat = '';
  function setCat(cat, btn) {
      activeCat = cat;
      document.querySelectorAll('.cat-chip').forEach(c => c.classList.toggle('active', c.dataset.cat === cat));
      applyFilters();
  }
  function applyFilters() {
      const q = (document.getElementById('search')?.value || '').trim().toLowerCase();
      const rows = document.querySelectorAll('#material-rows tr');
      let visible = 0;
      rows.forEach(r => {
          const matchCat = !activeCat || r.dataset.cat === activeCat;
          const matchSearch = !q || (r.dataset.search || '').includes(q);
          const show = matchCat && matchSearch;
          r.style.display = show ? '' : 'none';
          if (show) visible++;
      });
      const count = document.getElementById('result-count');
      if (count) count.textContent = visible + ' 件';
  }
  </script>
</main>
</body></html>
