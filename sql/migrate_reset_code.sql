-- 验证码重置密码字段
USE product_inbound;

ALTER TABLE users
  ADD COLUMN reset_code VARCHAR(6) DEFAULT NULL AFTER reset_expires;
