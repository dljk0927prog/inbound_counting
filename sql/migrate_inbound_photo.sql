-- 入库记录照片（管理员上传）
USE product_inbound;

ALTER TABLE inbound_records
  ADD COLUMN photo_path VARCHAR(255) DEFAULT NULL AFTER total_quantity;
