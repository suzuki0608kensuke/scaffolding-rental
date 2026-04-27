<?php
/**
 * 開発用シード: 予約データを 10件 投入(各ステータスを網羅)
 *
 *   ステータス内訳:
 *     pending   : 2件(未承認)
 *     approved  : 2件(承認済・期間が今日に重なる→「引当中」表示)
 *     lending   : 2件(貸出中・lending_records も作成→「貸出中」表示)
 *     returned  : 2件(返却済)
 *     rejected  : 1件
 *     cancelled : 1件
 *
 *   既存顧客「テスト建設株式会社」のほかに 2社を追加(idempotent)
 *
 * 実行:
 *   docker compose exec php php database/seeds/seed_reservations.php
 *
 * 冪等: 同名 reservation_no があれば INSERT スキップ。
 */

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__, 2));
require ROOT_PATH . '/app/Core/App.php';
new App\Core\App();

use App\Core\Database;

$db = Database::getInstance();

// ---------- 補助関数 ----------
$ensureCustomer = function (string $name, string $kana, string $address, string $phone) use ($db): int {
    $row = $db->fetch('SELECT id FROM customers WHERE company_name = ?', [$name]);
    if ($row !== false) {
        echo "[=] customer 既存: {$name} (id={$row['id']})\n";
        return (int) $row['id'];
    }
    $db->execute(
        'INSERT INTO customers (company_name, company_kana, postal_code, address, phone, payment_terms)
         VALUES (?, ?, ?, ?, ?, ?)',
        [$name, $kana, '100-0001', $address, $phone, '月末締め翌月末払い']
    );
    $id = (int) $db->lastInsertId();
    echo "[+] customer 作成: {$name} (id={$id})\n";
    return $id;
};

$ensureSite = function (int $customerId, string $name, string $address) use ($db): int {
    $row = $db->fetch('SELECT id FROM sites WHERE customer_id = ? AND name = ?', [$customerId, $name]);
    if ($row !== false) return (int) $row['id'];
    $db->execute(
        'INSERT INTO sites (customer_id, name, address, is_active) VALUES (?, ?, ?, 1)',
        [$customerId, $name, $address]
    );
    return (int) $db->lastInsertId();
};

$ensureCustomerUser = function (int $customerId, string $email, string $name) use ($db): int {
    $u = $db->fetch('SELECT id FROM users WHERE email = ?', [$email]);
    if ($u !== false) return (int) $u['id'];
    $db->execute(
        'INSERT INTO users (customer_id, name, email, password_hash, role)
         VALUES (?, ?, ?, ?, "customer")',
        [$customerId, $name, $email, password_hash('password123', PASSWORD_BCRYPT)]
    );
    return (int) $db->lastInsertId();
};

$nextReservationNo = function () use ($db): string {
    $year = date('Y');
    $row  = $db->fetch(
        'SELECT COUNT(*) AS c FROM reservations WHERE reservation_no LIKE ?',
        ["R-{$year}-%"]
    );
    return sprintf('R-%s-%05d', $year, ((int) ($row['c'] ?? 0)) + 1);
};

$nextLendingNo = function () use ($db): string {
    $year = date('Y');
    $row  = $db->fetch(
        'SELECT COUNT(*) AS c FROM lending_records WHERE lending_no LIKE ?',
        ["L-{$year}-%"]
    );
    return sprintf('L-%s-%05d', $year, ((int) ($row['c'] ?? 0)) + 1);
};

$nextReturnNo = function () use ($db): string {
    $year = date('Y');
    $row  = $db->fetch(
        'SELECT COUNT(*) AS c FROM return_records WHERE return_no LIKE ?',
        ["RT-{$year}-%"]
    );
    return sprintf('RT-%s-%05d', $year, ((int) ($row['c'] ?? 0)) + 1);
};

$staffId = (int) ($db->fetch('SELECT id FROM users WHERE role = "staff" LIMIT 1')['id'] ?? 2);

// ---------- 顧客・現場・申請ユーザーを準備 ----------
$cust1 = (int) ($db->fetch('SELECT id FROM customers WHERE company_name = "テスト建設株式会社"')['id'] ?? 0);
if ($cust1 === 0) {
    echo "[!] テスト建設株式会社 が未作成です。seed_users.php を先に実行してください。\n";
    exit(1);
}
$cust2 = $ensureCustomer('株式会社 関東鳶工業', 'カントウトビコウギョウ', '神奈川県横浜市中区本町3-3-3', '045-1234-5678');
$cust3 = $ensureCustomer('株式会社 西日本ビルドサービス', 'ニシニホンビルド',     '大阪府大阪市北区梅田1-1-1', '06-1234-5678');

// 現場
$site1a = $ensureSite($cust1, '渋谷タワーマンション現場', '東京都渋谷区道玄坂2-1-1');
$site1b = $ensureSite($cust1, '新宿オフィスビル改修',     '東京都新宿区西新宿4-2-2');
$site2a = $ensureSite($cust2, '横浜駅前ビル新築',           '神奈川県横浜市西区高島2-3-3');
$site2b = $ensureSite($cust2, 'みなとみらい商業施設',       '神奈川県横浜市西区みなとみらい3-3');
$site3a = $ensureSite($cust3, '大阪梅田再開発',             '大阪府大阪市北区梅田1-2-3');
$site3b = $ensureSite($cust3, '京都駅南口高層化工事',       '京都府京都市下京区東塩小路町');

// 申請ユーザー(各社1名)
$user1 = (int) ($db->fetch('SELECT id FROM users WHERE customer_id = ? AND role = "customer" LIMIT 1', [$cust1])['id'] ?? 1);
$user2 = $ensureCustomerUser($cust2, 'tobi@example.com',   '関東鳶工業 担当者');
$user3 = $ensureCustomerUser($cust3, 'nishi@example.com',  '西日本ビルド 担当者');

// 部材プール(在庫が多めのもの)
$matPool = [
    [3,  '支柱 1800mm',          50, 50],   // [id, name, price, qty]
    [4,  '支柱 900mm',            35, 30],
    [7,  'ブラケット 600mm',      35, 40],
    [8,  'ブラケット 400mm',      30, 30],
    [38, 'センター踏板 150×1800', 90, 60],
    [41, '幅木 170×1800mm',       55, 80],
    [10, '張出ブラケット 400mm',  40, 25],
    [2,  '支柱 2700mm',           65, 40],
];

$today = new DateTimeImmutable('today');
$d = static fn (int $offsetDays): string => $today->modify(sprintf('%+d days', $offsetDays))->format('Y-m-d');

// ---------- シナリオ ----------
$scenarios = [
    // 1) pending(未承認) 期間=未来
    [
        'status' => 'pending', 'customer' => $cust1, 'site' => $site1a, 'user' => $user1,
        'start'  => $d(7),  'end' => $d(14), 'transport' => 5000,
        'note'   => '搬入は朝8時開始希望',
        'items'  => [[$matPool[0], 100], [$matPool[2], 80]],
    ],
    // 2) pending(未承認) 期間=未来
    [
        'status' => 'pending', 'customer' => $cust2, 'site' => $site2a, 'user' => $user2,
        'start'  => $d(10), 'end' => $d(20), 'transport' => 8000,
        'note'   => '初回取引',
        'items'  => [[$matPool[1], 60], [$matPool[3], 50]],
    ],
    // 3) approved(承認済) 期間=今日含む → 「引当中」表示
    [
        'status' => 'approved', 'customer' => $cust2, 'site' => $site2b, 'user' => $user2,
        'start'  => $d(-2), 'end' => $d(5),  'transport' => 7000,
        'note'   => null,
        'items'  => [[$matPool[4], 40], [$matPool[5], 50], [$matPool[6], 20]],
    ],
    // 4) approved(承認済) 期間=未来 → 「未来予約」表示
    [
        'status' => 'approved', 'customer' => $cust3, 'site' => $site3a, 'user' => $user3,
        'start'  => $d(15), 'end' => $d(30), 'transport' => 12000,
        'note'   => '繁忙期前',
        'items'  => [[$matPool[0], 150], [$matPool[7], 30]],
    ],
    // 5) lending(貸出中) → lending_records も作成 → 「貸出中」表示
    [
        'status' => 'lending', 'customer' => $cust1, 'site' => $site1b, 'user' => $user1,
        'start'  => $d(-5), 'end' => $d(10), 'transport' => 6000,
        'lent_offset' => -5, // 5日前に貸出
        'items'  => [[$matPool[0], 80], [$matPool[2], 50], [$matPool[5], 30]],
    ],
    // 6) lending(貸出中) → lending_records も作成
    [
        'status' => 'lending', 'customer' => $cust3, 'site' => $site3b, 'user' => $user3,
        'start'  => $d(-3), 'end' => $d(7),  'transport' => 9000,
        'lent_offset' => -3,
        'items'  => [[$matPool[1], 100], [$matPool[3], 60], [$matPool[4], 30]],
    ],
    // 7) returned(返却済) → lending + return 両方作成
    [
        'status' => 'returned', 'customer' => $cust1, 'site' => $site1a, 'user' => $user1,
        'start'  => $d(-30), 'end' => $d(-10), 'transport' => 5000,
        'lent_offset' => -30, 'returned_offset' => -10,
        'items'  => [[$matPool[0], 60], [$matPool[6], 20]],
    ],
    // 8) returned(返却済)
    [
        'status' => 'returned', 'customer' => $cust2, 'site' => $site2a, 'user' => $user2,
        'start'  => $d(-25), 'end' => $d(-12), 'transport' => 7000,
        'lent_offset' => -25, 'returned_offset' => -12,
        'items'  => [[$matPool[1], 40], [$matPool[5], 60]],
    ],
    // 9) rejected(却下)
    [
        'status' => 'rejected', 'customer' => $cust3, 'site' => $site3a, 'user' => $user3,
        'start'  => $d(2),  'end' => $d(20), 'transport' => 0,
        'reject_reason' => '在庫不足のため、開始日を1週間後ろ倒しで再申請をお願いします。',
        'items'  => [[$matPool[0], 800], [$matPool[5], 200]], // 過大数量で却下
    ],
    // 10) cancelled(取消)
    [
        'status' => 'cancelled', 'customer' => $cust1, 'site' => $site1b, 'user' => $user1,
        'start'  => $d(20), 'end' => $d(28), 'transport' => 5000,
        'note'   => 'お客様都合でキャンセル',
        'items'  => [[$matPool[2], 30], [$matPool[3], 20]],
    ],
];

// ---------- 投入 ----------
$created = 0; $skipped = 0;
foreach ($scenarios as $i => $sc) {
    // 同シナリオの再投入を判定する目印: customer + start_date + status の組合せ
    $exists = $db->fetch(
        'SELECT id FROM reservations
         WHERE customer_id = ? AND start_date = ? AND status = ? LIMIT 1',
        [$sc['customer'], $sc['start'], $sc['status']]
    );
    if ($exists !== false) {
        echo sprintf("[=] reservation %d (%s, %s開始, %s) は既存スキップ\n",
            $i + 1, $sc['status'], $sc['start'], $sc['customer']);
        $skipped++;
        continue;
    }

    $no = $nextReservationNo();
    $approvedBy = in_array($sc['status'], ['approved','lending','returned'], true) ? $staffId : null;

    $db->execute(
        'INSERT INTO reservations
         (reservation_no, customer_id, site_id, requested_by, approved_by,
          status, start_date, end_date, actual_start_date, actual_end_date,
          transport_fee, note, rejected_reason)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [
            $no, $sc['customer'], $sc['site'], $sc['user'], $approvedBy,
            $sc['status'], $sc['start'], $sc['end'],
            isset($sc['lent_offset'])     ? $d($sc['lent_offset'])     : null,
            isset($sc['returned_offset']) ? $d($sc['returned_offset']) : null,
            $sc['transport'], $sc['note'] ?? null, $sc['reject_reason'] ?? null,
        ]
    );
    $rid = (int) $db->lastInsertId();

    // 明細
    foreach ($sc['items'] as [$mat, $qty]) {
        [$matId, , $price] = $mat;
        $approvedQty = in_array($sc['status'], ['approved','lending','returned'], true) ? $qty : null;
        $db->execute(
            'INSERT INTO reservation_items
             (reservation_id, material_id, quantity, approved_quantity, price_per_day)
             VALUES (?, ?, ?, ?, ?)',
            [$rid, $matId, $qty, $approvedQty, $price]
        );
    }

    // lending_records / lending_items が必要なケース
    if (in_array($sc['status'], ['lending','returned'], true)) {
        $lentAt = $today->modify(sprintf('%+d days', $sc['lent_offset']))->format('Y-m-d 09:00:00');
        $lendingNo = $nextLendingNo();
        $db->execute(
            'INSERT INTO lending_records
             (reservation_id, lending_no, lent_at, lent_by, receiver_name, vehicle_no, note)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$rid, $lendingNo, $lentAt, $staffId, '現場担当者', '練馬 100 あ 1234', null]
        );
        $lrId = (int) $db->lastInsertId();
        foreach ($sc['items'] as [$mat, $qty]) {
            $db->execute(
                'INSERT INTO lending_items (lending_record_id, material_id, quantity)
                 VALUES (?, ?, ?)',
                [$lrId, $mat[0], $qty]
            );
        }
    }

    // return_records / return_items が必要なケース
    if ($sc['status'] === 'returned') {
        $returnedAt = $today->modify(sprintf('%+d days', $sc['returned_offset']))->format('Y-m-d 17:00:00');
        $returnNo = $nextReturnNo();
        $db->execute(
            'INSERT INTO return_records
             (reservation_id, return_no, returned_at, received_by, extra_charge, note)
             VALUES (?, ?, ?, ?, 0, ?)',
            [$rid, $returnNo, $returnedAt, $staffId, null]
        );
        $rrId = (int) $db->lastInsertId();
        foreach ($sc['items'] as [$mat, $qty]) {
            $db->execute(
                'INSERT INTO return_items
                 (return_record_id, material_id, quantity, item_condition, extra_charge)
                 VALUES (?, ?, ?, "good", 0)',
                [$rrId, $mat[0], $qty]
            );
        }
    }

    $created++;
    echo sprintf("[+] reservation 作成: %s (%s, %s〜%s, items=%d)\n",
        $no, $sc['status'], $sc['start'], $sc['end'], count($sc['items']));
}

echo "\n=== 完了 ===\n";
echo "新規作成: {$created} 件 / スキップ: {$skipped} 件\n";
echo "管理画面で確認: http://localhost:8080/admin/reservations\n";
echo "在庫利用状況:   http://localhost:8080/admin/inventory\n";
