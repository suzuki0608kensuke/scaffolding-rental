# 足場レンタル管理システム — プログラム設計書

| 項目 | 内容 |
|---|---|
| 文書番号 | PD-2025-001 |
| 関連文書 | 基本設計書(BD-2025-001)/ DB設計書(DB-2025-001) |
| バージョン | Ver 1.0(初版) |
| ステータス | ドラフト |

---

## 1. アーキテクチャ概要

### 1.1 設計パターン
本システムは**フレームワークなしのPHP 8.2でMVC**(Model-View-Controller)パターンを採用する。全リクエストは `public/index.php` で受け取り、Routerが適切なControllerに振り分ける。

| レイヤー | 担当クラス | 役割 |
|---|---|---|
| エントリーポイント | `public/index.php` | 全リクエストの受付。オートローダー設定・App起動 |
| ルーティング | `Core/Router.php` | URLとHTTPメソッドからControllerとActionを決定 |
| コントローラー | `Controllers/**Controller.php` | リクエスト受取→Service呼出→View描画。**ビジネスロジックは持たない** |
| サービス | `Services/**Service.php` | ビジネスロジック(在庫計算・料金計算・PDF生成等)を集約 |
| モデル | `Models/**.php` | DBとのCRUD操作。**SQLはModelに集約**。Service・Controllerに直接SQLを書かない |
| ビュー | `Views/**/*.php` | HTMLテンプレート。**全出力は `htmlspecialchars()` でエスケープ** |
| 基盤クラス | `Core/`(複数) | DB接続・セッション・認証・リクエスト抽象化 |

### 1.2 ディレクトリ構成

| パス | 役割 |
|---|---|
| `public/index.php` | フロントコントローラー。全リクエストの入口 |
| `app/Core/App.php` | アプリ起動。オートロード・エラーハンドラ設定 |
| `app/Core/Router.php` | URLルーティング。GET/POST/PUT/DELETEに対応 |
| `app/Core/Database.php` | PDOシングルトン。トランザクション・プリペアド文を提供 |
| `app/Core/Session.php` | セッション開始・値の取得/設定/削除 |
| `app/Core/Auth.php` | ログイン確認・ロール確認・リダイレクト |
| `app/Core/Request.php` | `$_GET`/`$_POST` の安全な取得・サニタイズ |
| `app/Controllers/Customer/` | 顧客ポータル用コントローラー(C-01〜C-12対応) |
| `app/Controllers/Admin/` | 管理画面用コントローラー(A-01〜A-16対応) |
| `app/Models/` | DBアクセスクラス。テーブル1つにつき1クラス |
| `app/Services/InventoryService.php` | 在庫計算ロジック(★最重要) |
| `app/Services/PriceCalculator.php` | 料金計算ロジック(STEP1〜6) |
| `app/Services/PdfService.php` | mPDFを使ったPDF生成 |
| `app/Services/MailService.php` | Amazon SESを使ったメール送信 |
| `app/Views/layouts/` | 共通レイアウト(ヘッダー・フッター・ナビ) |
| `app/Views/customer/` | 顧客ポータル画面テンプレート |
| `app/Views/admin/` | 管理画面テンプレート |
| `config/routes.php` | 全URLルーティング定義 |
| `config/database.php` | DB接続設定(`.env` から読込) |
| `database/migrations/` | CREATE TABLE SQLファイル |

---

## 2. コアクラス設計(`app/Core/`)

### 2.1 Database.php — DB接続
**class Database** PDOシングルトン。全DBアクセスはこのクラス経由で行う。

| メソッド名 | 引数 | 戻り値 | 説明 |
|---|---|---|---|
| `getInstance` | なし | `Database` | シングルトンインスタンスを取得 |
| `query` | `string $sql, array $params=[]` | `PDOStatement` | プリペアドステートメントを実行して返す |
| `fetch` | `string $sql, array $params=[]` | `array\|false` | 1件取得 |
| `fetchAll` | `string $sql, array $params=[]` | `array` | 複数件取得 |
| `execute` | `string $sql, array $params=[]` | `bool` | INSERT/UPDATE/DELETE実行 |
| `lastInsertId` | なし | `string` | 最後にINSERTしたID |
| `beginTransaction` | なし | `bool` | トランザクション開始 |
| `commit` | なし | `bool` | コミット |
| `rollback` | なし | `bool` | ロールバック |

```php
<?php
class Database {
    private static ?self $instance = null;
    private PDO $pdo;

    private function __construct() {
        $dsn = "mysql:host={$_ENV['DB_HOST']};dbname={$_ENV['DB_DATABASE']};charset=utf8mb4";
        $this->pdo = new PDO($dsn, $_ENV['DB_USERNAME'], $_ENV['DB_PASSWORD'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,  // 本物のプリペアドを使用
        ]);
    }

    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function fetch(string $sql, array $params = []): array|false {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }
}
```

### 2.2 Auth.php — 認証・認可
**class Auth** ログイン状態確認・ロールチェック・リダイレクト。

| メソッド名 | 引数 | 戻り値 | 説明 |
|---|---|---|---|
| `isLoggedIn` | なし | `bool` | ログイン済みかどうかを確認 |
| `getUser` | なし | `array\|null` | ログイン中のユーザー情報を返す |
| `requireLogin` | `string $redirect="/login"` | `void` | 未ログインならリダイレクト |
| `requireRole` | `string\|array $roles` | `void` | 指定ロール以外なら403エラー |
| `login` | `array $user` | `void` | セッションにユーザー情報をセット。セッションID再生成 |
| `logout` | なし | `void` | セッションを破棄してログインページへリダイレクト |

```php
<?php
class Auth {
    public static function requireRole(string|array $roles): void {
        self::requireLogin();
        $user = self::getUser();
        $roles = (array)$roles;
        if (!in_array($user['role'], $roles, true)) {
            http_response_code(403);
            require APP_PATH . '/Views/errors/403.php';
            exit;
        }
    }

    public static function login(array $user): void {
        session_regenerate_id(true);  // セッション固定攻撃対策
        $_SESSION['user'] = $user;
    }
}
```

---

## 3. サービスクラス設計(`app/Services/`)

### 3.1 InventoryService.php — 在庫計算(★最重要)
在庫は「期間 × 数量」の2軸で管理する。**このクラスが在庫計算の中心。**

**class InventoryService** 在庫の期間計算・利用可能数取得。

| メソッド名 | 引数 | 戻り値 | 説明 |
|---|---|---|---|
| `getAvailable` | `int $materialId, string $startDate, string $endDate, ?int $excludeReservationId=null` | `int` | 指定期間の利用可能在庫数を返す |
| `getAllAvailable` | `string $startDate, string $endDate` | `array` | 全部材の利用可能在庫を一括取得 |
| `checkAvailable` | `int $materialId, string $start, string $end, int $qty, ?int $excludeId=null` | `bool` | 指定数量が確保できるかチェック |

```php
<?php
class InventoryService {
    public function getAvailable(
        int $materialId,
        string $startDate,
        string $endDate,
        ?int $excludeReservationId = null  // 編集時に自分自身を除外
    ): int {
        $db  = Database::getInstance();
        $sql = '
            SELECT
                m.total_stock,
                COALESCE(SUM(ri.approved_quantity), 0) AS allocated
            FROM materials m
            LEFT JOIN reservation_items ri ON ri.material_id = m.id
            LEFT JOIN reservations r ON r.id = ri.reservation_id
                AND r.status IN ("pending", "approved", "lending")
                AND r.end_date   >= ?
                AND r.start_date <= ?
                AND (? IS NULL OR r.id != ?)
            WHERE m.id = ?
            GROUP BY m.id';

        $row = $db->fetch($sql, [
            $startDate, $endDate,
            $excludeReservationId, $excludeReservationId,
            $materialId,
        ]);

        return $row ? (int)$row['total_stock'] - (int)$row['allocated'] : 0;
    }
}
```

### 3.2 PriceCalculator.php — 料金計算
**class PriceCalculator** STEP1〜6の順序で料金を計算する。

| メソッド名 | 引数 | 戻り値 | 説明 |
|---|---|---|---|
| `calculate` | `array $items, string $startDate, string $endDate, int $transportFee, int $customerId` | `array` | 料金計算結果(明細・合計)を返す |
| `calcBase` | `array $item, int $days` | `int` | STEP1: 基本料金計算 |
| `applyBusySeason` | `int $base, string $start, string $end` | `int` | STEP2: 繁忙期割増(日数按分) |
| `applyLongTerm` | `int $amount, int $days` | `int` | STEP3: 長期割引 |
| `applyCampaign` | `int $amount, string $start, string $end, int $customerId` | `int` | STEP4: キャンペーン割引 |

```php
<?php
class PriceCalculator {
    public function calculate(/* ... */): array {
        $results = [];
        $subtotal = 0;

        foreach ($items as $item) {
            $days    = $this->calcDays($startDate, $endDate);
            $base    = $this->calcBase($item, $days);           // STEP 1
            $step2   = $this->applyBusySeason($base, ...);     // STEP 2
            $step3   = $this->applyLongTerm($step2, $days);    // STEP 3
            $step4   = $this->applyCampaign($step3, ...);      // STEP 4
            $subtotal += $step4;
        }

        $total    = $subtotal + $transportFee;                  // STEP 5
        $tax      = (int)floor($total * 0.10);                  // STEP 6 切り捨て
        $grandTotal = $total + $tax;

        return compact('subtotal', 'transportFee', 'tax', 'grandTotal', 'results');
    }
}
```

---

## 4. コントローラー設計(抜粋)

### 4.1 Admin/ReservationController.php — 予約承認処理(最重要)
承認処理は在庫の競合を防ぐため、**必ずトランザクション + SELECT FOR UPDATE を使用する。**

```php
<?php
class ReservationController {
    public function approve(int $id): void {
        // ① ロール確認(staff または admin のみ)
        Auth::requireRole(['staff', 'admin']);

        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            // ② 排他ロックを取得(二重承認・競合防止)
            $reservation = $db->fetch(
                'SELECT * FROM reservations WHERE id = ? AND status = "pending" FOR UPDATE',
                [$id]
            );
            if (!$reservation) {
                throw new Exception('予約が見つからないか、すでに処理済みです');
            }

            // ③ 全部材の在庫チェック
            $inventoryService = new InventoryService();
            $items = $db->fetchAll('SELECT * FROM reservation_items WHERE reservation_id = ?', [$id]);
            foreach ($items as $item) {
                $available = $inventoryService->getAvailable(
                    $item['material_id'],
                    $reservation['start_date'],
                    $reservation['end_date'],
                    $id  // 自分自身を除外
                );
                if ($available < $item['approved_quantity']) {
                    throw new Exception("在庫不足: {$item['material_id']}");
                }
            }

            // ④ 承認に更新
            $db->execute(
                'UPDATE reservations SET status = "approved", approved_by = ? WHERE id = ?',
                [Auth::getUser()['id'], $id]
            );

            // ⑤ 操作ログを記録
            $this->logService->insert('reservation.approve', 'reservations', $id);

            $db->commit();

            // ⑥ 顧客へ承認メール送信
            $this->mailService->sendApprovalMail($reservation);

        } catch (Exception $e) {
            $db->rollback();
            // エラーを表示してリダイレクト
        }
    }
}
```

### 4.2 Customer/InventoryController.php — 在庫Ajax API

```php
<?php
class InventoryController {
    // GET /inventory/check?start=YYYY-MM-DD&end=YYYY-MM-DD
    public function check(): void {
        Auth::requireLogin();

        $start = Request::get('start');
        $end   = Request::get('end');

        // 入力バリデーション
        if (!$start || !$end || $start >= $end) {
            $this->jsonError('期間を正しく入力してください');
            return;
        }

        $inventoryService = new InventoryService();
        $available = $inventoryService->getAllAvailable($start, $end);

        // JSON形式で返す
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => $available]);
    }
}
```

---

## 5. セキュリティ実装

### 5.1 セキュリティチェックリスト

| 項目 | 実装方法 | 対象ファイル |
|---|---|---|
| SQLインジェクション対策 | 全SQLはPDOプリペアドステートメントを使用。文字列結合によるSQL組み立て禁止 | `Database.php`, 全Modelクラス |
| XSS対策 | テンプレートの全出力を `htmlspecialchars(ENT_QUOTES,'UTF-8')` でエスケープ | 全Viewテンプレート |
| CSRF対策 | フォーム送信時にCSRFトークン(ランダム文字列)を生成・検証 | 全POSTフォーム |
| パスワード | `password_hash(PASSWORD_BCRYPT)` で保存。`password_verify()` で照合 | `Auth.php`, `AuthController.php` |
| セッション固定攻撃対策 | ログイン成功時に `session_regenerate_id(true)` でIDを再生成 | `Auth.php` |
| アクセス制御 | `Auth::requireRole()` を全Controllerの先頭で呼び出す | 全Controllerクラス |
| ディレクトリトラバーサル対策 | ファイルパスにユーザー入力を使用しない。使う場合は `realpath()` で検証 | `PdfService.php` |
| エラーメッセージ | 本番環境ではエラー詳細を表示しない。ログファイルに記録 | `Core/App.php` |

### 5.2 CSRFトークンの実装例

```html
<!-- Viewテンプレート(フォームに埋め込む) -->
<input type="hidden" name="csrf_token" value="<?= Session::getCsrfToken() ?>">
```

```php
// Session.php
public static function getCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Controller(POST受信時に検証)
public function verifyCsrf(): void {
    $token = Request::post('csrf_token');
    if (!hash_equals(Session::getCsrfToken(), $token ?? '')) {
        http_response_code(403);
        exit('不正なリクエストです');
    }
}
```

### 5.3 HTMLエスケープの実装例

```php
<?php
// 全Viewテンプレートでこのヘルパーを使う
function e(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
```

```php
// 使用例(Viewテンプレート内)
<p><?= e($user['name']) ?></p>
<input value="<?= e($input) ?>">

// ❌ 絶対にやってはいけない
<p><?= $user['name'] ?></p>  // XSS脆弱性
```

---

## 6. コーディング規約

### 6.1 命名規則

| 種別 | 規則 | 例 |
|---|---|---|
| クラス名 | パスカルケース(UpperCamelCase) | `Database`, `InventoryService`, `ReservationController` |
| メソッド名 | キャメルケース(lowerCamelCase) | `getAvailable()`, `calcBase()`, `sendMail()` |
| 変数名 | キャメルケース(lowerCamelCase) | `$startDate`, `$totalAmount`, `$reservationId` |
| 定数名 | 大文字スネークケース | `APP_PATH`, `DB_HOST`, `SESSION_LIFETIME` |
| DBテーブル名 | スネークケース(小文字) | `reservations`, `reservation_items`, `operation_logs` |
| DBカラム名 | スネークケース(小文字) | `customer_id`, `start_date`, `approved_quantity` |
| URLルート | スネークケースまたはハイフン | `/admin/price-rules`, `/reservations/create` |
| ファイル名(PHP) | クラス名と一致させる | `Database.php`, `InventoryService.php` |

### 6.2 PHPコーディングルール

| ルール | 内容 |
|---|---|
| PHP宣言 | 全ファイルの先頭に `<?php` のみ(short tag禁止) |
| 型宣言 | 引数・戻り値に型宣言を付ける(PHP 8.2の型を積極活用) |
| 文字列 | シングルクォートを基本とする(変数展開が必要な場合のみダブルクォート) |
| 配列 | `[]` を使用(`array()` は使用しない) |
| nullチェック | null合体演算子 `??` を活用する(`$val ?? 'default'`) |
| エラー処理 | `try-catch` で例外をキャッチし、適切なレスポンスを返す |
| コメント | publicメソッドには必ずPHPDocコメントを書く |
| 行の長さ | 1行120文字以内を目安とする |

### 6.3 SQL記述ルール

| ルール | 内容 |
|---|---|
| プリペアドステートメント | 全SQLはPDOのプリペアドステートメントを使用。文字列結合でのSQL生成禁止 |
| SQLキーワード | 大文字で記述(`SELECT`, `FROM`, `WHERE`, `LEFT JOIN` 等) |
| エイリアス | テーブルエイリアスを使用してSQLを読みやすくする(`r=reservations` 等) |
| インデント | SQLが複数行になる場合はインデントを付けて読みやすくする |
| `SELECT *` | 本番コードでは使用しない。必要なカラムを明示する |

---

## 7. エラーハンドリング方針

### 7.1 エラーの種類と対応

| エラー種別 | 発生条件 | 対応方法 | ログ記録 |
|---|---|---|---|
| バリデーションエラー | 入力値が不正な場合 | エラーメッセージを画面に表示。フォームに入力値を保持 | 不要 |
| 在庫不足エラー | 承認時に在庫が足りない場合 | エラーメッセージを表示し在庫状況を再表示 | 不要 |
| DB接続エラー | MySQLへの接続失敗 | 500エラーページを表示。詳細はログに記録 | 必須 |
| 認証エラー | 未ログイン/権限不足 | ログインページまたは403ページへリダイレクト | 不要 |
| PDF生成エラー | mPDFの処理失敗 | 「しばらく後で再試行」メッセージを表示 | 必須 |
| メール送信エラー | SES接続失敗 | 処理は成功とし、メール再送ボタンを管理画面に表示 | 必須 |
| 予期しない例外 | その他のException | 500エラーページを表示。スタックトレースをログに記録 | 必須 |

### 7.2 エラーレスポンスの形式

```php
// Ajax(JSON)レスポンスの場合
header('Content-Type: application/json');
http_response_code(400);  // または 500
echo json_encode([
    'success' => false,
    'message' => '在庫が不足しています',  // ユーザー向けメッセージ(技術詳細は含めない)
]);

// 通常画面のエラー
Session::set('error', '処理中にエラーが発生しました');
header('Location: /reservations');  // リダイレクト
exit;
```

---

## 8. Claude Code での開発の進め方

### 8.1 Phase 1 の実装順序

| 順番 | 実装内容 | 依存関係 |
|---|---|---|
| 1 | Docker環境(`docker-compose.yml` / `Dockerfile` / `nginx.conf`) | なし |
| 2 | `database/migrations/` の全CREATE TABLE SQL | なし |
| 3 | `public/index.php` + `Core/App.php`(オートロード設定) | なし |
| 4 | `Core/Database.php`(PDOシングルトン) | `index.php` |
| 5 | `Core/Router.php`(URLルーティング) | `App.php` |
| 6 | `Core/Session.php` / `Core/Auth.php` | `Database.php` |
| 7 | `Core/Request.php` | なし |
| 8 | `Customer/AuthController.php` + `Views/customer/auth/login.php` | `Auth.php`, `Session.php` |
| 9 | `Admin/AuthController.php` + `Views/admin/auth/login.php` | `Auth.php`, `Session.php` |
| 10 | `Services/InventoryService.php`(在庫計算) | `Database.php` |
| 11 | `Customer/InventoryController.php`(Ajax API) | `InventoryService.php` |
| 12 | `Services/PriceCalculator.php`(料金計算STEP1〜6) | `Database.php`(`price_rules`テーブル) |
| 13 | `Customer/QuoteController.php` + Views(見積作成3ステップ) | `InventoryService`, `PriceCalculator` |
| 14 | `Customer/ReservationController.php`(予約申請) | `Models/Reservation.php` |
| 15 | `Admin/DashboardController.php`(管理ダッシュボード) | `Models/Reservation.php` |
| 16 | `Admin/ReservationController.php`(承認/却下) | `InventoryService`, `Auth.php`(FOR UPDATE) |
| 17 | `Admin/LendingController.php`(貸出登録) | `Models/LendingRecord.php` |
| 18 | `Admin/ReturnController.php`(返却登録) | `Models/ReturnRecord.php` |
| 19 | `Services/PdfService.php`(mPDF) | Composer: `mpdf/mpdf` |
| 20 | `Admin/QuoteController.php`(請求書発行) | `PdfService`, `MailService` |

> **Claude Code への指示の仕方(初学者向け)**
> - 一度に全部頼まず、上の順番通りに1つずつ依頼する
> - エラーが出たらエラーメッセージをそのままコピーして貼り付ける
> - 「〇〇が完成しました。動作確認の手順を教えてください」と確認しながら進める
> - わからない用語(シングルトン・プリペアドステートメント等)はその場で質問してOK
