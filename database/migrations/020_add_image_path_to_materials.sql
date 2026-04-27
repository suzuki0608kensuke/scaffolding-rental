-- 020: 部材マスタに画像パスカラムを追加
-- 画像ファイル本体は public/uploads/materials/ に保存される
ALTER TABLE materials
  ADD COLUMN image_path VARCHAR(500) NULL COMMENT '部材画像パス(uploads/materials/xxx.jpg)' AFTER storage_location;
