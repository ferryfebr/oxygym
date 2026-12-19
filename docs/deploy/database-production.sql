
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `actor_role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `action` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `activity_logs_user_id_foreign` (`user_id`),
  KEY `activity_logs_actor_role_index` (`actor_role`),
  KEY `activity_logs_category_index` (`category`),
  KEY `activity_logs_created_at_index` (`created_at`),
  KEY `activity_logs_category_created_at_index` (`category`,`created_at`),
  CONSTRAINT `activity_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES (1,2,'owner','auth','auth.login','User',2,NULL,'{\"email\": \"owner@oxygym.test\"}','2001:448a:e090:1e65:f4a1:f8ea:b454:7724','2026-12-19 13:39:24');
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `announcements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `announcements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `published_at` datetime NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `announcements_created_by_foreign` (`created_by`),
  KEY `announcements_is_active_published_at_index` (`is_active`,`published_at`),
  CONSTRAINT `announcements_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `announcements` WRITE;
/*!40000 ALTER TABLE `announcements` DISABLE KEYS */;
/*!40000 ALTER TABLE `announcements` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `body_measurements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `body_measurements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `member_id` bigint unsigned NOT NULL,
  `measured_at` date NOT NULL,
  `weight_kg` decimal(5,2) DEFAULT NULL,
  `body_fat_pct` decimal(4,1) DEFAULT NULL,
  `waist_cm` decimal(5,1) DEFAULT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `recorded_by` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `body_measurements_recorded_by_foreign` (`recorded_by`),
  KEY `body_measurements_member_id_measured_at_index` (`member_id`,`measured_at`),
  CONSTRAINT `body_measurements_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `body_measurements_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `body_measurements` WRITE;
/*!40000 ALTER TABLE `body_measurements` DISABLE KEYS */;
/*!40000 ALTER TABLE `body_measurements` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cashier_shifts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cashier_shifts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `cashier_id` bigint unsigned NOT NULL,
  `opened_at` datetime NOT NULL,
  `closed_at` datetime DEFAULT NULL,
  `opening_cash` bigint unsigned NOT NULL,
  `closing_cash` bigint unsigned DEFAULT NULL,
  `expected_cash` bigint unsigned DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cashier_shifts_opened_at_index` (`opened_at`),
  KEY `cashier_shifts_cashier_id_closed_at_index` (`cashier_id`,`closed_at`),
  CONSTRAINT `cashier_shifts_cashier_id_foreign` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cashier_shifts` WRITE;
/*!40000 ALTER TABLE `cashier_shifts` DISABLE KEYS */;
/*!40000 ALTER TABLE `cashier_shifts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `daily_summaries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `daily_summaries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `date` date NOT NULL,
  `total_revenue` bigint unsigned NOT NULL,
  `transaction_count` int unsigned NOT NULL,
  `void_count` int unsigned NOT NULL,
  `visit_count` int unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `daily_summaries_date_unique` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `daily_summaries` WRITE;
/*!40000 ALTER TABLE `daily_summaries` DISABLE KEYS */;
/*!40000 ALTER TABLE `daily_summaries` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `member_registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `member_registrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `age` tinyint unsigned DEFAULT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `member_id` bigint unsigned DEFAULT NULL,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `rejection_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `member_registrations_member_id_foreign` (`member_id`),
  KEY `member_registrations_reviewed_by_foreign` (`reviewed_by`),
  KEY `member_registrations_status_username_index` (`status`,`username`),
  KEY `member_registrations_name_index` (`name`),
  KEY `member_registrations_username_index` (`username`),
  KEY `member_registrations_status_index` (`status`),
  CONSTRAINT `member_registrations_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE SET NULL,
  CONSTRAINT `member_registrations_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `member_registrations` WRITE;
/*!40000 ALTER TABLE `member_registrations` DISABLE KEYS */;
/*!40000 ALTER TABLE `member_registrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `member_trainer`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `member_trainer` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `member_id` bigint unsigned NOT NULL,
  `trainer_id` bigint unsigned NOT NULL,
  `started_at` date NOT NULL,
  `ended_at` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `member_trainer_member_id_trainer_id_started_at_unique` (`member_id`,`trainer_id`,`started_at`),
  KEY `member_trainer_trainer_id_foreign` (`trainer_id`),
  CONSTRAINT `member_trainer_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `member_trainer_trainer_id_foreign` FOREIGN KEY (`trainer_id`) REFERENCES `trainers` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `member_trainer` WRITE;
/*!40000 ALTER TABLE `member_trainer` DISABLE KEYS */;
/*!40000 ALTER TABLE `member_trainer` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `member_code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `age` tinyint unsigned DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `photo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `joined_at` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `members_member_code_unique` (`member_code`),
  UNIQUE KEY `members_user_id_unique` (`user_id`),
  KEY `members_name_index` (`name`),
  KEY `members_phone_index` (`phone`),
  KEY `members_joined_at_index` (`joined_at`),
  CONSTRAINT `members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=72 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `members` WRITE;
/*!40000 ALTER TABLE `members` DISABLE KEYS */;
INSERT INTO `members` VALUES (1,NULL,'OXY-00001','(1) Aldo Mental (kurang jelas)','085348760315',NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(2,NULL,'OXY-00002','(2) Maysak (kurang jelas)','082218925415',NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(3,NULL,'OXY-00003','(3) cahyo (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(4,NULL,'OXY-00004','(4) Jetli (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(5,NULL,'OXY-00005','(5) Visto Renadi (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(6,NULL,'OXY-00006','(6) INA Malik (kurang jelas)','082296704414',NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(7,NULL,'OXY-00007','(7) Apriadi','082189063039',NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(8,NULL,'OXY-00008','(8) MEGA',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(9,NULL,'OXY-00009','(9) Ashari',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(10,NULL,'OXY-00010','(10) Fariad (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(11,NULL,'OXY-00011','(11) Vito Rinaldy',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(12,NULL,'OXY-00012','(12) Cahyo',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(13,NULL,'OXY-00013','(13) Tei Delian (kurang jelas)','082395877341',NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(14,NULL,'OXY-00014','(14) Stella',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(15,NULL,'OXY-00015','(15) Karmila',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(16,NULL,'OXY-00016','(16) Farida',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(17,NULL,'OXY-00017','(17) Novri (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(18,NULL,'OXY-00018','(18) Fahri (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(19,NULL,'OXY-00019','(19) Wend (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(20,NULL,'OXY-00020','(20) Ibu Ang',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(21,NULL,'OXY-00021','(21) Arsato (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(22,NULL,'OXY-00022','(22) Syela',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(23,NULL,'OXY-00023','(25) Iren Agus',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(24,NULL,'OXY-00024','(26) “u” (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(25,NULL,'OXY-00025','(27) Ulfa',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(26,NULL,'OXY-00026','(28) Rani Rohidah (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(27,NULL,'OXY-00027','(29) Linda',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(28,NULL,'OXY-00028','(30) Niken',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(29,NULL,'OXY-00029','(31) Koyau (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(30,NULL,'OXY-00030','(32) Iren',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(31,NULL,'OXY-00031','(33) JUSTIN',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(32,NULL,'OXY-00032','(34) Lanny',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(33,NULL,'OXY-00033','(35) Ht. Amir (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(34,NULL,'OXY-00034','(36) Rani Rahma',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(35,NULL,'OXY-00035','(37) Andi Il (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(36,NULL,'OXY-00036','(38) Muh. Syahril (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(37,NULL,'OXY-00037','(39) Anggi',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(38,NULL,'OXY-00038','(40) DAVID',NULL,NULL,NULL,NULL,NULL,'2026-12-14','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(39,NULL,'OXY-00039','(41) Daniel','085292168686',NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(40,NULL,'OXY-00040','(42) IDA Lumowa (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(41,NULL,'OXY-00041','(43) Ka Kai (kurang jelas)','085816372121',NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(42,NULL,'OXY-00042','(44) Ko Hanni (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(43,NULL,'OXY-00043','(45) Ida Lomowa (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(44,NULL,'OXY-00044','(46) Enda',NULL,NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(45,NULL,'OXY-00045','(47) Asih',NULL,NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(46,NULL,'OXY-00046','(48) HERY',NULL,NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(47,NULL,'OXY-00047','(49) Yana',NULL,NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(48,NULL,'OXY-00048','(50) Wary (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(49,NULL,'OXY-00049','(51) Sumarti',NULL,NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(50,NULL,'OXY-00050','(52) Rani Rahma',NULL,NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(51,NULL,'OXY-00051','(53) OLIV',NULL,NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(52,NULL,'OXY-00052','(54) Ana Vermilon',NULL,NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(53,NULL,'OXY-00053','(55) Anisa Syahdu (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(54,NULL,'OXY-00054','(56) Meri Alit (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(55,NULL,'OXY-00055','(57) NANI',NULL,NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(56,NULL,'OXY-00056','(58) Jesika (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(57,NULL,'OXY-00057','(59) EITA (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(58,NULL,'OXY-00058','(60) Arzang (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(59,NULL,'OXY-00059','(61) Siti Rizqi',NULL,NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(60,NULL,'OXY-00060','(62) Ariyanti Makale',NULL,NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(61,NULL,'OXY-00061','(63) Iren',NULL,NULL,NULL,NULL,NULL,'2026-12-15','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(62,NULL,'OXY-00062','(65) Agnes',NULL,NULL,NULL,NULL,NULL,'2026-12-17','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(63,NULL,'OXY-00063','(66) Omke (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-17','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(64,NULL,'OXY-00064','(67) Hj. Mulia',NULL,NULL,NULL,NULL,NULL,'2026-12-17','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(65,NULL,'OXY-00065','(68) Nama (kurang jelas)',NULL,NULL,NULL,NULL,NULL,'2026-12-17','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(66,NULL,'OXY-00066','(69) SEKI','087713643531',NULL,NULL,NULL,NULL,'2026-12-17','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(67,NULL,'OXY-00067','(70) LINE','082139393119',NULL,NULL,NULL,NULL,'2026-12-17','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(68,NULL,'OXY-00068','(71) Uwa (kurang jelas)','082292583999',NULL,NULL,NULL,NULL,'2026-12-17','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(69,NULL,'OXY-00069','(73) NAFA (kurang jelas)','085823045906',NULL,NULL,NULL,NULL,'2026-12-17','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(70,NULL,'OXY-00070','Ahmad','085397452940',NULL,NULL,NULL,NULL,'2026-12-19','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL),(71,NULL,'OXY-00071','Ratu Arafal (kurang jelas)','085823045906',NULL,NULL,NULL,NULL,'2026-12-19','2026-12-19 14:17:12','2026-12-19 14:17:12',NULL);
/*!40000 ALTER TABLE `members` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `memberships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `memberships` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `member_id` bigint unsigned NOT NULL,
  `package_id` bigint unsigned NOT NULL,
  `transaction_id` bigint unsigned DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `visits_remaining` smallint unsigned DEFAULT NULL,
  `frozen_at` date DEFAULT NULL,
  `status` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `memberships_package_id_foreign` (`package_id`),
  KEY `memberships_transaction_id_foreign` (`transaction_id`),
  KEY `memberships_member_id_end_date_index` (`member_id`,`end_date`),
  KEY `memberships_member_id_status_index` (`member_id`,`status`),
  KEY `memberships_status_end_date_index` (`status`,`end_date`),
  CONSTRAINT `memberships_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `memberships_package_id_foreign` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `memberships_transaction_id_foreign` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `memberships` WRITE;
/*!40000 ALTER TABLE `memberships` DISABLE KEYS */;
/*!40000 ALTER TABLE `memberships` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_12_12_000001_create_members_table',1),(5,'2026_12_12_000002_create_trainers_table',1),(6,'2026_12_12_000003_create_member_trainer_table',1),(7,'2026_12_12_000004_create_packages_table',1),(8,'2026_12_12_000005_create_products_table',1),(9,'2026_12_12_000006_create_cashier_shifts_table',1),(10,'2026_12_12_000007_create_transactions_table',1),(11,'2026_12_12_000008_create_transaction_items_table',1),(12,'2026_12_12_000009_create_memberships_table',1),(13,'2026_12_12_000010_create_visits_table',1),(14,'2026_12_12_000011_create_pt_sessions_table',1),(15,'2026_12_12_000012_create_workout_programs_table',1),(16,'2026_12_12_000013_create_body_measurements_table',1),(17,'2026_12_12_000014_create_promos_table',1),(18,'2026_12_12_000015_create_announcements_table',1),(19,'2026_12_12_000016_create_activity_logs_table',1),(20,'2026_12_12_000017_create_retention_settings_table',1),(21,'2026_12_12_000018_create_daily_summaries_table',1),(22,'2026_12_18_000001_add_self_checkin_and_pt_pricing',1),(23,'2026_12_18_000002_add_username_to_users_table',1),(24,'2026_12_19_000001_add_performance_indexes',2),(25,'2026_12_19_000002_add_member_registration_and_settings',3),(26,'2026_12_19_000003_add_auto_register_member_to_packages',4);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `packages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `packages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `trainer_id` bigint unsigned DEFAULT NULL,
  `duration_days` smallint unsigned DEFAULT NULL,
  `visit_quota` smallint unsigned DEFAULT NULL,
  `valid_days` smallint unsigned DEFAULT NULL,
  `price` bigint unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `auto_register_member` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `packages_trainer_id_foreign` (`trainer_id`),
  CONSTRAINT `packages_trainer_id_foreign` FOREIGN KEY (`trainer_id`) REFERENCES `trainers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `packages` WRITE;
/*!40000 ALTER TABLE `packages` DISABLE KEYS */;
/*!40000 ALTER TABLE `packages` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` bigint unsigned NOT NULL,
  `stock` int NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `promos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `promos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `promos_is_active_start_date_index` (`is_active`,`start_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `promos` WRITE;
/*!40000 ALTER TABLE `promos` DISABLE KEYS */;
/*!40000 ALTER TABLE `promos` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `pt_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pt_sessions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `trainer_id` bigint unsigned NOT NULL,
  `member_id` bigint unsigned NOT NULL,
  `membership_id` bigint unsigned DEFAULT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `status` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pt_sessions_membership_id_foreign` (`membership_id`),
  KEY `pt_sessions_trainer_id_starts_at_index` (`trainer_id`,`starts_at`),
  KEY `pt_sessions_member_id_starts_at_index` (`member_id`,`starts_at`),
  CONSTRAINT `pt_sessions_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pt_sessions_membership_id_foreign` FOREIGN KEY (`membership_id`) REFERENCES `memberships` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pt_sessions_trainer_id_foreign` FOREIGN KEY (`trainer_id`) REFERENCES `trainers` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pt_sessions` WRITE;
/*!40000 ALTER TABLE `pt_sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `pt_sessions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `retention_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `retention_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mode` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `limit_value` int unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_run_at` datetime DEFAULT NULL,
  `last_result` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `retention_settings_category_unique` (`category`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `retention_settings` WRITE;
/*!40000 ALTER TABLE `retention_settings` DISABLE KEYS */;
INSERT INTO `retention_settings` VALUES (1,'activity_logs','rows',10000,1,NULL,NULL,'2026-12-18 14:27:22','2026-12-18 14:27:22'),(2,'auth_logs','rows',10000,1,NULL,NULL,'2026-12-18 14:27:22','2026-12-18 14:27:22'),(3,'visits','days',365,1,NULL,NULL,'2026-12-18 14:27:22','2026-12-18 14:27:22'),(4,'transactions','months',24,1,NULL,NULL,'2026-12-18 14:27:22','2026-12-18 14:27:22');
/*!40000 ALTER TABLE `retention_settings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `trainers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `trainers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bio` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `trainers_user_id_unique` (`user_id`),
  CONSTRAINT `trainers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `trainers` WRITE;
/*!40000 ALTER TABLE `trainers` DISABLE KEYS */;
/*!40000 ALTER TABLE `trainers` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `transaction_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transaction_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `transaction_id` bigint unsigned NOT NULL,
  `item_type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `item_id` bigint unsigned NOT NULL,
  `name_snapshot` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price_snapshot` bigint unsigned NOT NULL,
  `qty` smallint unsigned NOT NULL DEFAULT '1',
  `line_total` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `transaction_items_transaction_id_foreign` (`transaction_id`),
  CONSTRAINT `transaction_items_transaction_id_foreign` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `transaction_items` WRITE;
/*!40000 ALTER TABLE `transaction_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `transaction_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `member_id` bigint unsigned DEFAULT NULL,
  `guest_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `guest_phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cashier_id` bigint unsigned NOT NULL,
  `shift_id` bigint unsigned DEFAULT NULL,
  `subtotal` bigint unsigned NOT NULL,
  `discount` bigint unsigned NOT NULL DEFAULT '0',
  `total` bigint unsigned NOT NULL,
  `payment_method` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `paid_at` datetime NOT NULL,
  `voided_by` bigint unsigned DEFAULT NULL,
  `voided_at` datetime DEFAULT NULL,
  `void_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transactions_code_unique` (`code`),
  KEY `transactions_shift_id_foreign` (`shift_id`),
  KEY `transactions_voided_by_foreign` (`voided_by`),
  KEY `transactions_member_id_index` (`member_id`),
  KEY `transactions_status_index` (`status`),
  KEY `transactions_paid_at_index` (`paid_at`),
  KEY `transactions_status_paid_at_index` (`status`,`paid_at`),
  KEY `transactions_cashier_id_paid_at_index` (`cashier_id`,`paid_at`),
  CONSTRAINT `transactions_cashier_id_foreign` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `transactions_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transactions_shift_id_foreign` FOREIGN KEY (`shift_id`) REFERENCES `cashier_shifts` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `transactions_voided_by_foreign` FOREIGN KEY (`voided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `transactions` WRITE;
/*!40000 ALTER TABLE `transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `transactions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `is_hidden` tinyint(1) NOT NULL DEFAULT '0',
  `must_change_password` tinyint(1) NOT NULL DEFAULT '0',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_username_unique` (`username`),
  KEY `users_role_index` (`role`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (2,'Owner OXYGYM','owner','owner@oxygym.test','$2y$12$WgNkD.t/yP.narIYk21TMeimjgZZUWk5TB2mIA5u67RgSscJpLgyS','owner',1,0,0,'2026-12-19 13:39:24',NULL,'2026-12-18 14:27:22','2026-12-19 13:39:24',NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `visits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `visits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `member_id` bigint unsigned DEFAULT NULL,
  `guest_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `guest_phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `membership_id` bigint unsigned DEFAULT NULL,
  `transaction_id` bigint unsigned DEFAULT NULL,
  `cashier_id` bigint unsigned DEFAULT NULL,
  `checked_in_at` datetime NOT NULL,
  `checked_out_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `visits_membership_id_foreign` (`membership_id`),
  KEY `visits_transaction_id_foreign` (`transaction_id`),
  KEY `visits_cashier_id_foreign` (`cashier_id`),
  KEY `visits_checked_in_at_index` (`checked_in_at`),
  KEY `visits_checked_out_at_index` (`checked_out_at`),
  KEY `visits_member_id_checked_in_at_index` (`member_id`,`checked_in_at`),
  KEY `visits_checked_in_at_checked_out_at_index` (`checked_in_at`,`checked_out_at`),
  CONSTRAINT `visits_cashier_id_foreign` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `visits_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE SET NULL,
  CONSTRAINT `visits_membership_id_foreign` FOREIGN KEY (`membership_id`) REFERENCES `memberships` (`id`) ON DELETE SET NULL,
  CONSTRAINT `visits_transaction_id_foreign` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `visits` WRITE;
/*!40000 ALTER TABLE `visits` DISABLE KEYS */;
/*!40000 ALTER TABLE `visits` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `workout_programs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `workout_programs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `member_id` bigint unsigned NOT NULL,
  `trainer_id` bigint unsigned NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `valid_from` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `workout_programs_member_id_foreign` (`member_id`),
  KEY `workout_programs_trainer_id_foreign` (`trainer_id`),
  CONSTRAINT `workout_programs_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `workout_programs_trainer_id_foreign` FOREIGN KEY (`trainer_id`) REFERENCES `trainers` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `workout_programs` WRITE;
/*!40000 ALTER TABLE `workout_programs` DISABLE KEYS */;
/*!40000 ALTER TABLE `workout_programs` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

