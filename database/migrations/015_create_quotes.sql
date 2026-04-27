-- ============================================================
-- 015_create_quotes.sql
-- 見積・請求書：見積書と請求書を同一テーブルで管理
-- ※ applied_rules（JSON）には適用ルール名・率・計算根拠を保存（監査用）
-- ※ 金額は全て整数（円単位）。端数は切り捨て処理
-- ※ 請求書発行後は金額の変更不可。修正が必要な場合は管理者権限で新規発行
-- ============================================================

CREATE TABLE quotes (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '書類ID',
    document_no     VARCHAR(20)     NOT NULL                COMMENT '書類番号（例: Q-2025-00001 / I-2025-00001）',
    type            ENUM('quote','invoice') NOT NULL        COMMENT '書類種別（quote=見積書/invoice=請求書）',
    reservation_id  BIGINT UNSIGNED NOT NULL                COMMENT '予約ID（FK: reservations.id）',
    issued_by       BIGINT UNSIGNED NOT NULL                COMMENT '発行担当者ID（FK: users.id）',
    issued_date     DATE            NOT NULL                COMMENT '発行日',
    valid_until     DATE            NULL                    COMMENT '有効期限（見積書のみ使用）',
    subtotal        DECIMAL(12,0)   NOT NULL DEFAULT 0      COMMENT '小計（税抜・割引/割増適用後の部材費合計）',
    transport_fee   DECIMAL(12,0)   NOT NULL DEFAULT 0      COMMENT '運搬費',
    extra_charge    DECIMAL(12,0)   NOT NULL DEFAULT 0      COMMENT '追加料金（損傷・紛失等）',
    tax_rate        DECIMAL(5,2)    NOT NULL DEFAULT 10.00  COMMENT '消費税率（発行時点のスナップショット）',
    tax_amount      DECIMAL(12,0)   NOT NULL DEFAULT 0      COMMENT '消費税額（端数は切り捨て）',
    total_amount    DECIMAL(12,0)   NOT NULL DEFAULT 0      COMMENT '合計金額（税込）',
    applied_rules   JSON            NULL                    COMMENT '適用ルール（JSON、適用した割引・割増ルール）',
    pdf_path        VARCHAR(500)    NULL                    COMMENT 'PDFファイルパス（S3上のパス、署名付きURLで提供）',
    note            TEXT            NULL                    COMMENT 'PDF備考欄に印字するメッセージ',
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP                                 COMMENT '登録日時',
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP    COMMENT '更新日時',
    PRIMARY KEY (id),
    UNIQUE KEY uq_document_no (document_no),
    INDEX idx_reservation_id (reservation_id),
    INDEX idx_type           (type),
    INDEX idx_issued_by      (issued_by),
    INDEX idx_issued_date    (issued_date),
    CONSTRAINT fk_quotes_reservation
        FOREIGN KEY (reservation_id) REFERENCES reservations(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_quotes_user
        FOREIGN KEY (issued_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='見積・請求書';
