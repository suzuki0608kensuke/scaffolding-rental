<?php
/** Customer 在庫確認(閲覧のみ) C-04 */
declare(strict_types=1);
/** @var string|null $error */
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>在庫確認 | 足場レンタル管理システム</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            font-family: "Noto Sans JP", sans-serif;
            background: #f3f4f6; margin: 0; min-height: 100vh; color: #1f2937;
        }
        header {
            background: #2563EB; color: #fff; padding: 16px 24px;
            display: flex; justify-content: space-between; align-items: center;
        }
        header h1 { margin: 0; font-size: 18px; }
        main { max-width: 1100px; margin: 24px auto; padding: 0 16px; }
        .card { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.05); margin-bottom: 16px; }
        h2 { margin: 0 0 12px; font-size: 16px; color: #1f2937; }
        .form-row { display: flex; gap: 12px; align-items: end; flex-wrap: wrap; }
        label { display: block; font-size: 13px; }
        label > span { display: block; margin-bottom: 4px; font-weight: 600; }
        input[type=date] { padding: 8px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; }
        button.secondary {
            padding: 10px 20px; background: #2563EB; color: #fff;
            border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer;
        }
        button.secondary:hover { background: #1d4ed8; }
        button.secondary:disabled { background: #9ca3af; cursor: wait; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #e5e7eb; }
        th { background: #f9fafb; font-weight: 600; font-size: 13px; color: #374151; }
        td.num, th.num { text-align: right; font-variant-numeric: tabular-nums; }
        .bar { display: inline-block; width: 80px; height: 8px; background: #e5e7eb; border-radius: 4px; overflow: hidden; vertical-align: middle; margin-right: 6px; }
        .bar > span { display: block; height: 100%; }
        .ok   { color: #16A34A; font-weight: 600; }
        .warn { color: #D97706; font-weight: 600; }
        .ng   { color: #DC2626; font-weight: 600; }

        /* 行の色分け */
        tr.row-ok   { background: #fff; }
        tr.row-warn { background: #fffbeb; }
        tr.row-ng   { background: #fef2f2; opacity: 0.65; }

        /* カテゴリバッジ */
        .cat { display:inline-block; padding:3px 10px; border-radius:999px; font-size:11px; font-weight:700; white-space:nowrap; }
        .cat-支柱             { background: #dbeafe; color: #1e40af; }
        .cat-ブラケット       { background: #ede9fe; color: #5b21b6; }
        .cat-手摺             { background: #fce7f3; color: #9d174d; }
        .cat-踏板             { background: #d1fae5; color: #065f46; }
        .cat-幅木             { background: #fef3c7; color: #78350f; }
        .cat-構造材           { background: #fee2e2; color: #991b1b; }
        .cat-ジャッキ・ベース { background: #e0e7ff; color: #3730a3; }
        .cat-アダプター       { background: #fde68a; color: #78350f; }
        .cat-階段             { background: #cffafe; color: #155e75; }
        .cat-安全用品         { background: #fbcfe8; color: #831843; }
        .cat-default          { background: #e5e7eb; color: #374151; }

        .empty { text-align: center; color: #6b7280; padding: 40px 0; }
        .error-msg { background: #fef2f2; color: #DC2626; padding: 10px; border-radius: 6px; margin-top: 8px; }
        .spinner {
            display: inline-block; width: 16px; height: 16px;
            border: 2px solid #d1d5db; border-top-color: #2563EB;
            border-radius: 50%; animation: spin 0.8s linear infinite;
            vertical-align: middle; margin-right: 8px;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* 見積へ進む CTA */
        .cta-next {
            text-align: center; padding: 20px;
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            border-radius: 12px; border: 2px dashed #93c5fd;
        }
        .cta-next p { margin: 0 0 12px; color: #1e40af; font-weight: 600; }
        .cta-next a {
            display: inline-block; padding: 12px 24px;
            background: #2563EB; color: #fff; text-decoration: none;
            border-radius: 8px; font-weight: 700; font-size: 15px;
        }
        .cta-next a:hover { background: #1d4ed8; }
    </style>
</head>
<body>
    <?php require APP_PATH . '/Views/partials/customer_toolbar.php'; ?>
    <header>
        <h1>在庫確認</h1>
    </header>

    <main>
        <?php if (!empty($error)): ?>
            <div class="error-msg" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <section class="card">
            <h2>① 期間を指定 → 「在庫を確認する」</h2>
            <div class="form-row">
                <label>
                    <span>貸出開始日</span>
                    <input type="date" id="start" required>
                </label>
                <label>
                    <span>貸出終了日</span>
                    <input type="date" id="end" required>
                </label>
                <button type="button" class="secondary" id="check-btn">在庫を確認する</button>
            </div>
            <div id="error-msg" class="error-msg" style="display:none;"></div>
        </section>

        <section class="card">
            <h2>② 利用可能在庫</h2>
            <div id="status" class="empty">期間を指定して「在庫を確認する」を押してください。</div>
            <table id="result-table" style="display:none;">
                <thead>
                    <tr>
                        <th style="width:60px;">画像</th>
                        <th>カテゴリ</th>
                        <th>部材名</th>
                        <th class="num">単価/日</th>
                        <th class="num">総在庫</th>
                        <th class="num">利用可能</th>
                        <th>状況</th>
                    </tr>
                </thead>
                <tbody id="result-body"></tbody>
            </table>
        </section>

        <section class="card cta-next">
            <p>💡 見積を作成するには「見積ウィザード」をご利用ください。</p>
            <a href="/quotes/create">📝 見積を作成する →</a>
        </section>
    </main>

    <script>
    (function () {
        const $start  = document.getElementById('start');
        const $end    = document.getElementById('end');
        const $btn    = document.getElementById('check-btn');
        const $err    = document.getElementById('error-msg');
        const $status = document.getElementById('status');
        const $table  = document.getElementById('result-table');
        const $body   = document.getElementById('result-body');

        // 既定値: 今日 〜 1週間後
        const today    = new Date();
        const weekLater = new Date(); weekLater.setDate(today.getDate() + 7);
        $start.value = today.toISOString().slice(0, 10);
        $end.value   = weekLater.toISOString().slice(0, 10);

        function showError(msg) { $err.textContent = msg; $err.style.display = 'block'; }
        function clearError()   { $err.style.display = 'none'; }

        function classify(available, total) {
            if (available <= 0)          return { cls: 'ng',   label: '在庫切れ' };
            if (available < total * 0.2) return { cls: 'warn', label: '残少' };
            return { cls: 'ok', label: '余裕あり' };
        }

        async function fetchStock() {
            clearError();
            const start = $start.value, end = $end.value;
            if (!start || !end) { showError('開始日と終了日を入力してください。'); return; }
            if (start > end)    { showError('開始日は終了日以前を指定してください。'); return; }

            $btn.disabled = true;
            $status.innerHTML = '<span class="spinner"></span>在庫を計算しています...';
            $status.style.display = 'block';
            $table.style.display  = 'none';

            try {
                const params = new URLSearchParams({ start, end });
                const res = await fetch('/inventory/check?' + params, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                });
                const json = await res.json();
                if (!json.success) throw new Error(json.message || '在庫の取得に失敗しました');
                renderTable(json.data);
            } catch (e) {
                showError(e.message);
                $status.textContent = '取得に失敗しました。';
            } finally {
                $btn.disabled = false;
            }
        }

        function renderTable(rows) {
            if (!rows.length) {
                $status.textContent = '部材が登録されていません。';
                $table.style.display = 'none';
                return;
            }
            $body.innerHTML = rows.map(r => {
                const c = classify(r.available, r.total_stock);
                const pct = r.total_stock > 0 ? Math.max(0, Math.min(100, (r.available / r.total_stock) * 100)) : 0;
                const barColor = c.cls === 'ok' ? '#16A34A' : c.cls === 'warn' ? '#D97706' : '#DC2626';
                const catLabel = r.category || '—';
                const knownCats = ['支柱','ブラケット','手摺','踏板','幅木','構造材','ジャッキ・ベース','アダプター','階段','安全用品'];
                const catCls = knownCats.includes(catLabel) ? `cat-${catLabel}` : 'cat-default';
                // 画像 or カテゴリ絵文字フォールバック
                const emojiMap = {'支柱':'🪧','ブラケット':'🔧','手摺':'🛡','踏板':'🟫','幅木':'📏','構造材':'🏗','ジャッキ・ベース':'⚙','アダプター':'🔌','階段':'🪜','安全用品':'⚠'};
                const thumb = r.image_path
                    ? `<img class="mat-thumb" src="/${escape(r.image_path)}" style="width:48px;height:48px;" loading="lazy" alt="">`
                    : `<div class="mat-thumb mat-thumb-placeholder" style="width:48px;height:48px;font-size:24px;">${emojiMap[catLabel] || '📦'}</div>`;
                return `
                    <tr class="row-${c.cls}">
                        <td>${thumb}</td>
                        <td><span class="cat ${catCls}">${escape(catLabel)}</span></td>
                        <td>${escape(r.name)}</td>
                        <td class="num">¥${(r.default_price_per_day || 0).toLocaleString()}</td>
                        <td class="num">${r.total_stock} ${escape(r.unit)}</td>
                        <td class="num"><strong>${r.available}</strong> ${escape(r.unit)}</td>
                        <td>
                            <span class="bar"><span style="width:${pct}%;background:${barColor};"></span></span>
                            <span class="${c.cls}">${c.label}</span>
                        </td>
                    </tr>`;
            }).join('');
            $status.style.display = 'none';
            $table.style.display  = 'table';
        }

        function escape(s) {
            return String(s ?? '').replace(/[&<>"']/g, c => ({
                '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
            }[c]));
        }

        $btn.addEventListener('click', fetchStock);
    })();
    </script>
</body>
</html>
