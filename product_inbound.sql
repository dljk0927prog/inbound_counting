-- 产品入库点货记录系统 — 完整库结构 + 示例数据
-- 在 phpMyAdmin 中请先选中目标数据库，再导入本文件。
-- 建表顺序：users → inbound_records → count_records（满足外键依赖）

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `count_records`;
DROP TABLE IF EXISTS `inbound_records`;
DROP TABLE IF EXISTS `users`;

-- ---------------------------------------------------------------------------
-- users
-- ---------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','user') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `reset_token` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `reset_code` varchar(6) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- inbound_records
-- ---------------------------------------------------------------------------
CREATE TABLE `inbound_records` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `entry_date` date NOT NULL,
  `product_name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entry_order_no` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `barcode` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `total_quantity` int unsigned NOT NULL,
  `box_quantity` int unsigned NOT NULL DEFAULT 1,
  `photo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_barcode` (`barcode`),
  KEY `idx_entry_date` (`entry_date`),
  KEY `idx_product_name` (`product_name`),
  KEY `idx_entry_order_no` (`entry_order_no`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `inbound_records_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- count_records
-- ---------------------------------------------------------------------------
CREATE TABLE `count_records` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `inbound_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `counter_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `count_date` date NOT NULL,
  `start_time` time NOT NULL,
  `finish_time` time DEFAULT NULL,
  `time_segments` json DEFAULT NULL,
  `total_counted` int unsigned NOT NULL DEFAULT 0,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `photo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_inbound_user` (`inbound_id`,`user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `count_records_ibfk_1` FOREIGN KEY (`inbound_id`) REFERENCES `inbound_records` (`id`) ON DELETE CASCADE,
  CONSTRAINT `count_records_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- inbound_requests（用户申请 → 管理员一键上货）
-- ---------------------------------------------------------------------------
CREATE TABLE `inbound_requests` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `entry_date` date DEFAULT NULL,
  `entry_order_no` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `box_quantity` int unsigned NOT NULL DEFAULT 0,
  `product_name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `total_quantity` int unsigned NOT NULL DEFAULT 0,
  `status` enum('pending','imported','ignored') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `inbound_record_id` int unsigned DEFAULT NULL,
  `imported_by` int unsigned DEFAULT NULL,
  `imported_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status_created` (`status`,`created_at`),
  KEY `idx_user_id` (`user_id`),
  CONSTRAINT `inbound_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inbound_requests_ibfk_2` FOREIGN KEY (`inbound_record_id`) REFERENCES `inbound_records` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inbound_requests_ibfk_3` FOREIGN KEY (`imported_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------------
-- 数据（可按需删除或修改；默认管理员密码见 sql/schema.sql 说明）
-- ---------------------------------------------------------------------------
INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `role`, `reset_token`, `reset_expires`, `reset_code`, `created_at`) VALUES
(1, 'admin', 'dljk0927@gmail.com', '$2y$10$KDiiXyK615XFyiO80D8XqOidfknTMh3DnizvV3O/0lGMnL7Xn9gM.', 'admin', NULL, NULL, NULL, '2026-06-03 16:24:21'),
(2, '123', 'jiankai0927@gmail.com', '$2y$10$0k6v1pJtjypDNPjfYGGfXutwWzcK6iAd5zXDNd7h1O5u9Xg9dy9fS', 'user', NULL, '2026-06-03 11:36:06', '412395', '2026-06-03 16:34:37');

INSERT INTO `inbound_records` (`id`, `entry_date`, `product_name`, `entry_order_no`, `barcode`, `total_quantity`, `box_quantity`, `photo_path`, `created_by`, `created_at`, `updated_at`) VALUES
(5, '2026-06-04', 'sku1', 'sku001', 'PI00000005', 10, 1, 'inbound/5_3c268077897bc117.jpg', 1, '2026-06-04 10:16:49', '2026-06-04 10:16:49'),
(6, '2026-06-04', 'situ', 'situ', 'PI00000006', 1, 1, NULL, 1, '2026-06-04 10:33:25', '2026-06-04 10:33:25');

INSERT INTO `count_records` (`id`, `inbound_id`, `user_id`, `counter_name`, `count_date`, `start_time`, `finish_time`, `total_counted`, `remarks`, `photo_path`, `created_at`, `updated_at`) VALUES
(7, 5, 2, '123', '2026-06-04', '10:19:22', '10:28:08', 10, NULL, NULL, '2026-06-04 10:19:22', '2026-06-04 10:28:08'),
(9, 6, 2, '123', '2026-06-04', '10:34:13', '10:34:17', 1, NULL, NULL, '2026-06-04 10:34:13', '2026-06-04 10:34:17');
