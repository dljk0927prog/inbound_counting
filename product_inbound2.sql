-- MySQL dump 10.13  Distrib 8.0.43, for Win64 (x86_64)
--
-- Host: localhost    Database: product_inbound
-- ------------------------------------------------------
-- Server version	9.4.0

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `count_records`
--

DROP TABLE IF EXISTS `count_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `count_records` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `inbound_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `counter_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `count_date` date NOT NULL,
  `start_time` time NOT NULL,
  `finish_time` time DEFAULT NULL,
  `time_segments` json DEFAULT NULL,
  `total_counted` int unsigned NOT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `photo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_inbound_user` (`inbound_id`,`user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `count_records_ibfk_1` FOREIGN KEY (`inbound_id`) REFERENCES `inbound_records` (`id`) ON DELETE CASCADE,
  CONSTRAINT `count_records_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `count_records`
--

LOCK TABLES `count_records` WRITE;
/*!40000 ALTER TABLE `count_records` DISABLE KEYS */;
INSERT INTO `count_records` VALUES (20,8,2,'123','2026-06-04','17:20:26','17:28:15','[{\"end\": \"17:23:00\", \"start\": \"17:20:26\"}, {\"end\": \"17:28:15\", \"start\": \"17:25:41\"}]',100,NULL,NULL,'2026-06-04 17:20:26','2026-06-04 17:28:15');
/*!40000 ALTER TABLE `count_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inbound_records`
--

DROP TABLE IF EXISTS `inbound_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `inbound_records` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `entry_date` date NOT NULL,
  `product_name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entry_order_no` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `barcode` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `total_quantity` int unsigned NOT NULL,
  `box_quantity` int unsigned NOT NULL DEFAULT '1',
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
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inbound_records`
--

LOCK TABLES `inbound_records` WRITE;
/*!40000 ALTER TABLE `inbound_records` DISABLE KEYS */;
INSERT INTO `inbound_records` VALUES (8,'2026-06-04','遐蝶001','xiadie0011','PI00000008',1000,50,'inbound/8_83f5f1192808f8b2.jpg',1,'2026-06-04 16:32:03','2026-06-04 16:32:03'),(9,'2026-06-04','Haniken','9987678','PI00000009',108,9,NULL,1,'2026-06-04 16:45:58','2026-06-04 16:50:43');
/*!40000 ALTER TABLE `inbound_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inbound_requests`
--

DROP TABLE IF EXISTS `inbound_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `inbound_requests` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `entry_date` date DEFAULT NULL,
  `entry_order_no` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `box_quantity` int unsigned NOT NULL DEFAULT '0',
  `product_name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `total_quantity` int unsigned NOT NULL DEFAULT '0',
  `status` enum('pending','imported','ignored') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `inbound_record_id` int unsigned DEFAULT NULL,
  `imported_by` int unsigned DEFAULT NULL,
  `imported_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status_created` (`status`,`created_at`),
  KEY `idx_user_id` (`user_id`),
  KEY `inbound_record_id` (`inbound_record_id`),
  KEY `imported_by` (`imported_by`),
  CONSTRAINT `inbound_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inbound_requests_ibfk_2` FOREIGN KEY (`inbound_record_id`) REFERENCES `inbound_records` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inbound_requests_ibfk_3` FOREIGN KEY (`imported_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inbound_requests`
--

LOCK TABLES `inbound_requests` WRITE;
/*!40000 ALTER TABLE `inbound_requests` DISABLE KEYS */;
INSERT INTO `inbound_requests` VALUES (1,2,'2026-06-04','9987678',9,'',0,'imported',9,1,'2026-06-04 16:45:58','2026-06-04 16:43:43'),(2,2,'2026-06-04','',0,'',0,'ignored',NULL,NULL,NULL,'2026-06-04 16:43:43');
/*!40000 ALTER TABLE `inbound_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'admin','dljk0927@gmail.com','$2y$10$KDiiXyK615XFyiO80D8XqOidfknTMh3DnizvV3O/0lGMnL7Xn9gM.','admin',NULL,NULL,NULL,'2026-06-03 16:24:21'),(2,'123','jiankai0927@gmail.com','$2y$10$0k6v1pJtjypDNPjfYGGfXutwWzcK6iAd5zXDNd7h1O5u9Xg9dy9fS','user',NULL,'2026-06-03 11:36:06','412395','2026-06-03 16:34:37');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-06-04 17:51:34
