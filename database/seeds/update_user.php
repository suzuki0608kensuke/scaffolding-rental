<?php
/**
 * ユーザーアカウント更新ツール(メールアドレス・パスワード変更)
 *
 * 使い方:
 *   docker compose exec php php database/seeds/update_user.php <現在のメール> [新しいメール] [新しいパスワード]
 *
 * 例:
 *   # メールとパスワード両方を変更
 *   docker compose exec php php database/seeds/update_user.php customer@example.com tanaka@example.com myNewP@ss123
 *
 *   # メールだけ変更(パスワード現状維持)
 *   docker compose exec php php database/seeds/update_user.php customer@example.com tanaka@example.com -
 *
 *   # パスワードだけ変更(メール現状維持)
 *   docker compose exec php php database/seeds/update_user.php customer@example.com - myNewP@ss123
 *
 *   # 一覧表示
 *   docker compose exec php php database/seeds/update_user.php --list
 */

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__, 2));
require ROOT_PATH . '/app/Core/App.php';
new App\Core\App();

use App\Core\Database;

$db = Database::getInstance();

// --- 一覧表示モード ---
if (in_array('--list', $argv, true) || in_array('-l', $argv, true)) {
    $rows = $db->fetchAll('SELECT id, email, name, role, is_active, last_login_at FROM users ORDER BY id');
    if (!$rows) {
        echo "ユーザーが登録されていません。\n";
        exit;
    }
    echo str_repeat('-', 90) . "\n";
    printf("%-3s | %-30s | %-15s | %-10s | %-6s | %-19s\n", 'ID', 'メールアドレス', '氏名', 'ロール', '有効', '最終ログイン');
    echo str_repeat('-', 90) . "\n";
    foreach ($rows as $r) {
        printf(
            "%-3d | %-30s | %-15s | %-10s | %-6s | %-19s\n",
            $r['id'], $r['email'], $r['name'], $r['role'],
            $r['is_active'] ? '有効' : '無効',
            $r['last_login_at'] ?? '—'
        );
    }
    echo str_repeat('-', 90) . "\n";
    exit;
}

// --- 引数チェック ---
if ($argc < 2) {
    fwrite(STDERR, "使い方:\n");
    fwrite(STDERR, "  php update_user.php <現在のメール> [新しいメール] [新しいパスワード]\n");
    fwrite(STDERR, "  php update_user.php --list\n\n");
    fwrite(STDERR, "「-」を指定するとそのフィールドを変更しません。\n");
    exit(1);
}

$currentEmail = (string) $argv[1];
$newEmail     = (string) ($argv[2] ?? '-');
$newPassword  = (string) ($argv[3] ?? '-');

// --- 対象ユーザーを取得 ---
$user = $db->fetch('SELECT id, email, name, role FROM users WHERE email = ?', [$currentEmail]);
if ($user === false) {
    fwrite(STDERR, "✗ メールアドレス '{$currentEmail}' のユーザーが見つかりません。\n");
    fwrite(STDERR, "  --list で一覧を確認してください。\n");
    exit(1);
}

echo "対象ユーザー: ID={$user['id']} / {$user['name']} ({$user['role']}) / 現メール: {$user['email']}\n";

// --- 更新項目を組み立て ---
$updates = [];
$params  = [];
$messages = [];

if ($newEmail !== '-' && $newEmail !== '') {
    if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        fwrite(STDERR, "✗ 新しいメール '{$newEmail}' の形式が不正です。\n");
        exit(1);
    }
    if ($newEmail !== $currentEmail) {
        $exists = $db->fetch('SELECT id FROM users WHERE email = ? AND id != ?', [$newEmail, $user['id']]);
        if ($exists !== false) {
            fwrite(STDERR, "✗ メール '{$newEmail}' は既に他のユーザーで使用されています。\n");
            exit(1);
        }
    }
    $updates[]  = 'email = ?';
    $params[]   = $newEmail;
    $messages[] = "メール: {$user['email']} → {$newEmail}";
}

if ($newPassword !== '-' && $newPassword !== '') {
    if (strlen($newPassword) < 8) {
        fwrite(STDERR, "✗ パスワードは8文字以上にしてください。\n");
        exit(1);
    }
    $hash = password_hash($newPassword, PASSWORD_BCRYPT);
    $updates[]  = 'password_hash = ?';
    $params[]   = $hash;
    $messages[] = "パスワード: 変更(bcrypt ハッシュ化)";
}

if ($updates === []) {
    echo "変更内容がありません(両方とも '-' が指定されています)。\n";
    exit;
}

// --- 実行 ---
$params[] = $user['id'];
$db->execute(
    'UPDATE users SET ' . implode(', ', $updates) . ' WHERE id = ?',
    $params
);

echo "\n✓ 更新しました:\n";
foreach ($messages as $m) {
    echo "  - {$m}\n";
}
echo "\n";
