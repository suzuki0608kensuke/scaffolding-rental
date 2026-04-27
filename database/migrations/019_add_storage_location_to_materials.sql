-- 019: 部材マスタに「倉庫内置き場所」カラムを追加
-- 例: A-1-2 (エリアA、棚番号1、段2)
ALTER TABLE materials
  ADD COLUMN storage_location VARCHAR(50) NULL COMMENT '倉庫内置き場所(例: A-1-2)' AFTER unit;
