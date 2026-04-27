<?php
/**
 * 開発用シード: テスト顧客とテストユーザーを投入する
 *
 * 実行方法(Docker 経由):
 *   docker compose exec php php database/seeds/seed_users.php
 *
 * 投入されるアカウント:
 *   - 顧客   : customer@example.com  / password123  (role=customer)
 *   - 担当者 : staff@example.com     / password123  (role=staff)
 *   - 管理者 : admin@example.com     / password123  (role=admin)
 *
 * 既に同じメールアドレスがあれば INSERT をスキップする(冪等)。
 */

declare(strict_types=1);

// アプリ起動(オートロード・.env 読込が走る)
define('ROOT_PATH', dirname(__DIR__, 2));
require ROOT_PATH . '/app/Core/App.php';
new App\Core\App();

use App\Core\Database;

$db = Database::getInstance();
$hash = password_hash('password123', PASSWORD_BCRYPT);

// --- 顧客マスタ ---
$customer = $db->fetch('SELECT id FROM customers WHERE company_name = ?', ['テスト建設株式会社']);
if ($customer === false) {
    $db->execute(
        'INSERT INTO customers (company_name, company_kana, postal_code, address, phone, email, payment_terms)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        ['テスト建設株式会社', 'テストケンセツ', '100-0001', '東京都千代田区千代田1-1', '03-0000-0000', 'customer@example.com', '月末締め翌月末払い']
    );
    $customerId = (int) $db->lastInsertId();
    echo "[+] customers: テスト建設株式会社 (id={$customerId}) を作成\n";
} else {
    $customerId = (int) $customer['id'];
    echo "[=] customers: テスト建設株式会社 (id={$customerId}) は既存のためスキップ\n";
}

// --- ユーザー ---
$users = [
    ['customer@example.com', 'テスト顧客',   'customer', $customerId],
    ['staff@example.com',    'テスト担当者', 'staff',    null],
    ['admin@example.com',    'テスト管理者', 'admin',    null],
];

foreach ($users as [$email, $name, $role, $cid]) {
    $exists = $db->fetch('SELECT id FROM users WHERE email = ?', [$email]);
    if ($exists !== false) {
        echo "[=] users: {$email} は既存のためスキップ\n";
        continue;
    }
    $db->execute(
        'INSERT INTO users (customer_id, name, email, password_hash, role)
         VALUES (?, ?, ?, ?, ?)',
        [$cid, $name, $email, $hash, $role]
    );
    $newId = $db->lastInsertId();
    echo "[+] users: {$email} ({$role}, id={$newId}) を作成\n";
}

echo "\n完了。全アカウント共通パスワード: password123\n";
