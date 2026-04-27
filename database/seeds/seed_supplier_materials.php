<?php
/**
 * 開発用シード: 仕入先 × 部材 マッピングのサンプル
 *
 * 「足場部材商事」と「関東スチール販売」が同じ部材を扱うケースを再現し、
 *  価格・納期の違いで「どこに発注すべきか」の比較が見られるようにする。
 *
 * 実行: docker compose exec php php database/seeds/seed_supplier_materials.php
 */

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__, 2));
require ROOT_PATH . '/app/Core/App.php';
new App\Core\App();

use App\Core\Database;

$db = Database::getInstance();

// 仕入先 ID 取得
$s1 = $db->fetch("SELECT id FROM suppliers WHERE name = '足場部材商事 株式会社'");
$s2 = $db->fetch("SELECT id FROM suppliers WHERE name = '関東スチール販売 株式会社'");
if (!$s1 || !$s2) {
    echo "✗ 仕入先データがありません。先に seed_suppliers.php を実行してください。\n";
    exit(1);
}
$sid1 = (int) $s1['id'];
$sid2 = (int) $s2['id'];

// 部材コードベースのマッピング定義
//   [code, supplier_id, supplier_code, unit_price, lead_time, min_qty, is_preferred, note]
$mappings = [
    // 支柱: 足場部材商事が安い・推奨
    ['KSP-1800', $sid1, 'A1800',  350, 3,  20, 1, 'メイン仕入先'],
    ['KSP-1800', $sid2, 'KS-1800',380, 5,  10, 0, '在庫が安定している'],
    ['KSP-2700', $sid1, 'A2700',  450, 3,  20, 1, ''],
    ['KSP-2700', $sid2, 'KS-2700',490, 5,  10, 0, ''],
    ['KSP-3600', $sid1, 'A3600',  580, 3,  10, 1, ''],

    // 踏板: 関東スチールが安い・推奨
    ['KFM-5018', $sid1, 'F5018',  680, 4,  10, 0, ''],
    ['KFM-5018', $sid2, 'KS-5018',650, 3,  10, 1, '在庫豊富・短納期'],
    ['KFM-5012', $sid2, 'KS-5012',520, 3,  10, 1, ''],

    // 手摺: 足場部材商事のみ
    ['KTE-1800', $sid1, 'T1800',  280, 3,  10, 1, ''],
    ['KSF-1800', $sid1, 'SF1800', 380, 5,  10, 1, '先行手摺は予約推奨'],

    // ジャッキ: 関東スチールのみ
    ['KJB-FIX',  $sid2, 'KS-JBF', 200, 3,  20, 1, '量産型'],
    ['KJB-ADJ',  $sid2, 'KS-JBA', 280, 3,  20, 1, ''],
    ['KJB-WAL',  $sid2, 'KS-JBW', 250, 5,  10, 1, ''],

    // 構造材: 両方扱い、関東スチールが安い
    ['KTR-3600', $sid1, 'TR3600', 1200,7,   5, 0, ''],
    ['KTR-3600', $sid2, 'KS-TR36',1100,5,   5, 1, '推奨。納期も短め'],
];

$inserted = 0;
$updated  = 0;
foreach ($mappings as [$code, $sid, $sc, $price, $lead, $minq, $pref, $note]) {
    $mat = $db->fetch('SELECT id FROM materials WHERE code = ?', [$code]);
    if (!$mat) {
        echo "[!] 部材コード {$code} が見つかりません(スキップ)\n";
        continue;
    }
    $mid = (int) $mat['id'];
    $exists = $db->fetch(
        'SELECT id FROM supplier_materials WHERE supplier_id = ? AND material_id = ?',
        [$sid, $mid]
    );
    if ($exists) {
        $db->execute(
            'UPDATE supplier_materials SET supplier_code=?, unit_price=?, lead_time_days=?,
             min_order_qty=?, is_preferred=?, note=? WHERE id=?',
            [$sc, $price, $lead, $minq, $pref, $note ?: null, (int)$exists['id']]
        );
        $updated++;
    } else {
        $db->execute(
            'INSERT INTO supplier_materials
             (supplier_id, material_id, supplier_code, unit_price, lead_time_days,
              min_order_qty, is_preferred, note)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$sid, $mid, $sc, $price, $lead, $minq, $pref, $note ?: null]
        );
        $inserted++;
    }
}

echo "\n完了: 新規 {$inserted} 件 / 更新 {$updated} 件\n";
echo "確認: /admin/suppliers/{id} で各仕入先の取扱部材、\n";
echo "      /admin/materials/{id}/edit でその部材を扱う仕入先比較が見られます。\n";
