# 足場レンタル管理システム — データベース設計書

| 項目 | 内容 |
|---|---|
| 文書番号 | DB-2025-001 |
| バージョン | Ver 1.0(初版) |
| ステータス | ドラフト |

> 全テーブルの実 DDL は [database/migrations/](../database/migrations/) を参照。

---

## 1. データベース概要

| 項目 | 内容 |
|---|---|
| DB名 | `scaffolding_rental` |
| DBエンジン | MySQL 8.0 |
| 文字コード | utf8mb4 |
| 照合順序 | utf8mb4_unicode_ci |
| テーブル数 | 18テーブル |
| 接続方式 | PDO(PHP Data Objects) |
| 環境 | ローカル: Docker(MySQL 8.0コンテナ)/ 本番: AWS RDS for MySQL |

### 設計の基本方針
- 在庫は「数量」だけでなく「**期間 × 数量**」の2軸で管理する(最重要)
- 予約申請は即確定せず「**申請 → 社内承認**」の2ステップとする
- 見積書・請求書は同一テーブル(`quotes`)で管理し、データの二重持ちをなくす
- `operation_logs` テーブルは**INSERTのみ**。UPDATE・DELETEは絶対に行わない
- 全テーブルに `created_at`・`updated_at` を設け、変更履歴を追跡できるようにする

---

## 2. テーブル一覧

| No. | テーブル名(物理) | テーブル名(論理) | カテゴリ | 役割 |
|---|---|---|---|---|
| 1 | `customers` | 顧客マスタ | マスタ | 顧客企業の基本情報・与信管理 |
| 2 | `customer_contacts` | 顧客担当者 | マスタ | 1社に複数の担当者を管理 |
| 3 | `users` | ユーザー | マスタ | ログインアカウント(customer/staff/admin) |
| 4 | `customer_prices` | 顧客別単価 | マスタ | 顧客×部材ごとの個別レンタル単価 |
| 5 | `materials` | 部材マスタ | マスタ | 部材種類・総在庫数・デフォルト単価 |
| 6 | `material_stocks` | 在庫調整履歴 | マスタ | 入庫・廃棄・紛失による在庫増減履歴 |
| 7 | `price_rules` | 料金ルール | マスタ | 長期割引・繁忙期割増・キャンペーン設定 |
| 8 | `sites` | 現場マスタ | マスタ | 工事現場の名称・住所 |
| 9 | `reservations` ★ | 予約(案件)★ | トランザクション | ★在庫管理の中心テーブル。期間・ステータス管理 |
| 10 | `reservation_items` | 予約明細 | トランザクション | 予約ごとの部材・数量・単価明細 |
| 11 | `lending_records` | 貸出記録 | トランザクション | 実際の搬出日・担当者を記録 |
| 12 | `lending_items` | 貸出明細 | トランザクション | 貸出ごとの部材・実数量 |
| 13 | `return_records` | 返却記録 | トランザクション | 返却日・追加料金(損傷・紛失) |
| 14 | `return_items` | 返却明細 | トランザクション | 返却ごとの部材・数量・状態 |
| 15 | `quotes` | 見積・請求書 | トランザクション | 見積書と請求書を同一テーブルで管理 |
| 16 | `quote_items` | 見積・請求明細 | トランザクション | 品目・数量・単価・割引適用内容 |
| 17 | `operation_logs` | 操作ログ | ログ | 監査ログ(INSERTのみ・編集禁止) |
| 18 | `sessions` | セッション | システム | PHPセッションのDB管理 |

---

## 3. テーブル詳細定義

### customers — 顧客マスタ
顧客企業の基本情報・連絡先・与信情報を管理するマスタテーブル。論理削除対応。

| # | カラム名(物理) | カラム名(論理) | データ型 | NULL | デフォルト | PK | FK | UK | コメント |
|---|---|---|---|---|---|---|---|---|---|
| 1 | id | 顧客ID | BIGINT UNSIGNED | NN | | ★ | | | AUTO_INCREMENT |
| 2 | company_name | 会社名 | VARCHAR(200) | NN | | | | | 取引上の正式名称 |
| 3 | company_kana | 会社名カナ | VARCHAR(200) | | | | | | 検索・並び替え用 |
| 4 | postal_code | 郵便番号 | VARCHAR(8) | | | | | | 例: 123-4567 |
| 5 | address | 住所 | VARCHAR(500) | | | | | | 都道府県〜番地 |
| 6 | phone | 電話番号 | VARCHAR(20) | | | | | | |
| 7 | fax | FAX番号 | VARCHAR(20) | | | | | | |
| 8 | email | 代表メール | VARCHAR(255) | | | | | | 請求書送付先などに使用 |
| 9 | credit_limit | 与信限度額 | DECIMAL(12,0) | | NULL | | | | NULL=与信管理なし。単位:円 |
| 10 | payment_terms | 支払条件 | VARCHAR(100) | | | | | | 例: 月末締め翌月末払い |
| 11 | note | 備考 | TEXT | | | | | | 社内メモ |
| 12 | is_active | 有効フラグ | TINYINT(1) | NN | 1 | | | | 0=無効(論理削除) |
| 13 | created_at | 登録日時 | DATETIME | NN | CURRENT_TIMESTAMP | | | | |
| 14 | updated_at | 更新日時 | DATETIME | NN | CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | | | | |

**インデックス**
| インデックス名 | 対象カラム | 種別 | 目的 |
|---|---|---|---|
| PRIMARY | id | PRIMARY KEY | 主キー |
| idx_company_name | company_name | INDEX | 会社名での検索 |
| idx_company_kana | company_kana | INDEX | カナ並び順・検索 |
| idx_is_active | is_active | INDEX | 有効顧客の絞り込み |

> 論理削除方式: `is_active=0` で無効化。物理削除は行わない。

---

### users — ユーザー(認証)
顧客ポータル・管理画面にログインするアカウント。顧客とスタッフの両方を管理。

| # | カラム名(物理) | カラム名(論理) | データ型 | NULL | デフォルト | PK | FK | UK | コメント |
|---|---|---|---|---|---|---|---|---|---|
| 1 | id | ユーザーID | BIGINT UNSIGNED | NN | | ★ | | | AUTO_INCREMENT |
| 2 | customer_id | 顧客ID | BIGINT UNSIGNED | | | | ▲ | | NULL=社内ユーザー。FK: customers.id |
| 3 | name | 氏名 | VARCHAR(100) | NN | | | | | |
| 4 | email | メールアドレス | VARCHAR(255) | NN | | | | ● | ログインID兼用。一意制約 |
| 5 | password_hash | パスワードハッシュ | VARCHAR(255) | NN | | | | | password_hash(PASSWORD_BCRYPT)で生成 |
| 6 | role | ロール | ENUM('customer','staff','admin') | NN | 'customer' | | | | customer=顧客/staff=担当者/admin=管理者 |
| 7 | is_active | 有効フラグ | TINYINT(1) | NN | 1 | | | | 0=ログイン停止 |
| 8 | last_login_at | 最終ログイン日時 | DATETIME | | | | | | ログイン成功時に更新 |
| 9 | created_at | 登録日時 | DATETIME | NN | CURRENT_TIMESTAMP | | | | |
| 10 | updated_at | 更新日時 | DATETIME | NN | CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | | | | |

**インデックス**
| インデックス名 | 対象カラム | 種別 | 目的 |
|---|---|---|---|
| PRIMARY | id | PRIMARY KEY | 主キー |
| uq_email | email | UNIQUE | メールアドレスの一意制約 |
| idx_customer_id | customer_id | INDEX | 顧客に紐づくユーザー検索 |
| idx_role | role | INDEX | ロール別一覧取得 |

> パスワードは平文保存禁止。PHP の `password_hash(PASSWORD_BCRYPT)` で保存。

---

### materials — 部材マスタ
足場部材の種類・仕様・在庫数・デフォルト単価を管理するマスタテーブル。

| # | カラム名(物理) | カラム名(論理) | データ型 | NULL | デフォルト | PK | FK | UK | コメント |
|---|---|---|---|---|---|---|---|---|---|
| 1 | id | 部材ID | BIGINT UNSIGNED | NN | | ★ | | | AUTO_INCREMENT |
| 2 | name | 部材名 | VARCHAR(200) | NN | | | | | 例: 支柱(1.8m) |
| 3 | code | 部材コード | VARCHAR(50) | | | | | ● | 社内管理コード。一意 |
| 4 | category | カテゴリ | VARCHAR(100) | | | | | | 例: 支柱/踏板/クランプ |
| 5 | unit | 単位 | VARCHAR(20) | NN | '本' | | | | 本/枚/個/セット等 |
| 6 | total_stock | 総在庫数 | INT UNSIGNED | NN | 0 | | | | 全保有数。増減はmaterial_stocksで履歴管理 |
| 7 | default_price_per_day | デフォルト日額単価 | DECIMAL(10,0) | NN | 0 | | | | 顧客別単価未設定時に適用。単位:円 |
| 8 | is_active | 有効フラグ | TINYINT(1) | NN | 1 | | | | 0=廃止(論理削除) |
| 9 | note | 備考 | TEXT | | | | | | |
| 10 | created_at | 登録日時 | DATETIME | NN | CURRENT_TIMESTAMP | | | | |
| 11 | updated_at | 更新日時 | DATETIME | NN | CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | | | | |

**インデックス**
| インデックス名 | 対象カラム | 種別 | 目的 |
|---|---|---|---|
| PRIMARY | id | PRIMARY KEY | 主キー |
| uq_code | code | UNIQUE | 部材コードの一意制約 |
| idx_category | category | INDEX | カテゴリ別一覧取得 |

> `total_stock` の増減は `material_stocks` に履歴を記録してから更新する。

---

### reservations — 予約(案件)★
**在庫管理の中心テーブル。** 顧客の予約申請から返却完了までのライフサイクルを管理する。

| # | カラム名(物理) | カラム名(論理) | データ型 | NULL | デフォルト | PK | FK | UK | コメント |
|---|---|---|---|---|---|---|---|---|---|
| 1 | id | 予約ID | BIGINT UNSIGNED | NN | | ★ | | | AUTO_INCREMENT |
| 2 | reservation_no | 予約番号 | VARCHAR(20) | NN | | | | ● | 表示用。例: R-2025-00001 |
| 3 | customer_id | 顧客ID | BIGINT UNSIGNED | NN | | | ▲ | | FK: customers.id |
| 4 | site_id | 現場ID | BIGINT UNSIGNED | | | | ▲ | | FK: sites.id。NULL=現場未設定 |
| 5 | requested_by | 申請ユーザーID | BIGINT UNSIGNED | NN | | | ▲ | | FK: users.id(申請者) |
| 6 | approved_by | 承認ユーザーID | BIGINT UNSIGNED | | | | ▲ | | FK: users.id(承認者)。NULL=未承認 |
| 7 | status | ステータス | ENUM('pending','approved','rejected','lending','returned','cancelled') | NN | 'pending' | | | | pending=申請中/approved=承認済/rejected=却下/lending=貸出中/returned=返却済/cancelled=取消 |
| 8 | start_date | 貸出開始日 | DATE | NN | | | | | ★在庫計算の期間開始 |
| 9 | end_date | 貸出終了日 | DATE | NN | | | | | ★在庫計算の期間終了 |
| 10 | actual_start_date | 実貸出開始日 | DATE | | | | | | 実際の搬出日。貸出登録時に確定 |
| 11 | actual_end_date | 実返却日 | DATE | | | | | | 実際の返却日。返却登録時に確定 |
| 12 | transport_fee | 運搬費 | DECIMAL(12,0) | NN | 0 | | | | 手動入力。単位:円 |
| 13 | note | 顧客備考 | TEXT | | | | | | 申請時に顧客が入力するメモ |
| 14 | staff_note | 社内メモ | TEXT | | | | | | 社内スタッフ用。顧客には非表示 |
| 15 | rejected_reason | 却下理由 | TEXT | | | | | | 却下時に入力。顧客メールにも使用 |
| 16 | created_at | 登録日時 | DATETIME | NN | CURRENT_TIMESTAMP | | | | |
| 17 | updated_at | 更新日時 | DATETIME | NN | CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | | | | |

**インデックス**
| インデックス名 | 対象カラム | 種別 | 目的 |
|---|---|---|---|
| PRIMARY | id | PRIMARY KEY | 主キー |
| uq_reservation_no | reservation_no | UNIQUE | 予約番号の一意制約 |
| idx_customer_id | customer_id | INDEX | 顧客別予約一覧 |
| idx_status | status | INDEX | ステータス別絞り込み |
| idx_dates | start_date, end_date | INDEX | ★在庫計算の期間重複チェック用(最重要) |
| idx_status_dates | status, start_date, end_date | INDEX | 有効予約×期間の複合検索 |

> ★在庫計算: `status IN (pending,approved,lending)` かつ `end_date>=対象開始日 AND start_date<=対象終了日` で重複検出
> 承認処理は `SELECT FOR UPDATE` でロックを取得し競合を防止する。

---

### reservation_items — 予約明細
1予約に対する部材・数量・適用単価の明細。在庫引当量の実体データ。

| # | カラム名(物理) | カラム名(論理) | データ型 | NULL | デフォルト | PK | FK | UK | コメント |
|---|---|---|---|---|---|---|---|---|---|
| 1 | id | 明細ID | BIGINT UNSIGNED | NN | | ★ | | | AUTO_INCREMENT |
| 2 | reservation_id | 予約ID | BIGINT UNSIGNED | NN | | | ▲ | | FK: reservations.id |
| 3 | material_id | 部材ID | BIGINT UNSIGNED | NN | | | ▲ | | FK: materials.id |
| 4 | quantity | 申請数量 | INT UNSIGNED | NN | | | | | 顧客が申請した数量 |
| 5 | approved_quantity | 確定数量 | INT UNSIGNED | | | | | | 承認時に確定。NULL=未確定 |
| 6 | price_per_day | 適用日額単価 | DECIMAL(10,0) | NN | | | | | 見積作成時点の単価をスナップショット保存 |
| 7 | created_at | 登録日時 | DATETIME | NN | CURRENT_TIMESTAMP | | | | |

**インデックス**
| インデックス名 | 対象カラム | 種別 | 目的 |
|---|---|---|---|
| PRIMARY | id | PRIMARY KEY | 主キー |
| idx_reservation_id | reservation_id | INDEX | 予約IDでの明細取得 |
| idx_material_id | material_id | INDEX | 部材IDでの集計(在庫計算) |

> `price_per_day` は見積時点の単価をスナップショット保存。後からマスタ単価が変わっても影響を受けない。
> 在庫計算時: `status IN (pending,approved,lending)` の `approved_quantity`(なければ `quantity`)を合計。

---

### quotes — 見積・請求書
見積書・請求書を同一テーブルで管理。見積→予約→請求を同一データで連携する。

| # | カラム名(物理) | カラム名(論理) | データ型 | NULL | デフォルト | PK | FK | UK | コメント |
|---|---|---|---|---|---|---|---|---|---|
| 1 | id | 書類ID | BIGINT UNSIGNED | NN | | ★ | | | AUTO_INCREMENT |
| 2 | document_no | 書類番号 | VARCHAR(20) | NN | | | | ● | 例: Q-2025-00001(見積)/ I-2025-00001(請求) |
| 3 | type | 書類種別 | ENUM('quote','invoice') | NN | | | | | quote=見積書/invoice=請求書 |
| 4 | reservation_id | 予約ID | BIGINT UNSIGNED | NN | | | ▲ | | FK: reservations.id |
| 5 | issued_by | 発行担当者ID | BIGINT UNSIGNED | NN | | | ▲ | | FK: users.id |
| 6 | issued_date | 発行日 | DATE | NN | | | | | |
| 7 | valid_until | 有効期限 | DATE | | | | | | 見積書のみ使用 |
| 8 | subtotal | 小計(税抜) | DECIMAL(12,0) | NN | 0 | | | | 部材費合計(割引・割増適用後) |
| 9 | transport_fee | 運搬費 | DECIMAL(12,0) | NN | 0 | | | | |
| 10 | extra_charge | 追加料金 | DECIMAL(12,0) | NN | 0 | | | | 損傷・紛失等 |
| 11 | tax_rate | 消費税率 | DECIMAL(5,2) | NN | 10.00 | | | | 発行時点の税率をスナップショット保存 |
| 12 | tax_amount | 消費税額 | DECIMAL(12,0) | NN | 0 | | | | 端数は切り捨て |
| 13 | total_amount | 合計(税込) | DECIMAL(12,0) | NN | 0 | | | | |
| 14 | applied_rules | 適用ルール(JSON) | JSON | | | | | | 適用した割引・割増ルールをJSON形式で保存(監査用) |
| 15 | pdf_path | PDFファイルパス | VARCHAR(500) | | | | | | S3上のパス。署名付きURLで提供 |
| 16 | note | 備考 | TEXT | | | | | | PDF備考欄に印字するメッセージ |
| 17 | created_at | 登録日時 | DATETIME | NN | CURRENT_TIMESTAMP | | | | |
| 18 | updated_at | 更新日時 | DATETIME | NN | CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | | | | |

**インデックス**
| インデックス名 | 対象カラム | 種別 | 目的 |
|---|---|---|---|
| PRIMARY | id | PRIMARY KEY | 主キー |
| uq_document_no | document_no | UNIQUE | 書類番号の一意制約 |
| idx_reservation_id | reservation_id | INDEX | 予約に紐づく書類取得 |
| idx_type | type | INDEX | 種別(見積/請求)別絞り込み |

> `applied_rules`(JSON)には適用ルール名・率・計算根拠を保存。後から料金根拠を追跡可能。
> 金額は全て整数(円単位)。端数は切り捨て処理。
> **請求書発行後は金額の変更不可。** 修正が必要な場合は管理者権限で新規発行。

---

### operation_logs — 操作ログ
重要操作の監査ログ。**INSERTのみ許可。UPDATE・DELETEは絶対に実装しない。**

| # | カラム名(物理) | カラム名(論理) | データ型 | NULL | デフォルト | PK | FK | UK | コメント |
|---|---|---|---|---|---|---|---|---|---|
| 1 | id | ログID | BIGINT UNSIGNED | NN | | ★ | | | AUTO_INCREMENT |
| 2 | user_id | 操作ユーザーID | BIGINT UNSIGNED | | | | ▲ | | FK: users.id。NULL=システム自動処理 |
| 3 | action | 操作種別 | VARCHAR(100) | NN | | | | | 例: reservation.approve / quote.issue |
| 4 | target_table | 対象テーブル | VARCHAR(100) | | | | | | 例: reservations |
| 5 | target_id | 対象レコードID | BIGINT UNSIGNED | | | | | | 操作対象のID |
| 6 | before_data | 変更前データ | JSON | | | | | | 変更前の値をJSON形式で保存 |
| 7 | after_data | 変更後データ | JSON | | | | | | 変更後の値をJSON形式で保存 |
| 8 | ip_address | IPアドレス | VARCHAR(45) | | | | | | IPv6対応のため45文字 |
| 9 | created_at | 記録日時 | DATETIME | NN | CURRENT_TIMESTAMP | | | | このテーブルはUPDATE/DELETE禁止 |

**インデックス**
| インデックス名 | 対象カラム | 種別 | 目的 |
|---|---|---|---|
| PRIMARY | id | PRIMARY KEY | 主キー |
| idx_user_id | user_id | INDEX | ユーザー別操作履歴 |
| idx_action | action | INDEX | 操作種別での絞り込み |
| idx_target | target_table, target_id | INDEX | 対象レコードの操作履歴 |
| idx_created_at | created_at | INDEX | 日時範囲での監査ログ検索 |

> このテーブルはINSERTのみ許可。**PHPアプリのDB接続ユーザーにはDELETE/UPDATE権限を付与しない。**

---

### sessions — セッション管理
PHPセッションをDBで管理するテーブル。フレームワーク不使用のため自作セッションハンドラで使用。

| # | カラム名(物理) | カラム名(論理) | データ型 | NULL | デフォルト | PK | FK | UK | コメント |
|---|---|---|---|---|---|---|---|---|---|
| 1 | id | セッションID | VARCHAR(128) | NN | | ★ | | | session_id()の値。推測困難な文字列 |
| 2 | user_id | ユーザーID | BIGINT UNSIGNED | | | | ▲ | | FK: users.id。ログイン後に紐付け |
| 3 | data | セッションデータ | TEXT | | | | | | シリアライズしたセッション変数 |
| 4 | ip_address | IPアドレス | VARCHAR(45) | | | | | | セッション固定攻撃対策用 |
| 5 | expires_at | 有効期限 | DATETIME | NN | | | | | 期限切れはGCで削除 |
| 6 | created_at | 作成日時 | DATETIME | NN | CURRENT_TIMESTAMP | | | | |
| 7 | updated_at | 更新日時 | DATETIME | NN | CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | | | | アクセス毎に更新 |

**インデックス**
| インデックス名 | 対象カラム | 種別 | 目的 |
|---|---|---|---|
| PRIMARY | id | PRIMARY KEY | 主キー(セッションID) |
| idx_user_id | user_id | INDEX | ユーザーのセッション取得 |
| idx_expires_at | expires_at | INDEX | GC(期限切れ削除) |

> ログイン成功時は `session_regenerate_id(true)` でIDを再生成(セッション固定攻撃対策)。

---

> **注**: 上記以外のテーブル(`customer_contacts`, `customer_prices`, `material_stocks`, `price_rules`, `sites`, `lending_records`, `lending_items`, `return_records`, `return_items`, `quote_items`)は本書では詳細定義を省略している。実装は [database/migrations/](../database/migrations/) を参照。これらは ER 図と役割説明を元にした暫定定義であり、後日詳細設計が固まり次第更新する。

---

## 4. 在庫計算クエリ(最重要)
在庫は「数量」だけでなく「**期間 × 数量**」の2軸で管理します。以下のクエリが在庫計算の中心となります。

### 4.1 利用可能在庫の計算
指定期間と重複する有効な予約の引当数量を合計し、総在庫数から差し引いて利用可能在庫を算出します。

```sql
-- 指定期間(:start_date 〜 :end_date)の利用可能在庫を取得
SELECT
    m.id,
    m.name,
    m.total_stock,
    COALESCE(SUM(ri.approved_quantity), 0) AS allocated,
    m.total_stock - COALESCE(SUM(ri.approved_quantity), 0) AS available
FROM materials m
LEFT JOIN reservation_items ri ON ri.material_id = m.id
LEFT JOIN reservations r       ON r.id = ri.reservation_id
    AND r.status IN ('pending', 'approved', 'lending')
    AND r.end_date   >= :start_date   -- 期間が重複する予約のみ
    AND r.start_date <= :end_date
WHERE m.id = :material_id
GROUP BY m.id;
```

> **クエリの解説**
> - `status IN (pending, approved, lending)`: 有効な予約のみ対象。rejected/cancelled/returnedは除外
> - `end_date >= :start_date AND start_date <= :end_date`: 期間が1日でも重複する予約をすべてカウント
> - `approved_quantity`: 承認時に確定した数量。NULLの場合は `quantity`(申請数量)を使用
> - `COALESCE(SUM(...), 0)`: 予約が0件の場合にNULLではなく0を返す

### 4.2 承認時の排他制御
承認処理では必ず `SELECT FOR UPDATE` を使用し、二重承認・在庫の競合を防止します。

```php
// 承認処理(PHPコード概要)
$db->beginTransaction();

// 1. 排他ロックを取得
$reservation = $db->fetch(
    'SELECT * FROM reservations WHERE id = ? FOR UPDATE',
    [$id]
);

// 2. 在庫チェック(上記4.1のクエリを実行)
$available = $inventoryService->checkAvailable(
    $materialId, $startDate, $endDate, $excludeReservationId
);

// 3. 在庫が足りれば承認、不足なら例外
if ($available >= $requestedQty) {
    $db->execute('UPDATE reservations SET status = "approved" WHERE id = ?', [$id]);
    $db->commit();
} else {
    $db->rollback();
    throw new Exception("在庫不足のため承認できません");
}
```

---

## 5. テーブルリレーション(ER概要)

| 参照元テーブル | カラム | 参照先テーブル | リレーション | 説明 |
|---|---|---|---|---|
| customers | id ← | reservations (customer_id) | 1 : N | 1顧客に複数の予約 |
| customers | id ← | users (customer_id) | 1 : N | 1顧客に複数のユーザー |
| customers | id ← | customer_prices (customer_id) | 1 : N | 顧客別単価設定 |
| materials | id ← | reservation_items (material_id) | 1 : N | 部材ごとの予約明細 |
| materials | id ← | customer_prices (material_id) | 1 : N | 部材ごとの顧客別単価 |
| reservations ★ | id ← | reservation_items | 1 : N | ★予約と部材明細 |
| reservations ★ | id ← | lending_records | 1 : 1 | 予約と貸出記録 |
| reservations ★ | id ← | return_records | 1 : 1 | 予約と返却記録 |
| reservations ★ | id ← | quotes | 1 : N | 予約と見積・請求書 |
| lending_records | id ← | lending_items | 1 : N | 貸出と部材明細 |
| return_records | id ← | return_items | 1 : N | 返却と部材明細 |
| quotes | id ← | quote_items | 1 : N | 書類と品目明細 |
