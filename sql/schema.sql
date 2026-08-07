-- 产品入库点货记录系统
-- 在 phpMyAdmin 或 MySQL 中执行此脚本

CREATE DATABASE IF NOT EXISTS product_inbound
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE product_inbound;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
  reset_token VARCHAR(64) DEFAULT NULL,
  reset_expires DATETIME DEFAULT NULL,
  reset_code VARCHAR(6) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE inbound_records (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  entry_date DATE NOT NULL,
  product_name VARCHAR(200) NOT NULL,
  entry_order_no VARCHAR(100) NOT NULL,
  barcode VARCHAR(32) NOT NULL UNIQUE,
  total_quantity INT UNSIGNED NOT NULL,
  box_quantity INT UNSIGNED NOT NULL DEFAULT 1,
  photo_path VARCHAR(255) DEFAULT NULL,
  created_by INT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_entry_date (entry_date),
  INDEX idx_product_name (product_name),
  INDEX idx_entry_order_no (entry_order_no),
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE inbound_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  entry_date DATE DEFAULT NULL,
  entry_order_no VARCHAR(100) NOT NULL DEFAULT '',
  product_name VARCHAR(200) NOT NULL DEFAULT '',
  total_quantity INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('pending', 'imported', 'ignored') NOT NULL DEFAULT 'pending',
  inbound_record_id INT UNSIGNED DEFAULT NULL,
  imported_by INT UNSIGNED DEFAULT NULL,
  imported_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_status_created (status, created_at),
  INDEX idx_user_id (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (inbound_record_id) REFERENCES inbound_records(id) ON DELETE SET NULL,
  FOREIGN KEY (imported_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE count_records (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  inbound_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  counter_name VARCHAR(100) NOT NULL,
  count_date DATE NOT NULL,
  start_time TIME NOT NULL,
  finish_time TIME NULL DEFAULT NULL,
  time_segments JSON DEFAULT NULL,
  total_counted INT UNSIGNED NOT NULL,
  remarks TEXT,
  photo_path VARCHAR(255) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_inbound (inbound_id),
  FOREIGN KEY (inbound_id) REFERENCES inbound_records(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 默认管理员: admin / admin123 （首次登录后请修改密码）
INSERT INTO users (username, email, password_hash, role) VALUES
('admin', 'admin@localhost', '$2y$10$rAFaoPJdbw7qLYpt0B4xLO6KpjNbLaAtB8ZwTpyInKzNlRvo0QK8i', 'admin');
