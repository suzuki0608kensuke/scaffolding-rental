# 足場レンタル管理システム

足場レンタル事業の在庫・貸出・顧客・請求を一元管理する Web システム。
**顧客ポータル**(在庫確認/見積/予約申請)と**社内管理画面**(承認/貸出/返却/請求)で構成。

## 設計書 (canonical / 必ず参照)
実装・設計に関する判断は以下を参照すること。会話で個別に貼り付け不要。

- [基本設計書 BD-2025-001](docs/BD-2025-001_basic_design.md) — システム概要・業務フロー・画面・非機能要件
- [プログラム設計書 PD-2025-001](docs/PD-2025-001_program_design.md) — クラス設計・セキュリティ・コーディング規約・実装順
- [DB設計書 DB-2025-001](docs/DB-2025-001_database_design.md) — 全18テーブル定義・在庫計算SQL

## 技術スタック
PHP 8.2(フレームワークなし、MVC、PDO) / MySQL 8.0(utf8mb4) / Nginx / バニラJS(jQuery不使用) / mPDF / Amazon SES / S3 / Docker(ローカル)・AWS(本番)

## 開発フェーズ
- **Phase 1**: 認証 / 在庫確認 / 見積 / 予約申請 / 承認 / 貸出 / 返却 / 請求書発行
- **Phase 2**: ダッシュボード / ガントビュー / 顧客管理 / メール / 操作ログ
- **Phase 3**: 料金ルール設定 / ユーザー管理 / AWS本番移行

---

## 絶対に守る不変条件 (NEVER violate)

### 在庫計算 ★最重要
在庫は「**期間 × 数量**」の2軸。引当対象は `status IN ('pending','approved','lending')` かつ `end_date >= 開始日 AND start_date <= 終了日` の予約。詳細: [DB-2025-001 §4](docs/DB-2025-001_database_design.md) / [PD-2025-001 §3.1](docs/PD-2025-001_program_design.md)

### 承認処理
予約承認は必ず `BEGIN → SELECT ... FOR UPDATE → 在庫チェック → UPDATE → COMMIT/ROLLBACK`。排他ロック必須。詳細: [PD-2025-001 §4.1](docs/PD-2025-001_program_design.md)

### セキュリティ
- 全SQLは PDO プリペアドステートメント(文字列結合禁止)
- パスワードは `password_hash(PASSWORD_BCRYPT)`、平文保存禁止
- 全 View 出力は `htmlspecialchars(ENT_QUOTES,'UTF-8')`
- 全 POST フォームに CSRF トークン必須(`hash_equals` で検証)
- 全 Controller の先頭で `Auth::requireRole()`
- ログイン成功時に `session_regenerate_id(true)`

### 監査ログ
`operation_logs` は **INSERT のみ**。UPDATE/DELETE 絶対禁止。PHP の DB 接続ユーザーには UPDATE/DELETE 権限を付与しない。

### 見積・請求書
請求書発行後の金額変更不可(修正は新規発行)。税率は発行時点を `quotes.tax_rate` にスナップショット保存。金額は整数(円単位)、端数は切り捨て。

### 料金計算 STEP 順序
**STEP1〜6 を固定順序で適用**(順序変更禁止):
1. 基本料金 = 単価 × 数量 × 日数(顧客別単価が優先)
2. 繁忙期割増(重複日数を按分)
3. 長期割引
4. キャンペーン割引(複数該当時は最大1件)
5. + 運搬費
6. + 消費税(切り捨て)

### 予約ステータス遷移
規定外の遷移はサーバー側で拒否すること:
- `pending` → `approved` / `rejected`
- `pending` / `approved` → `cancelled`
- `approved` → `lending`(貸出登録時)
- `lending` → `returned`(返却登録時)

---

## UI 設計 3 原則
顧客の IT リテラシーが低い前提:
1. **迷わない**: ステップ表示・大きなボタン・専門用語禁止
2. **間違えない**: 確認ダイアログ・在庫超過の入力不可・キャンセル可
3. **不安にならない**: ステータス表示・処理中スピナー・完了メッセージ

---

## ディレクトリ構成
```
public/                       フロントコントローラ (index.php)
app/Core/                     Database / Router / Session / Auth / Request / App
app/Controllers/Customer/     顧客ポータル (C-* 画面)
app/Controllers/Admin/        管理画面 (A-* 画面)
app/Models/                   DB アクセス (1テーブル1クラス)
app/Services/                 InventoryService / PriceCalculator / PdfService / MailService
app/Views/{layouts,customer,admin}/  テンプレート
config/                       routes.php / database.php
database/migrations/          CREATE TABLE SQL
docker/                       Dockerfile / nginx.conf
docs/                         設計書 (BD/PD/DB)
```

## 命名規則
- クラス: `UpperCamelCase`(`InventoryService`)
- メソッド・変数: `lowerCamelCase`(`getAvailable`, `$startDate`)
- 定数: `UPPER_SNAKE_CASE`(`APP_PATH`)
- DB テーブル/カラム: `snake_case`(`reservation_items`, `approved_quantity`)
- ファイル名はクラス名と一致

---

## Phase 1 実装順序
[PD-2025-001 §8.1](docs/PD-2025-001_program_design.md) の順序を厳守。**1ステップずつ依頼すること。**

| # | 内容 | 状態 |
|---|---|---|
| 1 | Docker 環境 | ✅ |
| 2 | `database/migrations/` 全 CREATE TABLE | ✅ |
| 3 | `public/index.php` + `Core/App.php`(オートロード) | ✅ |
| 4 | `Core/Database.php` | ✅ |
| 5 | `Core/Router.php` | ✅ |
| 6 | `Core/Session.php` / `Core/Auth.php` | ✅ |
| 7 | `Core/Request.php` | ✅ |
| 8 | `Customer/AuthController` + login view | ✅ |
| 9 | `Admin/AuthController` + login view | ✅ |
| 10 | `Services/InventoryService.php` | ✅ |
| 11 | `Customer/InventoryController`(Ajax) | ✅ |
| 12 | `Services/PriceCalculator.php` | ✅ |
| 13 | `Customer/QuoteController` + Views(3ステップ) | ✅ |
| 14 | `Customer/ReservationController`(申請) | ✅ |
| 15 | `Admin/DashboardController` | ✅ |
| 16 | `Admin/ReservationController`(承認/却下) | ✅ |
| 17 | `Admin/LendingController` | ✅ |
| 18 | `Admin/ReturnController` | ✅ |
| 19 | `Services/PdfService.php`(mPDF) | ✅ |
| 20 | `Admin/QuoteController`(請求書発行) | ✅ |

## 備考
初学者によるプロジェクト。実装は1ステップずつ依頼する方針。不明用語(シングルトン・プリペアドステートメント等)はその場で質問可。
