-- 029: 仕入先請求書 明細(任意)
CREATE TABLE supplier_invoice_items (
    id                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    supplier_invoice_id  BIGINT UNSIGNED NOT NULL,
    inbound_record_id    BIGINT UNSIGNED NULL    COMMENT 'どの入荷に対応するか(参考リンク)',
    description          VARCHAR(300)    NOT NULL COMMENT '品目説明',
    quantity             INT UNSIGNED    NOT NULL DEFAULT 1,
    unit_price           DECIMAL(10,0)   NOT NULL DEFAULT 0,
    amount               DECIMAL(12,0)   NOT NULL DEFAULT 0,
    note                 TEXT            NULL,
    created_at           DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_supplier_invoice_id (supplier_invoice_id),
    INDEX idx_inbound_record_id   (inbound_record_id),
    CONSTRAINT fk_supinvitem_inv     FOREIGN KEY (supplier_invoice_id) REFERENCES supplier_invoices(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_supinvitem_inbound FOREIGN KEY (inbound_record_id)   REFERENCES inbound_records(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='仕入先請求書 明細';
