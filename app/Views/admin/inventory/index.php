<?php
/** Admin 在庫利用状況一覧 */
declare(strict_types=1);
/** @var array $rows           array<int, [...InventoryService::getCurrentUtilization()]> */
/** @var array $catCounts      [カテゴリ => 件数] */
/** @var string $currentCat */
/** @var int $sumTotal */
/** @var int $sumLent */
/** @var int $sumAlloc */
/** @var int $overallUtil */
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>在庫利用状況 | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#1f2937;color:#fff;padding:16px 24px}
header h1{margin:0;font-size:18px}
header .sub{font-size:12px;opacity:.7;margin-top:2px}
main{max-width:1300px;margin:24px auto;padding:0 16px}

.summary{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:18px}
@media(max-width:920px){.summary{grid-template-columns:repeat(2,1fr)}}
.s-card{background:#fff;padding:14px 16px;border-radius:10px;border-left:5px solid #cbd5e1;
  box-shadow:0 1px 3px rgba(0,0,0,.04)}
.s-card.tot{border-left-color:#2563EB}
.s-card.lent{border-left-color:#DC2626}
.s-card.alloc{border-left-color:#f59e0b}
.s-card.avail{border-left-color:#16a34a}
.s-card.util{border-left-color:#0f766e}
.s-card .lbl{font-size:11px;color:#6b7280;font-weight:700;letter-spacing:.05em}
.s-card .num{font-size:26px;font-weight:800;margin-top:2px}
.s-card.tot .num{color:#1e3a8a}
.s-card.lent .num{color:#991b1b}
.s-card.alloc .num{color:#92400e}
.s-card.avail .num{color:#166534}
.s-card.util .num{color:#0f766e}
.s-card .sub{font-size:11px;color:#9ca3af;margin-top:2px}

.cat-filter{display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-bottom:12px;
  padding:10px 14px;background:#fff;border-radius:10px;border:1px solid #e5e7eb}
.cat-filter .label{font-size:12px;font-weight:700;color:#64748b;margin-right:4px}
.cat-chip{display:inline-flex;align-items:center;gap:5px;padding:6px 12px;border-radius:999px;
  cursor:pointer;font-size:12px;font-weight:700;text-decoration:none;background:#fff;
  border:2px solid #e2e8f0;color:#475569}
.cat-chip:hover{border-color:#94a3b8;background:#f8fafc;text-decoration:none}
.cat-chip.active{background:#2563EB;color:#fff;border-color:#2563EB}
.cat-chip .b{background:rgba(0,0,0,.06);padding:1px 7px;border-radius:999px;font-size:11px}
.cat-chip.active .b{background:rgba(255,255,255,.3)}

.search-bar{display:flex;gap:10px;margin-bottom:12px;align-items:center;flex-wrap:wrap}
.search-bar input{padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;
  font-size:13px;flex:1;max-width:340px}
.search-bar .info{font-size:13px;color:#64748b}

.panel{background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);overflow:hidden}
table{width:100%;border-collapse:collapse;font-size:13px}
th,td{padding:10px;text-align:left;border-bottom:1px solid #f1f5f9;vertical-align:middle}
th{background:#f9fafb;color:#475569;font-weight:700;font-size:12px;letter-spacing:.03em;
  text-transform:uppercase;cursor:pointer;user-select:none}
th .arrow{opacity:.4;font-size:10px}
tr:hover td{background:#f9fafb}
.num,th.num{text-align:right;font-variant-numeric:tabular-nums}

.thumb{width:36px;height:36px;border-radius:6px;object-fit:cover;background:#f1f5f9;
  display:inline-block;vertical-align:middle;margin-right:8px}
.code{font-family:'SF Mono',Consolas,monospace;font-size:12px;color:#475569;font-weight:700}
.cat{display:inline-block;padding:2px 8px;border-radius:999px;font-size:10px;font-weight:700}
.cat-支柱{background:#dbeafe;color:#1e40af}.cat-ブラケット{background:#ede9fe;color:#5b21b6}
.cat-手摺{background:#fce7f3;color:#9d174d}.cat-踏板{background:#d1fae5;color:#065f46}
.cat-幅木{background:#fef3c7;color:#78350f}.cat-構造材{background:#fee2e2;color:#991b1b}
.cat-default{background:#e5e7eb;color:#374151}

/* 利用率バー */
.util-bar{position:relative;width:100%;height:18px;background:#f1f5f9;border-radius:9px;
  overflow:hidden;min-width:120px}
.util-bar .fill{position:absolute;top:0;left:0;height:100%;border-radius:9px;
  transition:width .3s}
.util-bar .fill.lent{background:#DC2626}
.util-bar .fill.alloc{background:#f59e0b}
.util-bar .pct{position:absolute;top:0;left:0;width:100%;height:100%;display:flex;
  align-items:center;justify-content:center;font-size:11px;font-weight:800;color:#0f172a;
  text-shadow:0 0 3px rgba(255,255,255,.6)}

/* 状態セル */
.cell-lent{color:#991b1b;font-weight:700}
.cell-lent.zero{color:#cbd5e1;font-weight:400}
.cell-alloc{color:#92400e;font-weight:700}
.cell-alloc.zero{color:#cbd5e1;font-weight:400}
.cell-avail{color:#166534;font-weight:800;font-size:15px}
.cell-avail.danger{color:#DC2626}
.cell-avail.warn{color:#f59e0b}

.detail-link{color:#2563EB;text-decoration:none;font-weight:700}
.detail-link:hover{text-decoration:underline}
.empty{padding:60px;text-align:center;color:#9ca3af}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header>
  <h1>📊 在庫利用状況(現在時点)</h1>
  <div class="sub"><?= e(date('Y-m-d H:i')) ?> 時点</div>
</header>
<main>
  <!-- 全体サマリ -->
  <div class="summary">
    <div class="s-card tot">
      <div class="lbl">📦 総在庫数</div>
      <div class="num"><?= number_format($sumTotal) ?></div>
      <div class="sub">全部材合計</div>
    </div>
    <div class="s-card lent">
      <div class="lbl">🚛 現在貸出中</div>
      <div class="num"><?= number_format($sumLent) ?></div>
      <div class="sub">出庫済の数量</div>
    </div>
    <div class="s-card alloc">
      <div class="lbl">📅 引当中(未出庫)</div>
      <div class="num"><?= number_format($sumAlloc) ?></div>
      <div class="sub">予約期間中・承認済</div>
    </div>
    <div class="s-card avail">
      <div class="lbl">✅ 利用可能</div>
      <div class="num"><?= number_format($sumTotal - $sumLent - $sumAlloc) ?></div>
      <div class="sub">即引当可能数</div>
    </div>
    <div class="s-card util">
      <div class="lbl">📈 全体稼働率</div>
      <div class="num"><?= $overallUtil ?>%</div>
      <div class="sub">(貸出+引当)÷総在庫</div>
    </div>
  </div>

  <!-- カテゴリ絞込 -->
  <div class="cat-filter">
    <span class="label">📂 カテゴリ:</span>
    <a class="cat-chip <?= $currentCat === '' ? 'active' : '' ?>" href="?cat=">
      すべて <span class="b"><?= count($rows) ?></span>
    </a>
    <?php foreach ($catCounts as $cat => $cnt): ?>
      <a class="cat-chip <?= $currentCat === (string)$cat ? 'active' : '' ?>"
         href="?cat=<?= urlencode((string)$cat) ?>">
        <?= e((string)$cat) ?> <span class="b"><?= $cnt ?></span>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- 検索 -->
  <div class="search-bar">
    <input type="search" id="filter" placeholder="🔍 部材コード・名前で絞込" oninput="filterRows()">
    <span class="info">表示中: <strong id="visible-count"><?= count($rows) ?></strong> 件</span>
  </div>

  <div class="panel">
    <?php if (empty($rows)): ?>
      <div class="empty">部材が登録されていません。</div>
    <?php else: ?>
    <table id="inv-table">
      <thead>
        <tr>
          <th onclick="sortBy(0,this)">部材 <span class="arrow">▲▼</span></th>
          <th>カテゴリ</th>
          <th class="num" onclick="sortBy(2,this,'n')">総在庫 <span class="arrow">▲▼</span></th>
          <th class="num" onclick="sortBy(3,this,'n')">🚛 貸出中 <span class="arrow">▲▼</span></th>
          <th class="num" onclick="sortBy(4,this,'n')">📅 引当中 <span class="arrow">▲▼</span></th>
          <th class="num" onclick="sortBy(5,this,'n')">✅ 利用可能 <span class="arrow">▲▼</span></th>
          <th onclick="sortBy(6,this,'n')">稼働率 <span class="arrow">▲▼</span></th>
          <th class="num" onclick="sortBy(7,this,'n')">📅 未来予約 <span class="arrow">▲▼</span></th>
          <th></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r):
        if ($currentCat !== '' && (string)($r['category'] ?? '—') !== $currentCat) continue;
        $cat = (string) ($r['category'] ?? '—');
        $known = ['支柱','ブラケット','手摺','踏板','幅木','構造材'];
        $catCls = in_array($cat, $known, true) ? 'cat-' . $cat : 'cat-default';
        $availCls = '';
        if ($r['available_now'] <= 0) $availCls = 'danger';
        elseif ($r['total_stock'] > 0 && $r['available_now'] / max(1,$r['total_stock']) < 0.2) $availCls = 'warn';
        $lentPct  = $r['total_stock'] > 0 ? min(100, $r['currently_lent']  / $r['total_stock'] * 100) : 0;
        $allocPct = $r['total_stock'] > 0 ? min(100, $r['currently_allocated'] / $r['total_stock'] * 100) : 0;
      ?>
        <tr class="row" data-name="<?= e(strtolower(($r['code'] ?? '') . ' ' . $r['name'])) ?>">
          <td>
            <?php if (!empty($r['image_path'])): ?>
              <img class="thumb" src="<?= e($r['image_path']) ?>" alt="">
            <?php else: ?>
              <span class="thumb" style="display:inline-flex;align-items:center;justify-content:center;color:#cbd5e1;">📦</span>
            <?php endif; ?>
            <strong><?= e($r['name']) ?></strong>
            <?php if (!empty($r['code'])): ?>
              <br><span class="code"><?= e($r['code']) ?></span>
            <?php endif; ?>
          </td>
          <td><span class="cat <?= e($catCls) ?>"><?= e($cat) ?></span></td>
          <td class="num" data-v="<?= $r['total_stock'] ?>"><strong><?= number_format($r['total_stock']) ?></strong> <span style="color:#94a3b8;font-size:11px;"><?= e($r['unit']) ?></span></td>
          <td class="num" data-v="<?= $r['currently_lent'] ?>">
            <span class="cell-lent <?= $r['currently_lent'] === 0 ? 'zero' : '' ?>">
              <?= number_format($r['currently_lent']) ?>
            </span>
          </td>
          <td class="num" data-v="<?= $r['currently_allocated'] ?>">
            <span class="cell-alloc <?= $r['currently_allocated'] === 0 ? 'zero' : '' ?>">
              <?= number_format($r['currently_allocated']) ?>
            </span>
          </td>
          <td class="num" data-v="<?= $r['available_now'] ?>">
            <span class="cell-avail <?= $availCls ?>"><?= number_format($r['available_now']) ?></span>
          </td>
          <td data-v="<?= $r['utilization_pct'] ?>">
            <div class="util-bar" title="貸出 <?= $r['currently_lent'] ?> + 引当 <?= $r['currently_allocated'] ?> / 総 <?= $r['total_stock'] ?>">
              <div class="fill lent"  style="width:<?= $lentPct ?>%;"></div>
              <div class="fill alloc" style="width:<?= $allocPct ?>%;left:<?= $lentPct ?>%;"></div>
              <div class="pct"><?= $r['utilization_pct'] ?>%</div>
            </div>
          </td>
          <td class="num" data-v="<?= $r['upcoming_reserved'] ?>">
            <?php if ($r['upcoming_reserved'] > 0): ?>
              <span style="color:#1e40af;font-weight:700;"><?= number_format($r['upcoming_reserved']) ?></span>
            <?php else: ?>
              <span style="color:#cbd5e1;">0</span>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($r['currently_lent'] > 0): ?>
              <a class="detail-link" href="/admin/inventory/<?= $r['id'] ?>/lendings">貸出先 →</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

  <p style="margin-top:14px;font-size:12px;color:#64748b;">
    💡 <strong>📅 引当中</strong>: 今日が予約期間内・承認済(またはまだ申請中)で、まだ実出庫していない数量<br>
    💡 <strong>稼働率</strong>: (貸出中 + 引当中) ÷ 総在庫
  </p>
</main>

<script>
function filterRows() {
  const q = document.getElementById('filter').value.trim().toLowerCase();
  let visible = 0;
  document.querySelectorAll('tr.row').forEach(r => {
    const ok = !q || r.dataset.name.includes(q);
    r.style.display = ok ? '' : 'none';
    if (ok) visible++;
  });
  document.getElementById('visible-count').textContent = visible;
}
let sortDir = {};
function sortBy(col, th, type) {
  const tbody = document.querySelector('#inv-table tbody');
  const rows = Array.from(tbody.querySelectorAll('tr.row'));
  const dir = sortDir[col] = -(sortDir[col] || -1);
  rows.sort((a, b) => {
    const av = a.children[col].dataset.v ?? a.children[col].innerText;
    const bv = b.children[col].dataset.v ?? b.children[col].innerText;
    if (type === 'n') return (parseInt(av)||0) > (parseInt(bv)||0) ? dir : -dir;
    return String(av).localeCompare(String(bv), 'ja') * dir;
  });
  rows.forEach(r => tbody.appendChild(r));
}
</script>
</body></html>
