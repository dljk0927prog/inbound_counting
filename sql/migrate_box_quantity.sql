-- 入库记录增加箱子数量
ALTER TABLE inbound_records
  ADD COLUMN box_quantity INT UNSIGNED NOT NULL DEFAULT 1 AFTER total_quantity;
