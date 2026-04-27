<?php
/**
 * 部材マスタの「倉庫内置き場所」セットアップ
 *
 *  1. storage_location カラムが無ければ追加(マイグレーション 019 を兼ねる)
 *  2. 未設定の部材に カテゴリ別エリア + 連番 で初期値を割り当て
 *
 * 実行:
 *   docker compose exec php php database/seeds/seed_storage_locations.php
 *
 * カテゴリ → エリアマッピング:
 *   支柱             → A
 *   ブラケット        → B
 *   手摺             → C
 *   踏板             → D
 *   幅木             → E
 *   構造材            → F
 *   ジャッキ・ベース  → G
 *   アダプター        → H
 *   階段             → I
 *   安全用品          → J
 */

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__, 2));
require ROOT_PATH . '/app/Core/App.php';
new App\Core\App();

use App\Core\Database;

$db = Database::getInstance();

// 1) カラム追加(冪等)
$cols = $db->fetchAll("SHOW COLUMNS FROM materials LIKE 'storage_location'");
if ($cols === []) {
    $db->execute(
        "ALTER TABLE materials
         ADD COLUMN storage_location VARCHAR(50) NULL
         COMMENT '倉庫内置き場所(例: A-1-2)' AFTER unit"
    );
    echo "[+] storage_location カラムを追加しました\n";
} else {
    echo "[=] storage_location カラムは既に存在します\n";
}

// 2) 未設定の部材に初期値割当
$mapping = [
    '支柱'             => 'A',
    'ブラケット'        => 'B',
    '手摺'             => 'C',
    '踏板'             => 'D',
    '幅木'             => 'E',
    '構造材'           => 'F',
    'ジャッキ・ベース' => 'G',
    'アダプター'       => 'H',
    '階段'             => 'I',
    '安全用品'         => 'J',
];
$counter = []; // category → next number

$rows = $db->fetchAll(
    'SELECT id, category FROM materials
     WHERE storage_location IS NULL OR storage_location = ""
     ORDER BY category, name'
);

$assigned = 0;
foreach ($rows as $r) {
    $cat = (string) ($r['category'] ?? '');
    $area = $mapping[$cat] ?? 'X';
    $counter[$area] = ($counter[$area] ?? 0) + 1;
    $idx = $counter[$area];
    // 5部材ごとに棚番号を進める(A-1-1, A-1-2, ..., A-1-5, A-2-1, A-2-2, ...)
    $shelf = (int) ceil($idx / 5);
    $bay   = (($idx - 1) % 5) + 1;
    $location = sprintf('%s-%d-%d', $area, $shelf, $bay);

    $db->execute(
        'UPDATE materials SET storage_location = ? WHERE id = ?',
        [$location, $r['id']]
    );
    $assigned++;
}

echo "[+] {$assigned} 件の部材に置き場所を割り当てました\n";

// 3) 結果サマリ
$total = (int) ($db->fetch('SELECT COUNT(*) AS c FROM materials')['c'] ?? 0);
$set   = (int) ($db->fetch('SELECT COUNT(*) AS c FROM materials WHERE storage_location IS NOT NULL')['c'] ?? 0);
echo "\n完了: 全 {$total} 件中 {$set} 件に置き場所が設定されています\n";
echo "管理画面 /admin/materials/{id}/edit から個別に変更できます\n";
