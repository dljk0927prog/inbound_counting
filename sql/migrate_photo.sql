-- 为已有数据库添加点货照片字段
USE product_inbound;

ALTER TABLE count_records
  ADD COLUMN photo_path VARCHAR(255) DEFAULT NULL AFTER remarks;
