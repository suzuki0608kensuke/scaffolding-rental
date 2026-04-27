-- ============================================================
-- 007_create_price_rules.sql
-- 料金ルール：長期割引・繁忙期割増・キャンペーン設定
-- ============================================================

CREATE TABLE price_rules (
    id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '料金ルールID',
    name               VARCHAR(200)    NOT NULL                COMMENT 'ルール名（例: 30日以上長期割引、夏期繁忙期割増）',
    rule_type          ENUM('long_term_discount','peak_surcharge','campaign') NOT NULL
                                                               COMMENT 'ルール種別',
    adjustment_type    ENUM('percent','fixed') NOT NULL DEFAULT 'percent'
                                                               COMMENT '調整方式（percent=率、fixed=固定額）',
    adjustment_value   DECIMAL(10,2)   NOT NULL                COMMENT '調整値（percentなら%、fixedなら円。割引はマイナス、割増はプラス）',
    min_days           INT UNSIGNED    NULL                    COMMENT '適用最小日数（長期割引用、NULL=制限なし）',
    valid_from         DATE            NULL                    COMMENT '適用開始日（NULL=制限なし）',
    valid_until        DATE            NULL                    COMMENT '適用終了日（NULL=制限なし）',
    priority           INT             NOT NULL DEFAULT 0      COMMENT '優先度（数値が大きいほど優先）',
    is_active          TINYINT(1)      NOT NULL DEFAULT 1      COMMENT '有効フラグ',
    note               TEXT            NULL                    COMMENT '備考',
    created_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP                                 COMMENT '登録日時',
    updated_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP    COMMENT '更新日時',
    PRIMARY KEY (id),
    INDEX idx_rule_type (rule_type),
    INDEX idx_is_active (is_active),
    INDEX idx_valid     (valid_from, valid_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='料金ルール';
