<?php
/** Admin 部材画像 ZIP 一括アップロード */
declare(strict_types=1);
/** @var array $materials */
/** @var array|null $result */
/** @var string|null $error */

// コード一覧(マッチング対象として案内表示)
$withCode = array_values(array_filter($materials, static fn(array $m): bool => !empty($m['code'])));
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>部材画像 一括アップロード | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#0f172a}
header{background:#1f2937;color:#fff;padding:18px 24px;display:flex;justify-content:space-between;align-items:center}
header h1{margin:0;font-size:18px}
main{max-width:960px;margin:24px auto;padding:0 16px}
.alert{padding:12px;border-radius:8px;margin-bottom:16px;font-size:14px}
.alert.error{background:#fef2f2;color:#DC2626;border:1px solid #fecaca}
.card{background:#fff;padding:24px;border-radius:12px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px}
h2{margin:0 0 16px;font-size:18px;color:#0f172a;display:flex;align-items:center;gap:8px}

/* アップロードフォーム */
.upload-zone{
    border:3px dashed #cbd5e1;border-radius:12px;padding:32px;text-align:center;
    background:#f8fafc;transition:all .15s;
}
.upload-zone:hover{border-color:#2563EB;background:#eff6ff}
.upload-zone .icon{font-size:48px;margin-bottom:8px}
.upload-zone p{margin:6px 0;color:#64748b;font-size:14px}
.upload-zone input[type=file]{margin:12px 0;padding:8px;background:#fff;border:1px solid #cbd5e1;border-radius:6px;font-size:14px}
.upload-zone .options{margin-top:12px;font-size:14px}
.upload-zone .options label{display:inline-flex;gap:6px;align-items:center;cursor:pointer}

/* マッチング案内 */
.code-list-summary{
    cursor:pointer;background:#f8fafc;padding:12px 16px;border-radius:8px;
    font-weight:600;color:#475569;
}
.code-list-grid{
    display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));
    gap:6px;font-size:12px;padding:12px 16px;
}
.code-list-grid .item{
    padding:6px 10px;background:#f1f5f9;border-radius:4px;
    display:flex;justify-content:space-between;gap:6px;
}
.code-list-grid code{font-weight:700;color:#0f172a;font-family:"SF Mono",Consolas,monospace}
.code-list-grid .name{color:#64748b;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:11px}

/* 結果表示 */
.result-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:20px}
.stat-box{padding:18px;border-radius:10px;text-align:center}
.stat-box .num{font-size:32px;font-weight:800}
.stat-box .lbl{font-size:13px;font-weight:600;margin-top:4px}
.stat-matched{background:#dcfce7;color:#166534}
.stat-skipped{background:#fef3c7;color:#92400e}
.stat-unmatched{background:#fee2e2;color:#991b1b}

.result-list{margin-top:16px}
.result-list h3{font-size:14px;color:#475569;margin:16px 0 8px}
.result-list ul{margin:0;padding:0;list-style:none}
.result-list li{padding:8px 12px;background:#f8fafc;border-radius:6px;margin-bottom:4px;font-size:13px;display:flex;gap:10px;align-items:center}
.result-list li .check-mark{color:#16a34a;font-weight:700}
.result-list li .skip-mark{color:#d97706}
.result-list li .x-mark{color:#dc2626}
.result-list li code{font-family:"SF Mono",Consolas,monospace;background:#fff;padding:2px 6px;border-radius:3px}

.btn{
    display:inline-block;padding:14px 28px;border:0;border-radius:10px;
    font-size:16px;font-weight:700;cursor:pointer;text-decoration:none;
}
.btn-primary{background:#2563EB;color:#fff}
.btn-primary:hover{background:#1d4ed8}
.btn-secondary{background:#e5e7eb;color:#1f2937}
.actions{display:flex;justify-content:space-between;margin-top:16px}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header><h1>📦 部材画像 ZIP 一括アップロード</h1>
<a href="/admin/materials" style="color:#fff;text-decoration:none;font-size:14px;">← 部材マスタ一覧</a></header>
<main>

<?php if (!empty($error)): ?>
    <div class="alert error">⚠ <?= e($error) ?></div>
<?php endif; ?>

<!-- 結果表示 -->
<?php if ($result): ?>
<div class="card">
    <h2>📊 アップロード結果</h2>
    <p style="color:#475569;font-size:14px;margin:0 0 12px;">
        ZIP 内の画像ファイル数: <strong><?= (int) $result['totalImages'] ?></strong> 件
    </p>
    <div class="result-stats">
        <div class="stat-box stat-matched">
            <div class="num"><?= count($result['matched']) ?></div>
            <div class="lbl">✅ マッチして登録</div>
        </div>
        <div class="stat-box stat-skipped">
            <div class="num"><?= count($result['skipped']) ?></div>
            <div class="lbl">⏭ スキップ(既存あり)</div>
        </div>
        <div class="stat-box stat-unmatched">
            <div class="num"><?= count($result['unmatched']) ?></div>
            <div class="lbl">❌ マッチせず</div>
        </div>
    </div>

    <?php if (!empty($result['matched'])): ?>
    <div class="result-list">
        <h3>✅ 正常に登録された画像 (<?= count($result['matched']) ?>件)</h3>
        <ul>
            <?php foreach ($result['matched'] as $r): ?>
                <li><span class="check-mark">✓</span><code><?= e($r['code']) ?></code><?= e($r['name']) ?> ← <?= e($r['file']) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <?php if (!empty($result['skipped'])): ?>
    <div class="result-list">
        <h3>⏭ スキップされた画像 (<?= count($result['skipped']) ?>件)</h3>
        <p style="font-size:12px;color:#94a3b8;margin:0 0 8px;">既に画像が登録済みです。上書きしたい場合は「既存画像を上書きする」にチェックして再実行してください。</p>
        <ul>
            <?php foreach ($result['skipped'] as $r): ?>
                <li><span class="skip-mark">⏭</span><code><?= e($r['code']) ?></code><?= e($r['name']) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <?php if (!empty($result['unmatched'])): ?>
    <div class="result-list">
        <h3>❌ マッチしなかった画像 (<?= count($result['unmatched']) ?>件)</h3>
        <p style="font-size:12px;color:#94a3b8;margin:0 0 8px;">ファイル名(拡張子なし)が部材コードと一致しませんでした。下の「マッチング対象コード一覧」と照合してください。</p>
        <ul>
            <?php foreach ($result['unmatched'] as $f): ?>
                <li><span class="x-mark">✗</span><?= e($f) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- アップロードフォーム -->
<div class="card">
    <h2>📤 ZIP ファイルをアップロード</h2>
    <p style="color:#475569;font-size:14px;margin:0 0 16px;line-height:1.7;">
        ZIP に格納された画像ファイルの <strong>ファイル名(拡張子なし)</strong> を <strong>部材コード</strong> として自動マッチングします。<br>
        例: <code>KSP-1800.jpg</code> → 部材コード <code>KSP-1800</code> の「支柱 1800mm」に登録。
    </p>
    <form method="POST" action="/admin/materials/bulk-upload" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="upload-zone">
            <div class="icon">📦</div>
            <p><strong>ZIP ファイルを選択してください</strong></p>
            <input type="file" name="zip_file" accept=".zip,application/zip" required>
            <p style="font-size:12px;">対応画像: JPEG / PNG / WEBP / GIF / 最大 ZIP サイズ: 100MB</p>
            <div class="options">
                <label>
                    <input type="checkbox" name="overwrite" value="1">
                    既存の画像を上書きする(チェックなしの場合、画像が既にある部材はスキップされます)
                </label>
            </div>
        </div>
        <div class="actions">
            <a href="/admin/materials" class="btn btn-secondary">← 部材マスタ一覧へ</a>
            <button type="submit" class="btn btn-primary">📦 ZIP をアップロード</button>
        </div>
    </form>
</div>

<!-- 部材コード一覧(リファレンス用) -->
<div class="card">
    <details>
        <summary class="code-list-summary">📋 マッチング対象コード一覧 (<?= count($withCode) ?>件) — クリックで展開</summary>
        <div class="code-list-grid">
            <?php foreach ($withCode as $m): ?>
                <div class="item"><code><?= e($m['code']) ?></code><span class="name"><?= e($m['name']) ?></span></div>
            <?php endforeach; ?>
        </div>
    </details>
    <p style="font-size:12px;color:#94a3b8;margin:12px 0 0;">
        💡 ZIP 内のファイル名を上記のコードと一致させてください(例: <code>KSP-1800.jpg</code>)。<br>
        サブディレクトリ構造は無視されます(再帰的に画像を探します)。
    </p>
</div>

</main>
</body></html>
