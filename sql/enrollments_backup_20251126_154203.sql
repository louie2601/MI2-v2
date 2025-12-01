-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: mi
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `enrollments`
--

DROP TABLE IF EXISTS `enrollments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `enrollments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `app_id` int(11) NOT NULL,
  `user_id` varchar(64) DEFAULT NULL,
  `enrollment_number` varchar(64) DEFAULT NULL,
  `program` varchar(255) DEFAULT NULL,
  `grade_level` varchar(64) DEFAULT NULL,
  `guardian_name` varchar(255) DEFAULT NULL,
  `guardian_contact` varchar(255) DEFAULT NULL,
  `status` enum('pending_payment','paid','enrolled','cancelled') NOT NULL DEFAULT 'pending_payment',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `first_name` varchar(150) DEFAULT NULL,
  `middle_name` varchar(150) DEFAULT NULL,
  `last_name` varchar(150) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `contact_number` varchar(255) DEFAULT NULL,
  `strand` varchar(64) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_enrollments_app` (`app_id`),
  CONSTRAINT `fk_enrollments_app` FOREIGN KEY (`app_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `enrollments`
--

LOCK TABLES `enrollments` WRITE;
/*!40000 ALTER TABLE `enrollments` DISABLE KEYS */;
INSERT INTO `enrollments` VALUES (29,7,'2025-0008','MI2025-00029','','Grade 8','Vennis Abadines','098784745363','enrolled','2025-11-26 00:38:29','louie','Lasit','abadines','Purok 8 Alipao, Alegria, Surigao del Norte','abadineslouie@gmail.com',''),(30,8,'2025-0009',NULL,'N/A','N/A','','','pending_payment','2025-11-26 05:25:02','3ERT4WTR',NULL,'W2QE','','DEFEWGFG','N/A'),(31,8,'2025-0009','MI2025-00031','','Grade 9','.','.','pending_payment','2025-11-26 05:25:48','.','.','.','.','DEFEWGFG',''),(32,9,'2025-0005',NULL,'N/A','N/A','','','','2025-11-26 05:33:02','.',NULL,'.','','.','N/A'),(33,9,'2025-0005','MI2025-00033','','Grade 8','Vennis Abadines','098784745363','pending_payment','2025-11-26 05:33:50','.','.','.','.','.',''),(34,8,'2025-0009','MI2025-00034','','Grade 9','wdwdqwd','wqdqwdwqd','pending_payment','2025-11-26 05:38:37','3ERT4WTR','dwqdqwd','W2QE','wqdwqd','DEFEWGFG',''),(35,8,'2025-0009','MI2025-00035','','Grade 1','Vennis Abadines','098784745363','pending_payment','2025-11-26 05:49:57','3ERT4WTR','Lasit','W2QE','Purok 8 Alipao, Alegria, Surigao del Norte','DEFEWGFG',''),(36,9,'2025-0005',NULL,'N/A','N/A','','','enrolled','2025-11-26 05:50:26','.',NULL,'.','','.','N/A'),(37,8,'2025-0009',NULL,'N/A','N/A','','','pending_payment','2025-11-26 05:50:29','3ERT4WTR',NULL,'W2QE','','DEFEWGFG','N/A'),(38,8,'2025-0009','MI2025-00038','','Grade 2','Vennis Abadines','09484636537','pending_payment','2025-11-26 05:51:14','Louie','Lasit','Abadines','Purok 8 Alipao, Alegria, Surigao del Norte','DEFEWGFG',''),(39,8,'2025-0009','MI2025-00039','','Grade 7','Vennis Abadines','098784745363','pending_payment','2025-11-26 06:05:56','Louie','Lasit','Abadines','Purok 8 Alipao, Alegria, Surigao del Norte','090978676',''),(40,10,'2025-0010',NULL,'N/A','N/A','','','pending_payment','2025-11-26 06:09:02','Louie',NULL,'Abadines','','abadineslouie@gmail.com','N/A'),(41,10,'2025-0010','MI2025-00041','','Grade 6','Vennis Abadines','098784745363','pending_payment','2025-11-26 06:09:28','Louie','Lasit','Abadines','Purok 8 Alipao, Alegria, Surigao del Norte','abadineslouie@gmail.com',''),(42,10,'2025-0010','MI2025-00042','','Grade 11','Vennis Abadines','098784745363','pending_payment','2025-11-26 06:25:54','Louie','Lasit','Abadines','Purok 8 Alipao, Alegria, Surigao del Norte','abadineslouie@gmail.com','ABM'),(43,11,'2025-0010',NULL,'N/A','N/A','','','pending_payment','2025-11-26 06:27:41','Louie',NULL,'Abadines','','abadineslouie@gmail.com','N/A'),(44,11,'2025-0010','MI2025-00044','','Grade 9','Vennis Abadines','098784745363','pending_payment','2025-11-26 06:28:08','Louie','Lasit','Abadines','Purok 8 Alipao, Alegria, Surigao del Norte','abadineslouie@gmail.com',''),(45,12,'2025-0011',NULL,'N/A','N/A','','','pending_payment','2025-11-26 06:48:30','Louie',NULL,'Abadines','','abadineslouie@gmail.com','N/A'),(46,12,'2025-0011','MI2025-00046','','Grade 6','Vennis Abadines','098784745363','pending_payment','2025-11-26 06:49:09','Louie','Lasit','Abadines','Purok 8 Alipao, Alegria, Surigao del Norte','abadineslouie@gmail.com',''),(48,5,'2025-0011','MI2025-54749',NULL,'Grade 10','Test Guardian','0987654321','enrolled','2025-11-26 07:11:15','Test',NULL,'Student','Test Address','1234567890',NULL),(49,12,'2025-0011','MI2025-00049','','Grade 8','Vennis Abadines','098784745363','enrolled','2025-11-26 07:15:31','Louie','Lasit','Abadines','Purok 8 Alipao, Alegria, Surigao del Norte','abadineslouie@gmail.com',''),(50,5,'2025-0011','MI2025-00050','','Grade 8','Vennis Abadines','098784745363','enrolled','2025-11-26 07:33:42','Louie','Lasit','Abadines','Purok 8 Alipao, Alegria, Surigao del Norte','abadineslouie@gmail.com','');
/*!40000 ALTER TABLE `enrollments` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-11-26 15:42:03
