-- 为入库记录添加条码字段
ALTER TABLE inbound_records
  ADD COLUMN barcode VARCHAR(32) DEFAULT NULL AFTER entry_order_no;

UPDATE inbound_records SET barcode = CONCAT('PI', LPAD(id, 8, '0')) WHERE barcode IS NULL OR barcode = '';

ALTER TABLE inbound_records
  ADD UNIQUE KEY uk_barcode (barcode);
