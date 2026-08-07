-- 用户入库申请 → 管理员一键上货
CREATE TABLE IF NOT EXISTS inbound_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  entry_date DATE DEFAULT NULL,
  entry_order_no VARCHAR(100) NOT NULL DEFAULT '',
  box_quantity INT UNSIGNED NOT NULL DEFAULT 0,
  product_name VARCHAR(200) NOT NULL DEFAULT '',
  total_quantity INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('pending', 'imported') NOT NULL DEFAULT 'pending',
  inbound_record_id INT UNSIGNED DEFAULT NULL,
  imported_by INT UNSIGNED DEFAULT NULL,
  imported_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_status_created (status, created_at),
  INDEX idx_user_id (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (inbound_record_id) REFERENCES inbound_records(id) ON DELETE SET NULL,
  FOREIGN KEY (imported_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
