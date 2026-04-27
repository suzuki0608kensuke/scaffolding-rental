-- ============================================================
-- 030_add_supplier_to_users.sql
--   Phase 2: 仕入先ポータル用に users テーブルへ supplier ロールと supplier_id を追加
--
--   - role ENUM に 'supplier' を追加
--   - supplier_id BIGINT UNSIGNED NULL を追加 → suppliers(id) FK
--   - role が supplier の行は customer_id=NULL / supplier_id=NOT NULL の前提
-- ============================================================

ALTER TABLE users
  MODIFY COLUMN role ENUM('customer','staff','admin','supplier') NOT NULL DEFAULT 'customer'
      COMMENT 'ロール(customer/staff/admin/supplier)',
  ADD COLUMN supplier_id BIGINT UNSIGNED NULL
      COMMENT '仕入先ID(role=supplier の場合のみ。FK: suppliers.id)' AFTER customer_id,
  ADD INDEX idx_supplier_id (supplier_id),
  ADD CONSTRAINT fk_users_supplier
      FOREIGN KEY (supplier_id) REFERENCES suppliers(id)
      ON UPDATE CASCADE ON DELETE SET NULL;
