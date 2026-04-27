<?php
/** Admin 倉庫ピッキング画面 */
declare(strict_types=1);
/** @var string $range */
/** @var string $rangeLabel */
/** @var array  $reservations */
/** @var array  $totals */
/** @var string|null $routeUrl */

// QR コード(api.qrserver.com の無料サービスを使用 — オフライン環境ではブロックされる場合あり)
$qrBase = 'https://api.qrserver.com/v1/create-qr-code/?size=120x120&margin=2&data=';
// 予約詳細 URL を絶対 URL で組み立て(HTTPS/HTTP どちらでも対応)
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host   = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost:8080');
$baseUrl = $scheme . '://' . $host;

$ranges = [
    'today'    => '本日',
    'tomorrow' => '明日',
    'week'     => '今後7日',
    'all'      => 'すべて',
];
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>倉庫ピッキング | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#0f172a}
header{background:#0f766e;color:#fff;padding:18px 24px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px}
header h1{margin:0;font-size:20px;display:flex;align-items:center;gap:10px}
header .badge{background:#ccfbf1;color:#115e59;padding:4px 12px;border-radius:999px;font-size:13px;font-weight:700}
header .print-btn{background:#fff;color:#0f766e;border:0;padding:10px 18px;border-radius:8px;font-weight:700;cursor:pointer;font-size:14px}
header .print-btn:hover{background:#f0fdfa}
main{max-width:1200px;margin:24px auto;padding:0 16px}

/* レンジ切替タブ */
.range-tabs{display:flex;gap:8px;margin-bottom:24px;flex-wrap:wrap}
.range-tabs a{
    padding:14px 28px;background:#fff;border:2px solid #e2e8f0;border-radius:12px;
    text-decoration:none;color:#334155;font-weight:700;font-size:15px;
    transition:all .15s;
}
.range-tabs a:hover{border-color:#0f766e;color:#0f766e;text-decoration:none}
.range-tabs a.active{background:#0f766e;color:#fff;border-color:#0f766e;box-shadow:0 4px 12px rgba(15,118,110,.25)}

/* セクションタイトル */
h2.section{
    font-size:18px;color:#0f172a;margin:28px 0 14px;display:flex;align-items:center;gap:10px;
}
h2.section .icon{font-size:24px}
h2.section .count{margin-left:auto;font-size:13px;color:#64748b;font-weight:500}

.empty-card{background:#fff;border-radius:12px;padding:48px;text-align:center;color:#94a3b8;font-size:16px}

/* ─── 集計テーブル(全部材まとめ) ─── */
.totals-card{background:#fff;border-radius:12px;box-shadow:0 2px 6px rgba(0,0,0,.06);overflow:hidden;margin-bottom:24px;border:2px solid #14b8a6}
.totals-card .head{background:linear-gradient(135deg,#ccfbf1 0%,#99f6e4 100%);padding:16px 20px;border-bottom:1px solid #5eead4}
.totals-card .head h3{margin:0;font-size:16px;color:#115e59;display:flex;align-items:center;gap:8px}
.totals-card .head p{margin:4px 0 0;font-size:13px;color:#0f766e}
table.totals{width:100%;border-collapse:collapse}
table.totals th,table.totals td{padding:14px 16px;text-align:left;border-bottom:1px solid #f1f5f9}
table.totals th{background:#f8fafc;font-weight:700;font-size:14px;color:#475569}
table.totals td{font-size:15px}
table.totals .qty-big{font-size:24px;font-weight:800;color:#0f766e;text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
table.totals .qty-big small{font-size:13px;color:#94a3b8;font-weight:500;margin-left:2px}
table.totals .breakdown{font-size:11px;color:#94a3b8;margin-top:2px}
.cat{display:inline-block;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;white-space:nowrap}
.cat-支柱{background:#dbeafe;color:#1e40af}
.cat-ブラケット{background:#ede9fe;color:#5b21b6}
.cat-手摺{background:#fce7f3;color:#9d174d}
.cat-踏板{background:#d1fae5;color:#065f46}
.cat-幅木{background:#fef3c7;color:#78350f}
.cat-構造材{background:#fee2e2;color:#991b1b}
.cat-default{background:#e5e7eb;color:#374151}
.code{font-family:"SF Mono",Consolas,monospace;font-size:12px;color:#64748b}

/* ─── 現場別カード ─── */
.site-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(360px,1fr));gap:16px}
.site-card{background:#fff;border-radius:12px;box-shadow:0 2px 6px rgba(0,0,0,.06);overflow:hidden;border-left:6px solid #0f766e}
.site-card .head{padding:14px 18px;background:linear-gradient(135deg,#f0fdfa 0%,#fff 100%);border-bottom:1px solid #f1f5f9}
.site-card .no{font-family:"SF Mono",Consolas,monospace;font-size:13px;color:#0f766e;font-weight:700}
.site-card h3{margin:4px 0 6px;font-size:17px;color:#0f172a}
.site-card .meta{font-size:13px;color:#475569;line-height:1.5}
.site-card .meta strong{color:#0f172a}
.site-card .due{
    display:inline-block;background:#fef3c7;color:#92400e;
    padding:4px 10px;border-radius:6px;font-size:12px;font-weight:700;margin-top:6px;
}
.site-card .due.today{background:#fee2e2;color:#991b1b;animation:pulse 2s ease-in-out infinite}
@keyframes pulse{0%,100%{opacity:1}50%{opacity:.6}}
.site-card .items{padding:8px 0}
.site-card .item-row{display:flex;align-items:center;padding:10px 18px;gap:10px;border-top:1px solid #f8fafc}
.site-card .item-row:hover{background:#f8fafc}
.site-card .check{
    width:24px;height:24px;border:2px solid #cbd5e1;border-radius:6px;cursor:pointer;
    display:flex;align-items:center;justify-content:center;flex-shrink:0;
    background:#fff;
}
.site-card .check.checked{background:#10b981;border-color:#10b981;color:#fff}
.site-card .item-name{flex:1;font-size:14px;color:#0f172a;font-weight:500}
.site-card .item-name .sub{font-size:11px;color:#94a3b8;display:block}
.site-card .item-qty{font-size:18px;font-weight:800;color:#0f172a;font-variant-numeric:tabular-nums}
.site-card .item-qty small{font-size:12px;color:#94a3b8;font-weight:500;margin-left:2px}
.site-card .actions{padding:14px 18px;background:#f8fafc;display:flex;gap:8px}
.site-card .actions a{
    flex:1;text-align:center;padding:12px;background:#0f766e;color:#fff;
    text-decoration:none;border-radius:8px;font-weight:700;font-size:14px;
}
.site-card .actions a:hover{background:#0d5e58;text-decoration:none}
.site-card .actions a.secondary{background:#fff;color:#0f766e;border:2px solid #0f766e}
.site-card .actions a.secondary:hover{background:#f0fdfa}

/* 置き場所バッジ */
.loc-badge{
    display:inline-block;background:#fef3c7;color:#92400e;
    padding:2px 8px;border-radius:4px;font-size:11px;font-weight:700;
    font-family:"SF Mono",Consolas,monospace;letter-spacing:.05em;
    margin-right:6px;
}
.loc-badge.empty{background:#f3f4f6;color:#9ca3af}

/* QRコード */
.qr-wrap{
    display:flex;flex-direction:column;align-items:center;gap:4px;
    padding:8px;background:#fff;border:1px solid #e5e7eb;border-radius:8px;
    flex-shrink:0;
}
.qr-wrap img{display:block;width:80px;height:80px}
.qr-wrap .qr-label{font-size:9px;color:#94a3b8;text-align:center}
.site-card .head{display:flex;gap:12px;align-items:flex-start}
.site-card .head .info{flex:1;min-width:0}

/* ルート最適化バー */
.route-bar{
    background:linear-gradient(135deg,#fff7ed 0%,#ffedd5 100%);
    border:2px solid #fdba74;border-radius:12px;padding:16px 20px;margin-bottom:24px;
    display:flex;align-items:center;gap:14px;flex-wrap:wrap;
}
.route-bar .icon{font-size:32px}
.route-bar .desc{flex:1;font-size:14px;color:#9a3412}
.route-bar .desc strong{display:block;font-size:16px;color:#7c2d12;margin-bottom:2px}
.route-bar a.btn{
    padding:14px 26px;background:#ea580c;color:#fff;text-decoration:none;
    border-radius:10px;font-weight:700;font-size:15px;
    box-shadow:0 4px 12px rgba(234,88,12,.3);
}
.route-bar a.btn:hover{background:#c2410c;text-decoration:none}

/* 印刷用 */
@media print {
    .ctoolbar, .atoolbar, header .print-btn, .range-tabs, .route-bar,
    .actions, .check, .site-card .actions { display: none !important; }
    body { background: #fff; }
    .site-card, .totals-card { break-inside: avoid; box-shadow: none; border: 1px solid #cbd5e1; }
    .site-grid { grid-template-columns: 1fr 1fr; }
    .qr-wrap { border: 1px solid #cbd5e1; }
}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header>
    <h1>📦 倉庫ピッキング <span class="badge"><?= e($rangeLabel) ?></span></h1>
    <button type="button" class="print-btn" onclick="window.print()">🖨 印刷</button>
</header>
<main>
    <!-- レンジ切替 -->
    <div class="range-tabs">
        <?php foreach ($ranges as $key => $lbl): ?>
            <a href="/admin/picking?range=<?= e($key) ?>" class="<?= $range === $key ? 'active' : '' ?>"><?= e($lbl) ?></a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($reservations)): ?>
        <div class="empty-card">
            🎉 <?= e($rangeLabel) ?>の出荷予定はありません。
        </div>
    <?php else: ?>

    <!-- 配送ルート最適化バー -->
    <?php if ($routeUrl !== null): ?>
    <div class="route-bar">
        <span class="icon">🗺</span>
        <div class="desc">
            <strong>配送ルートを Google マップで確認</strong>
            倉庫から <?= count($reservations) ?> 現場を回るルートを地図で表示します(交通状況込みで時間も計算)。
        </div>
        <a class="btn" href="<?= e($routeUrl) ?>" target="_blank" rel="noopener">
            🚛 ルートを開く →
        </a>
    </div>
    <?php endif; ?>

    <!-- 集計テーブル(まず一目で全合計) -->
    <h2 class="section"><span class="icon">📊</span>合計ピッキングリスト
        <span class="count"><?= count($totals) ?> 種類 / <?= count($reservations) ?> 件の予約</span>
    </h2>
    <div class="totals-card">
        <div class="head">
            <h3>🏃 まずはこの合計数で倉庫から出してください</h3>
            <p>全現場の合計です。下の「現場別」で各現場への内訳が確認できます。</p>
        </div>
        <table class="totals">
            <thead>
                <tr><th>置き場所</th><th>カテゴリ</th><th>部材コード</th><th>部材名</th><th class="qty-big" style="text-align:right;">合計</th></tr>
            </thead>
            <tbody>
            <?php
            // ピッキング動線最適化: 置き場所順に並べ替え
            usort($totals, static function (array $a, array $b): int {
                return strcmp((string)($a['storage_location'] ?? ($a['category'] ?? '')),
                              (string)($b['storage_location'] ?? ($b['category'] ?? '')));
            });
            // storage_location は totals に含まれていないので、Material から再取得して結合
            // (PickingController 側で取得済みデータを活用)
            $totalsByMid = [];
            foreach ($reservations as $rsv) {
                foreach ($rsv['items'] as $it) {
                    $totalsByMid[(int)$it['material_id']]['storage_location'] = $it['storage_location'] ?? null;
                }
            }
            foreach ($totals as $t):
                $catLabel = $t['category'] ?? '—';
                $known = ['支柱','ブラケット','手摺','踏板','幅木','構造材'];
                $catCls = in_array($catLabel, $known, true) ? 'cat-' . $catLabel : 'cat-default';
                $loc = $totalsByMid[$t['material_id']]['storage_location'] ?? null; ?>
                <tr>
                    <td>
                        <?php if ($loc): ?>
                            <span class="loc-badge">📍 <?= e($loc) ?></span>
                        <?php else: ?>
                            <span class="loc-badge empty">未設定</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="cat <?= e($catCls) ?>"><?= e($catLabel) ?></span></td>
                    <td><span class="code"><?= e($t['code'] ?? '—') ?></span></td>
                    <td>
                        <strong><?= e($t['name']) ?></strong>
                        <div class="breakdown">
                            <?php foreach ($t['breakdown'] as $b): ?>
                                <?= e($b['no']) ?>: <?= (int)$b['qty'] ?><?= e($t['unit']) ?>
                                <?php if ($b !== end($t['breakdown'])): ?> / <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </td>
                    <td class="qty-big"><?= number_format((int)$t['qty']) ?><small><?= e($t['unit']) ?></small></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- 現場別カード(積込み用) -->
    <h2 class="section"><span class="icon">🚚</span>現場別 出荷リスト
        <span class="count"><?= count($reservations) ?> 件</span>
    </h2>
    <div class="site-grid">
        <?php foreach ($reservations as $r):
            $isToday = ($r['start_date'] === date('Y-m-d')); ?>
            <div class="site-card">
                <div class="head">
                    <div class="info">
                        <div class="no"><?= e($r['reservation_no']) ?></div>
                        <h3><?= e($r['site_name'] ?? '(現場未設定)') ?></h3>
                        <div class="meta">
                            <strong>👥 <?= e($r['company_name']) ?></strong>
                            <?php if (!empty($r['site_address'])): ?>
                                <br>📍 <?= e($r['site_address']) ?>
                            <?php endif; ?>
                            <?php if (!empty($r['site_contact_name']) || !empty($r['site_contact_phone'])): ?>
                                <br>📞 <?= e($r['site_contact_name'] ?? '') ?>
                                <?= !empty($r['site_contact_phone']) ? e($r['site_contact_phone']) : '' ?>
                            <?php endif; ?>
                        </div>
                        <span class="due <?= $isToday ? 'today' : '' ?>">
                            <?= $isToday ? '🚨 本日出荷' : '出荷: ' . e($r['start_date']) ?>
                        </span>
                    </div>
                    <!-- QR コード(スマホで読み取り → 予約詳細へ) -->
                    <div class="qr-wrap" title="スマートフォンで読み取って予約詳細を確認">
                        <img src="<?= e($qrBase . urlencode($baseUrl . '/admin/reservations/' . (int)$r['id'])) ?>"
                             alt="QR <?= e($r['reservation_no']) ?>" loading="lazy">
                        <span class="qr-label">📱 詳細</span>
                    </div>
                </div>
                <div class="items">
                    <?php foreach ($r['items'] as $it):
                        $qty = (int) ($it['approved_quantity'] ?? $it['quantity']); ?>
                        <div class="item-row">
                            <div class="check" data-id="<?= (int)$it['id'] ?>" onclick="this.classList.toggle('checked'); this.textContent=this.classList.contains('checked')?'✓':'';"></div>
                            <?= material_thumb($it['image_path'] ?? null, $it['category'] ?? null, 44) ?>
                            <div class="item-name">
                                <?php if (!empty($it['storage_location'])): ?>
                                    <span class="loc-badge">📍 <?= e($it['storage_location']) ?></span>
                                <?php endif; ?>
                                <?= e($it['material_name']) ?>
                                <span class="sub"><?= e($it['material_code'] ?? '') ?></span>
                            </div>
                            <div class="item-qty"><?= number_format($qty) ?><small><?= e($it['unit']) ?></small></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="actions">
                    <a href="/admin/reservations/<?= (int)$r['id'] ?>" class="secondary">予約詳細</a>
                    <a href="/admin/reservations/<?= (int)$r['id'] ?>/lend">📦 貸出登録へ →</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php endif; ?>
</main>
</body></html>
