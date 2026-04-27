<?php
/**
 * 開発用シード: 仕入先ポータル用のテストユーザーを投入する
 *
 * 実行方法:
 *   docker compose exec php php database/seeds/seed_supplier_users.php
 *
 * 投入されるアカウント(全て password123, role=supplier):
 *   - ashiba@supplier.example.jp  → 仕入先ID 1(足場部材商事)
 *   - kanto@supplier.example.jp   → 仕入先ID 2(関東スチール販売)
 *   - umatetsu@supplier.example.jp→ 仕入先ID 3(ウマテツ)
 *
 * 既に同じメールアドレスがあれば INSERT をスキップ(冪等)。
 * 仕入先 ID が DB に存在しない場合は警告して飛ばす。
 */

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__, 2));
require ROOT_PATH . '/app/Core/App.php';
new App\Core\App();

use App\Core\Database;

$db = Database::getInstance();
$hash = password_hash('password123', PASSWORD_BCRYPT);

// 投入対象: [メール, 名前, supplier_id]
$users = [
    ['ashiba@supplier.example.jp',   '足場部材商事 担当者',     1],
    ['kanto@supplier.example.jp',    '関東スチール販売 担当者', 2],
    ['umatetsu@supplier.example.jp', 'ウマテツ 担当者',         3],
];

foreach ($users as [$email, $name, $sid]) {
    $supplier = $db->fetch('SELECT id, name FROM suppliers WHERE id = ?', [$sid]);
    if ($supplier === false) {
        echo "[!] suppliers: id={$sid} が存在しません。先に seed_suppliers.php を実行してください。スキップ\n";
        continue;
    }

    $exists = $db->fetch('SELECT id FROM users WHERE email = ?', [$email]);
    if ($exists !== false) {
        echo "[=] users: {$email} は既存のためスキップ\n";
        continue;
    }
    $db->execute(
        'INSERT INTO users (customer_id, supplier_id, name, email, password_hash, role)
         VALUES (NULL, ?, ?, ?, ?, "supplier")',
        [$sid, $name, $email, $hash]
    );
    $newId = $db->lastInsertId();
    echo "[+] users: {$email} (supplier={$supplier['name']}, id={$newId}) を作成\n";
}

echo "\n完了。共通パスワード: password123\n";
echo "ログイン URL: http://localhost:8080/supplier/login\n";
echo "クイックログイン: http://localhost:8080/dev/as-supplier\n";
