<?php
/** Admin 仕入先一覧 — 高密度リスト + グリッド切替 + フィルタ/ソート */
declare(strict_types=1);
/** @var array $suppliers */
/** @var string|null $success */

$activeCount   = count(array_filter($suppliers, fn($s) => (int)$s['is_active'] === 1));
$inactiveCount = count($suppliers) - $activeCount;

$hue = static function (string $name): int {
    $h = 0;
    for ($i = 0, $l = strlen($name); $i < $l; $i++) $h = ($h + ord($name[$i]) * 17) % 360;
    return $h;
};
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>仕入先マスタ | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f1f5f9;margin:0;color:#0f172a}

/* ─── Hero(コンパクト版) ─── */
.hero{
    background:linear-gradient(135deg,#1e3a8a 0%,#2563EB 100%);
    color:#fff;padding:20px 24px;
}
.hero-inner{max-width:1400px;margin:0 auto;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap}
.hero h1{margin:0;font-size:22px;font-weight:800;display:flex;align-items:center;gap:10px}
.hero p{margin:2px 0 0;font-size:13px;opacity:.85}
.hero .add-btn{
    padding:12px 22px;background:#fff;color:#1e3a8a;border:0;border-radius:10px;
    font-size:14px;font-weight:700;text-decoration:none;
    box-shadow:0 4px 12px rgba(0,0,0,.15);
}
.hero .add-btn:hover{transform:translateY(-2px);text-decoration:none}

main{max-width:1400px;margin:24px auto 48px;padding:0 24px}
.success{background:#dcfce7;color:#166534;padding:12px 16px;border-radius:10px;margin-bottom:16px;border-left:4px solid #16a34a;font-weight:600}

/* ─── ツールバー(検索 + フィルタ + ソート + ビュー切替) ─── */
.toolbar{
    background:#fff;padding:14px 18px;border-radius:12px;
    box-shadow:0 1px 3px rgba(0,0,0,.05);margin-bottom:16px;
    display:flex;gap:12px;align-items:center;flex-wrap:wrap;border:1px solid #e2e8f0;
}
.search-input{
    flex:1;min-width:220px;display:flex;align-items:center;gap:8px;
    border:1px solid #e2e8f0;border-radius:8px;padding:8px 12px;background:#f8fafc;
}
.search-input:focus-within{border-color:#2563EB;background:#fff}
.search-input input{flex:1;border:0;background:transparent;font-size:14px;outline:none}
.filter-chips{display:flex;gap:4px;background:#f1f5f9;padding:4px;border-radius:8px}
.filter-chips button{
    padding:6px 12px;background:transparent;border:0;border-radius:6px;
    font-size:13px;font-weight:600;color:#64748b;cursor:pointer;
}
.filter-chips button.active{background:#fff;color:#0f172a;box-shadow:0 1px 3px rgba(0,0,0,.1)}
.sort-select{
    padding:8px 12px;border:1px solid #e2e8f0;border-radius:8px;
    background:#fff;font-size:13px;cursor:pointer;
}
.view-toggle{display:flex;gap:0;background:#f1f5f9;padding:4px;border-radius:8px}
.view-toggle button{
    padding:6px 12px;background:transparent;border:0;border-radius:6px;font-size:13px;cursor:pointer;
    color:#64748b;
}
.view-toggle button.active{background:#fff;color:#2563EB;box-shadow:0 1px 3px rgba(0,0,0,.1)}
.result-count{font-size:13px;color:#64748b;font-weight:600;margin-left:auto}

/* ─── サマリ ─── */
.stats-row{display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap}
.stat-pill{
    background:#fff;padding:10px 18px;border-radius:10px;
    box-shadow:0 1px 3px rgba(0,0,0,.05);display:flex;align-items:center;gap:10px;
    border:1px solid #e2e8f0;font-size:13px;
}
.stat-pill .num{font-size:20px;font-weight:800}
.stat-pill .lbl{color:#64748b;font-weight:600}
.stat-total .num{color:#1e40af}
.stat-active .num{color:#166534}
.stat-inactive .num{color:#92400e}

/* ─── 高密度リストビュー(50件想定 / Grid で完全カラム整列) ─── */
.list-view{background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,.06);border:1px solid #e2e8f0}
.list-row{
    /* CSS Grid で全列を固定幅にし、行ごとにカラムが完全に揃うようにする */
    display:grid;
    grid-template-columns:
        38px              /* アバター */
        minmax(220px,1.6fr)  /* 名前+カナ */
        140px             /* 担当者 */
        150px             /* 電話 */
        minmax(180px,1fr)    /* メール */
        160px             /* 支払条件 */
        70px              /* ステータス */
        auto;             /* 操作ボタン */
    align-items:center;column-gap:14px;
    padding:12px 16px;
    border-bottom:1px solid #f1f5f9;text-decoration:none;color:inherit;
    transition:background .12s;
}
.list-row:last-child{border-bottom:0}
.list-row:hover{background:#f8fafc;text-decoration:none}
.list-row.inactive{opacity:.5;filter:grayscale(.5)}
.list-row .avatar-mini{
    width:38px;height:38px;border-radius:8px;
    display:flex;align-items:center;justify-content:center;
    color:#fff;font-size:16px;font-weight:800;
}
.list-row .name-block{min-width:0;overflow:hidden}
.list-row .name{font-size:15px;font-weight:700;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.list-row .kana{font-size:11px;color:#94a3b8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.list-row .info-cell{
    min-width:0;font-size:13px;color:#475569;
    display:flex;align-items:center;gap:5px;
}
.list-row .info-cell .ic{color:#cbd5e1;font-size:13px;flex-shrink:0;width:16px;text-align:center}
.list-row .info-cell.terms .ic{color:#f59e0b}
.list-row .info-cell .val{
    overflow:hidden;text-overflow:ellipsis;white-space:nowrap;
    flex:1;min-width:0;
}
.list-row .info-cell.empty .val{color:#cbd5e1;font-style:italic;font-size:12px}
.status-active{background:#dcfce7;color:#166534;padding:3px 8px;border-radius:999px;font-size:11px;font-weight:700;white-space:nowrap;justify-self:start}
.status-inactive{background:#fee2e2;color:#991b1b;padding:3px 8px;border-radius:999px;font-size:11px;font-weight:700;white-space:nowrap;justify-self:start}
.list-row .actions{display:flex;gap:6px;justify-self:end}
.list-row .btn-mini{
    padding:6px 12px;border:0;border-radius:6px;font-size:12px;font-weight:700;
    text-decoration:none;cursor:pointer;display:inline-flex;align-items:center;gap:3px;
}
.btn-mini.products{background:#0f766e;color:#fff}
.btn-mini.products:hover{background:#0d5e58;text-decoration:none}
.btn-mini.edit{background:#2563EB;color:#fff}
.btn-mini.edit:hover{background:#1d4ed8;text-decoration:none}
form.inline{margin:0;display:inline}

/* ヘッダ行(任意・カラム名表示) */
.list-header{
    display:grid;
    grid-template-columns:
        38px minmax(220px,1.6fr) 140px 150px minmax(180px,1fr) 160px 70px auto;
    align-items:center;column-gap:14px;
    padding:10px 16px;background:#f8fafc;
    border-bottom:2px solid #e2e8f0;
    font-size:11px;color:#64748b;font-weight:700;letter-spacing:.05em;
    text-transform:uppercase;
}
.list-header .actions{justify-self:end}

/* ─── グリッドビュー(切替) ─── */
.grid-view{display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:14px}
.supplier-card{
    background:#fff;border-radius:12px;overflow:hidden;
    box-shadow:0 1px 3px rgba(0,0,0,.06);border:1px solid #e2e8f0;
    transition:transform .15s,box-shadow .15s;display:flex;flex-direction:column;
}
.supplier-card:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(0,0,0,.08)}
.supplier-card.inactive{opacity:.5;filter:grayscale(.5)}
.card-head{padding:14px;display:flex;align-items:center;gap:10px;border-bottom:1px solid #f1f5f9}
.card-head .avatar{
    width:42px;height:42px;border-radius:10px;flex-shrink:0;
    display:flex;align-items:center;justify-content:center;
    color:#fff;font-size:18px;font-weight:800;
}
.card-head .meta{flex:1;min-width:0}
.card-head .name{margin:0;font-size:15px;font-weight:700;color:#0f172a;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.card-head .kana{font-size:10px;color:#94a3b8;margin:1px 0 0}
.card-body{padding:10px 14px;flex:1;display:flex;flex-direction:column;gap:5px;font-size:12px;color:#475569}
.card-body .row{display:flex;gap:6px;align-items:center;overflow:hidden}
.card-body .row .ic{color:#94a3b8;flex-shrink:0;width:14px}
.card-body .row .v{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1}
.card-body .row .v.empty{color:#cbd5e1;font-style:italic}
.card-foot{padding:10px 14px;background:#f8fafc;display:flex;gap:6px;justify-content:flex-end;border-top:1px solid #f1f5f9}
.card-foot .btn-mini{padding:6px 10px;font-size:11px}

/* ─── 空状態 ─── */
.empty{
    background:#fff;border-radius:12px;padding:60px 24px;text-align:center;border:2px dashed #cbd5e1;
}
.empty .icon-big{font-size:64px;margin-bottom:10px;opacity:.4}
.empty p{color:#64748b;margin:0 0 14px;font-size:14px}
.empty a{display:inline-block;padding:12px 24px;background:#2563EB;color:#fff;text-decoration:none;border-radius:10px;font-weight:700}

/* レスポンシブ: 画面が狭い時に列を順次省略しつつ整列維持 */
@media(max-width:1200px){
    .list-row, .list-header{
        grid-template-columns:
            38px minmax(200px,1.6fr) 130px 140px minmax(170px,1fr) 70px auto;
    }
    .list-row .info-cell.terms, .list-header .col-terms{display:none}
}
@media(max-width:980px){
    .list-row, .list-header{
        grid-template-columns:
            38px minmax(180px,1fr) 130px 140px 70px auto;
    }
    .list-row .info-cell.email, .list-header .col-email{display:none}
}
@media(max-width:780px){
    .list-row, .list-header{
        grid-template-columns:
            38px minmax(160px,1fr) 130px 70px auto;
    }
    .list-row .info-cell.phone, .list-header .col-phone{display:none}
}
@media(max-width:560px){
    .list-row, .list-header{
        grid-template-columns: 38px 1fr 70px auto;
    }
    .list-row .info-cell.contact, .list-header .col-contact{display:none}
}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>

<div class="hero">
    <div class="hero-inner">
        <div>
            <h1>🏢 仕入先マスタ管理</h1>
            <p>連絡先 / 取扱部材 / 支払条件をまとめて管理</p>
        </div>
        <a href="/admin/suppliers/create" class="add-btn">＋ 新規仕入先を登録</a>
    </div>
</div>

<main>
    <?php if (!empty($success)): ?>
        <div class="success">✓ <?= e($success) ?></div>
    <?php endif; ?>

    <!-- 統計サマリ -->
    <div class="stats-row">
        <div class="stat-pill stat-total">🏢<span class="num"><?= count($suppliers) ?></span><span class="lbl">登録総数</span></div>
        <div class="stat-pill stat-active">✓<span class="num"><?= $activeCount ?></span><span class="lbl">有効</span></div>
        <?php if ($inactiveCount > 0): ?>
        <div class="stat-pill stat-inactive">⏸<span class="num"><?= $inactiveCount ?></span><span class="lbl">無効</span></div>
        <?php endif; ?>
    </div>

    <!-- ツールバー -->
    <?php if (!empty($suppliers)): ?>
    <div class="toolbar">
        <div class="search-input">
            🔍<input type="text" id="search" placeholder="名前・カナ・担当者・電話・メールで絞り込み..." oninput="applyFilters()">
        </div>
        <div class="filter-chips">
            <button type="button" data-status="all" class="active" onclick="setFilter('status', this)">すべて</button>
            <button type="button" data-status="active"   onclick="setFilter('status', this)">✓ 有効</button>
            <button type="button" data-status="inactive" onclick="setFilter('status', this)">⏸ 無効</button>
        </div>
        <select class="sort-select" id="sort" onchange="applyFilters()">
            <option value="name">並び: カナ昇順</option>
            <option value="name-desc">並び: カナ降順</option>
            <option value="recent">並び: 最近追加</option>
            <option value="oldest">並び: 古い順</option>
        </select>
        <div class="view-toggle">
            <button type="button" data-view="list" class="active" onclick="setView('list', this)">📋 リスト</button>
            <button type="button" data-view="grid"           onclick="setView('grid', this)">▦ グリッド</button>
        </div>
        <span class="result-count" id="result-count"><?= count($suppliers) ?> 件</span>
    </div>
    <?php endif; ?>

    <?php if (empty($suppliers)): ?>
        <div class="empty">
            <div class="icon-big">🏢</div>
            <p>仕入先が登録されていません。</p>
            <a href="/admin/suppliers/create">＋ 新規仕入先を登録</a>
        </div>
    <?php else: ?>

    <!-- リストビュー(デフォルト) -->
    <div class="list-view" id="list-view">
        <div class="list-header">
            <span></span>
            <span>仕入先 / カナ</span>
            <span class="col-contact">担当者</span>
            <span class="col-phone">電話</span>
            <span class="col-email">メール</span>
            <span class="col-terms">支払条件</span>
            <span>状態</span>
            <span class="actions">操作</span>
        </div>
        <?php foreach ($suppliers as $s):
            $name    = (string) $s['name'];
            $h       = $hue($name);
            $initial = mb_substr($name, 0, 1);
            $isActive = (int) $s['is_active'] === 1;
            $searchKey = mb_strtolower(implode(' ', array_filter([
                $s['name'], $s['name_kana'] ?? '',
                $s['contact_name'] ?? '', $s['email'] ?? '', $s['phone'] ?? '',
            ])));
        ?>
        <div class="list-row <?= $isActive ? '' : 'inactive' ?>"
             data-search="<?= e($searchKey) ?>"
             data-status="<?= $isActive ? 'active' : 'inactive' ?>"
             data-name-kana="<?= e(mb_strtolower($s['name_kana'] ?? $s['name'])) ?>"
             data-id="<?= (int)$s['id'] ?>">
            <div class="avatar-mini" style="background:linear-gradient(135deg,hsl(<?= $h ?>,65%,55%),hsl(<?= ($h + 40) % 360 ?>,65%,45%));">
                <?= e($initial) ?>
            </div>
            <div class="name-block">
                <div class="name"><?= e($name) ?></div>
                <div class="kana"><?= e($s['name_kana'] ?? '') ?></div>
            </div>
            <div class="info-cell contact <?= empty($s['contact_name']) ? 'empty' : '' ?>">
                <span class="ic">👤</span><span class="val"><?= e($s['contact_name'] ?? '未登録') ?></span>
            </div>
            <div class="info-cell phone <?= empty($s['phone']) ? 'empty' : '' ?>">
                <span class="ic">📞</span><span class="val"><?= e($s['phone'] ?? '未登録') ?></span>
            </div>
            <div class="info-cell email <?= empty($s['email']) ? 'empty' : '' ?>">
                <span class="ic">✉</span><span class="val"><?= e($s['email'] ?? '未登録') ?></span>
            </div>
            <div class="info-cell terms <?= empty($s['payment_terms']) ? 'empty' : '' ?>">
                <span class="ic">💴</span><span class="val"><?= e($s['payment_terms'] ?? '未登録') ?></span>
            </div>
            <div class="status">
                <span class="<?= $isActive ? 'status-active' : 'status-inactive' ?>"><?= $isActive ? '✓有効' : '⏸無効' ?></span>
            </div>
            <div class="actions">
                <a class="btn-mini products" href="/admin/suppliers/<?= (int)$s['id'] ?>" title="取扱部材を見る">📦</a>
                <a class="btn-mini edit" href="/admin/suppliers/<?= (int)$s['id'] ?>/edit" title="編集">✏️</a>
                <?php if ($isActive): ?>
                    <form class="inline" method="POST" action="/admin/suppliers/<?= (int)$s['id'] ?>/delete"
                          onsubmit="return confirm('「<?= e($name) ?>」を無効化します。よろしいですか?');">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn-mini" style="background:#fff;color:#DC2626;border:1px solid #fca5a5;" title="無効化">⏸</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- グリッドビュー -->
    <div class="grid-view" id="grid-view" style="display:none;">
        <?php foreach ($suppliers as $s):
            $name    = (string) $s['name'];
            $h       = $hue($name);
            $initial = mb_substr($name, 0, 1);
            $isActive = (int) $s['is_active'] === 1;
            $searchKey = mb_strtolower(implode(' ', array_filter([
                $s['name'], $s['name_kana'] ?? '',
                $s['contact_name'] ?? '', $s['email'] ?? '', $s['phone'] ?? '',
            ])));
        ?>
        <div class="supplier-card <?= $isActive ? '' : 'inactive' ?>"
             data-search="<?= e($searchKey) ?>"
             data-status="<?= $isActive ? 'active' : 'inactive' ?>"
             data-name-kana="<?= e(mb_strtolower($s['name_kana'] ?? $s['name'])) ?>"
             data-id="<?= (int)$s['id'] ?>">
            <div class="card-head">
                <div class="avatar" style="background:linear-gradient(135deg,hsl(<?= $h ?>,65%,55%),hsl(<?= ($h + 40) % 360 ?>,65%,45%));">
                    <?= e($initial) ?>
                </div>
                <div class="meta">
                    <p class="name"><?= e($name) ?></p>
                    <p class="kana"><?= e($s['name_kana'] ?? '') ?></p>
                </div>
                <span class="<?= $isActive ? 'status-active' : 'status-inactive' ?>"><?= $isActive ? '✓' : '⏸' ?></span>
            </div>
            <div class="card-body">
                <div class="row"><span class="ic">👤</span><span class="v <?= empty($s['contact_name']) ? 'empty' : '' ?>"><?= e($s['contact_name'] ?? '未登録') ?></span></div>
                <div class="row"><span class="ic">📞</span><span class="v <?= empty($s['phone']) ? 'empty' : '' ?>"><?= e($s['phone'] ?? '未登録') ?></span></div>
                <div class="row"><span class="ic">✉</span><span class="v <?= empty($s['email']) ? 'empty' : '' ?>"><?= e($s['email'] ?? '未登録') ?></span></div>
                <?php if (!empty($s['payment_terms'])): ?>
                <div class="row"><span class="ic">💴</span><span class="v"><?= e($s['payment_terms']) ?></span></div>
                <?php endif; ?>
            </div>
            <div class="card-foot">
                <a class="btn-mini products" href="/admin/suppliers/<?= (int)$s['id'] ?>">📦 取扱部材</a>
                <a class="btn-mini edit" href="/admin/suppliers/<?= (int)$s['id'] ?>/edit">✏️ 編集</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php endif; ?>
</main>

<script>
const state = {
    view: localStorage.getItem('supplier-view') || 'list',
    status: 'all',
};

function setView(view, btn) {
    state.view = view;
    localStorage.setItem('supplier-view', view);
    document.querySelectorAll('.view-toggle button').forEach(b => b.classList.toggle('active', b.dataset.view === view));
    document.getElementById('list-view').style.display = (view === 'list') ? '' : 'none';
    document.getElementById('grid-view').style.display = (view === 'grid') ? 'grid' : 'none';
}

function setFilter(key, btn) {
    state[key] = btn.dataset[key];
    btn.parentElement.querySelectorAll('button').forEach(b => b.classList.toggle('active', b === btn));
    applyFilters();
}

function applyFilters() {
    const q = (document.getElementById('search')?.value || '').trim().toLowerCase();
    const sort = document.getElementById('sort')?.value || 'name';
    let visibleCount = 0;

    ['list-view', 'grid-view'].forEach(containerId => {
        const c = document.getElementById(containerId);
        if (!c) return;
        const items = Array.from(c.children);

        items.forEach(el => {
            const matchSearch = !q || (el.dataset.search || '').includes(q);
            const matchStatus = state.status === 'all' || el.dataset.status === state.status;
            const show = matchSearch && matchStatus;
            el.style.display = show ? '' : 'none';
            if (containerId === 'list-view' && show) visibleCount++;
        });

        const visible = items.filter(el => el.style.display !== 'none');
        visible.sort((a, b) => {
            // 1) まず「無効」を常に末尾に固定(選択中のソート条件にかかわらず)
            const aActive = a.dataset.status === 'active' ? 0 : 1;
            const bActive = b.dataset.status === 'active' ? 0 : 1;
            if (aActive !== bActive) return aActive - bActive;
            // 2) 同じ有効状態の中で、選択された並び順を適用
            switch (sort) {
                case 'name-desc': return (b.dataset.nameKana || '').localeCompare(a.dataset.nameKana || '');
                case 'recent':    return parseInt(b.dataset.id) - parseInt(a.dataset.id);
                case 'oldest':    return parseInt(a.dataset.id) - parseInt(b.dataset.id);
                default:          return (a.dataset.nameKana || '').localeCompare(b.dataset.nameKana || '');
            }
        });
        visible.forEach(el => c.appendChild(el));
    });

    const count = document.getElementById('result-count');
    if (count) count.textContent = visibleCount + ' 件';
}

window.addEventListener('DOMContentLoaded', () => {
    const btn = document.querySelector(`.view-toggle button[data-view="${state.view}"]`);
    if (btn) setView(state.view, btn);
    applyFilters();
});
</script>
</body></html>
