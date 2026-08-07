-- 每件入库货物全局仅允许一条点货记录（单人清点）
DELETE c1 FROM count_records c1
INNER JOIN count_records c2 ON c1.inbound_id = c2.inbound_id AND c1.id > c2.id;

ALTER TABLE count_records ADD UNIQUE KEY uk_inbound (inbound_id);
ALTER TABLE count_records DROP INDEX uk_inbound_user;
