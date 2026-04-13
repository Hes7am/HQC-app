-- MySQL dump 10.13  Distrib 8.0.43, for Linux (x86_64)
--
-- Host: localhost    Database: halal
-- ------------------------------------------------------
-- Server version	8.0.45-0ubuntu0.22.04.1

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

--
-- Table structure for table `application_forms`
--

DROP TABLE IF EXISTS `application_forms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `application_forms` (
  `id` int NOT NULL AUTO_INCREMENT,
  `form_code` varchar(20) COLLATE utf8mb4_general_ci DEFAULT 'F0422',
  `company_name` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `date_of_application` date DEFAULT NULL,
  `customer_type` enum('new','existing') COLLATE utf8mb4_general_ci DEFAULT 'new',
  `official_company_name` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `business_reg_number` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `contact_person_name` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `contact_person_phone` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `contact_person_email` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `finance_contact_name` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `finance_contact_phone` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `finance_contact_email` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `vat_number` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `address_street` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `address_postal` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `address_city` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `address_country` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `sector_slaughtering` tinyint(1) DEFAULT '0',
  `sector_meat_processing` tinyint(1) DEFAULT '0',
  `sector_dairy` tinyint(1) DEFAULT '0',
  `sector_ingredients` tinyint(1) DEFAULT '0',
  `sector_confectionery` tinyint(1) DEFAULT '0',
  `sector_beverages` tinyint(1) DEFAULT '0',
  `sector_condiments` tinyint(1) DEFAULT '0',
  `sector_chemicals` tinyint(1) DEFAULT '0',
  `sector_cosmetics` tinyint(1) DEFAULT '0',
  `sector_animal_feed` tinyint(1) DEFAULT '0',
  `sector_trading` tinyint(1) DEFAULT '0',
  `sector_service` tinyint(1) DEFAULT '0',
  `sector_other` tinyint(1) DEFAULT '0',
  `scope_of_activities` text COLLATE utf8mb4_general_ci,
  `ec_number` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `amount_products` int DEFAULT NULL,
  `product_description` text COLLATE utf8mb4_general_ci,
  `production_volume` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `market_uae` tinyint(1) DEFAULT '0',
  `market_saudi` tinyint(1) DEFAULT '0',
  `market_qatar` tinyint(1) DEFAULT '0',
  `market_indonesia` tinyint(1) DEFAULT '0',
  `market_malaysia` tinyint(1) DEFAULT '0',
  `market_singapore` tinyint(1) DEFAULT '0',
  `market_pakistan` tinyint(1) DEFAULT '0',
  `market_turkiye` tinyint(1) DEFAULT '0',
  `market_others` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `preferred_language` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `preferred_standard` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `previously_certified` tinyint(1) DEFAULT NULL,
  `previously_certified_by` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `currently_certified` tinyint(1) DEFAULT NULL,
  `currently_certified_remarks` text COLLATE utf8mb4_general_ci,
  `outsource_production` tinyint(1) DEFAULT NULL,
  `outsource_remarks` text COLLATE utf8mb4_general_ci,
  `pork_present` tinyint(1) DEFAULT NULL,
  `pork_remarks` text COLLATE utf8mb4_general_ci,
  `free_from_meat` tinyint(1) DEFAULT NULL,
  `free_from_meat_remarks` text COLLATE utf8mb4_general_ci,
  `alcohol_present` tinyint(1) DEFAULT NULL,
  `alcohol_remarks` text COLLATE utf8mb4_general_ci,
  `applicant_name` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `applicant_position` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `data_confidentiality_agreed` tinyint(1) DEFAULT '0',
  `application_commitment_agreed` tinyint(1) DEFAULT '0',
  `reviewer1_name` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `reviewer1_function` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `reviewer2_name` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `reviewer2_function` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `review_date` date DEFAULT NULL,
  `review_result` enum('accepted','dismissed','clarification_needed') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `determined_category` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `determined_standard` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `risk_classification` enum('critical','high_risk','low_medium') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `clarification_remarks` text COLLATE utf8mb4_general_ci,
  `applicable_scheme` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `review_commitment_agreed` tinyint(1) DEFAULT '0',
  `status` enum('draft','submitted','reviewed','approved') COLLATE utf8mb4_general_ci DEFAULT 'draft',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `client_id` int DEFAULT NULL,
  `review_status` enum('pending','accepted','rejected','clarification') COLLATE utf8mb4_general_ci DEFAULT 'pending',
  `review_notes` text COLLATE utf8mb4_general_ci,
  `reviewed_by` int DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `application_forms`
--

LOCK TABLES `application_forms` WRITE;
/*!40000 ALTER TABLE `application_forms` DISABLE KEYS */;
INSERT INTO `application_forms` VALUES (1,'F0422','Al Baraka Foods BV','2026-03-23','new',NULL,NULL,'Mohammed Al-Rashid','+31612345678','m.alrashid@albarakafoods.nl',NULL,NULL,NULL,NULL,'Industrieweg 45',NULL,'Rotterdam','Netherlands',0,0,0,0,0,0,0,0,0,0,0,0,0,NULL,NULL,NULL,NULL,NULL,0,0,0,0,0,0,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'submitted',NULL,'2026-03-23 14:21:41','2026-03-30 12:03:54',1,'accepted',NULL,NULL,NULL),(2,'F0422','Test Company BV',NULL,'new',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,0,0,0,0,0,0,0,0,0,0,0,0,NULL,NULL,NULL,NULL,NULL,0,0,0,0,0,0,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'submitted',1,'2026-03-30 12:16:14','2026-03-30 12:16:14',1,'pending',NULL,NULL,NULL);
/*!40000 ALTER TABLE `application_forms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `application_reviews`
--

DROP TABLE IF EXISTS `application_reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `application_reviews` (
  `id` int NOT NULL AUTO_INCREMENT,
  `application_id` int NOT NULL,
  `client_id` int DEFAULT NULL,
  `reviewer_id` int DEFAULT NULL,
  `reviewer1_name` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `reviewer1_function` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `reviewer2_name` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `reviewer2_function` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `review_date` date DEFAULT NULL,
  `review_result` enum('accepted','rejected','clarification_needed') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `review_notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `clarification_remarks` text COLLATE utf8mb4_general_ci,
  `determined_category` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `determined_standard` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `risk_classification` enum('critical','high_risk','low_medium') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `applicable_scheme` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `applicable_hqc_scheme` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `review_commitment_agreed` tinyint(1) DEFAULT '0',
  `reviewed_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_application_id` (`application_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `application_reviews`
--

LOCK TABLES `application_reviews` WRITE;
/*!40000 ALTER TABLE `application_reviews` DISABLE KEYS */;
/*!40000 ALTER TABLE `application_reviews` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_attendance`
--

DROP TABLE IF EXISTS `audit_attendance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_attendance` (
  `id` int NOT NULL AUTO_INCREMENT,
  `audit_plan_id` int DEFAULT NULL,
  `client_id` int DEFAULT NULL,
  `company_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `audit_date` date DEFAULT NULL,
  `audit_type` enum('stage1','stage2','surveillance','recertification') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'stage2',
  `attendees_json` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `opening_meeting_time` time DEFAULT NULL,
  `closing_meeting_time` time DEFAULT NULL,
  `lead_auditor` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remarks` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('draft','submitted') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'draft',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `audit_location` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`),
  CONSTRAINT `audit_attendance_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_attendance`
--

LOCK TABLES `audit_attendance` WRITE;
/*!40000 ALTER TABLE `audit_attendance` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_attendance` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_plans`
--

DROP TABLE IF EXISTS `audit_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_plans` (
  `id` int NOT NULL AUTO_INCREMENT,
  `form_code` varchar(20) COLLATE utf8mb4_general_ci DEFAULT 'F0401',
  `audit_date` date DEFAULT NULL,
  `hqc_contact_name` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `hqc_contact_email` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `hqc_contact_phone` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `company_name` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `company_country` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `manufacturing_address` text COLLATE utf8mb4_general_ci,
  `company_id` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `audit_type_stage1_remote` tinyint(1) DEFAULT '0',
  `audit_type_stage1_onsite` tinyint(1) DEFAULT '0',
  `audit_type_stage2_onsite` tinyint(1) DEFAULT '0',
  `audit_type_stage2_remote` tinyint(1) DEFAULT '0',
  `audit_type_preaudit` tinyint(1) DEFAULT '0',
  `audit_type_recertification` tinyint(1) DEFAULT '0',
  `audit_type_surveillance` tinyint(1) DEFAULT '0',
  `audit_type_others` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `obj_documentation` tinyint(1) DEFAULT '0',
  `obj_conformance` tinyint(1) DEFAULT '0',
  `obj_production` tinyint(1) DEFAULT '0',
  `obj_slaughtering` tinyint(1) DEFAULT '0',
  `obj_system_validation` tinyint(1) DEFAULT '0',
  `obj_animal_welfare` tinyint(1) DEFAULT '0',
  `obj_ncr_implementation` tinyint(1) DEFAULT '0',
  `obj_others` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `hqc_team` json DEFAULT NULL,
  `company_team` json DEFAULT NULL,
  `standard_gso2055` tinyint(1) DEFAULT '0',
  `standard_uaes2055` tinyint(1) DEFAULT '0',
  `standard_gso993` tinyint(1) DEFAULT '0',
  `standard_uaes993` tinyint(1) DEFAULT '0',
  `standard_smiic1` tinyint(1) DEFAULT '0',
  `standard_ms1500` tinyint(1) DEFAULT '0',
  `standard_bpjph` tinyint(1) DEFAULT '0',
  `standard_other` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `certification_category` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `main_category` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `sub_category` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tech_documentation` tinyint(1) DEFAULT '0',
  `tech_records` tinyint(1) DEFAULT '0',
  `tech_traceability` tinyint(1) DEFAULT '0',
  `tech_witness` tinyint(1) DEFAULT '0',
  `tech_interviewing` tinyint(1) DEFAULT '0',
  `tech_sampling_lab` tinyint(1) DEFAULT '0',
  `tech_others` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `risk_hazardous` tinyint(1) DEFAULT '0',
  `risk_animals_onsite` tinyint(1) DEFAULT '0',
  `risk_outbreaks` tinyint(1) DEFAULT '0',
  `risk_personal_presence` tinyint(1) DEFAULT '0',
  `risk_confidentiality` tinyint(1) DEFAULT '0',
  `risk_others` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `fsms_brc` tinyint(1) DEFAULT '0',
  `fsms_ifs` tinyint(1) DEFAULT '0',
  `fsms_fssc` tinyint(1) DEFAULT '0',
  `fsms_iso` tinyint(1) DEFAULT '0',
  `fsms_tbd` tinyint(1) DEFAULT '0',
  `fsms_others` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `scope_of_activities` text COLLATE utf8mb4_general_ci,
  `major_ncr_previous` enum('yes','no','na') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `reporting_language` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `assessment_date1` date DEFAULT NULL,
  `assessment_date2` date DEFAULT NULL,
  `agenda_date1` text COLLATE utf8mb4_general_ci,
  `agenda_date2` text COLLATE utf8mb4_general_ci,
  `total_days_date1` decimal(5,2) DEFAULT NULL,
  `total_hours_date1` decimal(5,2) DEFAULT NULL,
  `total_days_date2` decimal(5,2) DEFAULT NULL,
  `total_hours_date2` decimal(5,2) DEFAULT NULL,
  `risk_classification` enum('critical','high_risk','low_medium','na') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `existing_customer` enum('yes','no') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `application_form_available` enum('available','not_available') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `contracting_completed` enum('completed','not_completed') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `halal_master_table` enum('filled','not_filled','na') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `applicable_checklist` enum('filled','not_filled','na') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `reduction_class_a` tinyint(1) DEFAULT '0',
  `reduction_class_b` tinyint(1) DEFAULT '0',
  `reduction_class_c` tinyint(1) DEFAULT '0',
  `reduction_class_d` tinyint(1) DEFAULT '0',
  `reduction_class_e` tinyint(1) DEFAULT '0',
  `sampling_required` enum('yes','no','na') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `sampling_product1` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `sampling_product2` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `sampling_product3` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_general_ci,
  `status` enum('draft','submitted','approved') COLLATE utf8mb4_general_ci DEFAULT 'draft',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `client_id` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_plans`
--

LOCK TABLES `audit_plans` WRITE;
/*!40000 ALTER TABLE `audit_plans` DISABLE KEYS */;
INSERT INTO `audit_plans` VALUES (1,'F0401','2026-03-15','Ahmed Al-Hassan','ahmed@hqc.com','+31612345678','Al Baraka Foods BV','Netherlands','','',0,0,0,0,0,0,0,'',0,0,0,0,0,0,0,'','[]','[]',0,0,0,0,0,0,0,'','','','',0,0,0,0,0,0,'',0,0,0,0,0,'',0,0,0,0,0,'','',NULL,'English',NULL,NULL,'','',0.00,0.00,0.00,0.00,NULL,NULL,NULL,NULL,NULL,NULL,0,0,0,0,0,NULL,'','','','','draft',1,'2026-03-11 14:28:07','2026-03-11 14:28:07',NULL);
/*!40000 ALTER TABLE `audit_plans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_time_calculations`
--

DROP TABLE IF EXISTS `audit_time_calculations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_time_calculations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `client_id` int DEFAULT NULL,
  `calculation_date` date DEFAULT NULL,
  `company_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `num_employees` int DEFAULT '0',
  `num_sites` int DEFAULT '1',
  `company_type` enum('meat_processing','manufacturing','slaughtering','cosmetics','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'manufacturing',
  `risk_level` enum('critical','high','low_medium') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'low_medium',
  `factor_a` tinyint(1) DEFAULT '0',
  `factor_b` tinyint(1) DEFAULT '0',
  `factor_c` tinyint(1) DEFAULT '0',
  `factor_d` tinyint(1) DEFAULT '0',
  `factor_e` tinyint(1) DEFAULT '0',
  `base_audit_days` decimal(4,1) DEFAULT NULL,
  `reduction_percentage` int DEFAULT '0',
  `final_audit_days` decimal(4,1) DEFAULT NULL,
  `stage1_days` decimal(4,1) DEFAULT NULL,
  `stage2_days` decimal(4,1) DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`),
  CONSTRAINT `audit_time_calculations_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_time_calculations`
--

LOCK TABLES `audit_time_calculations` WRITE;
/*!40000 ALTER TABLE `audit_time_calculations` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_time_calculations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `certificates`
--

DROP TABLE IF EXISTS `certificates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `certificates` (
  `id` int NOT NULL AUTO_INCREMENT,
  `certificate_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `client_id` int DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `status` enum('active','suspended','withdrawn','expired','under_renewal') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `scope` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `products` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `halal_standard` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `certification_category` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `issued_by` int DEFAULT NULL,
  `suspension_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `withdrawal_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `scope_text` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `products_list` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `cert_status` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `surveillance_due` date DEFAULT NULL,
  `recertification_due` date DEFAULT NULL,
  `signatory_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `signatory_position` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `certificate_number` (`certificate_number`),
  KEY `client_id` (`client_id`),
  CONSTRAINT `certificates_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `certificates`
--

LOCK TABLES `certificates` WRITE;
/*!40000 ALTER TABLE `certificates` DISABLE KEYS */;
/*!40000 ALTER TABLE `certificates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `certification_steps`
--

DROP TABLE IF EXISTS `certification_steps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `certification_steps` (
  `id` int NOT NULL AUTO_INCREMENT,
  `client_id` int NOT NULL,
  `step_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `step_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','in_progress','completed','skipped','failed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `completed_date` date DEFAULT NULL,
  `completed_by` int DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`),
  KEY `step_code` (`step_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `certification_steps`
--

LOCK TABLES `certification_steps` WRITE;
/*!40000 ALTER TABLE `certification_steps` DISABLE KEYS */;
/*!40000 ALTER TABLE `certification_steps` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `certification_workflow`
--

DROP TABLE IF EXISTS `certification_workflow`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `certification_workflow` (
  `id` int NOT NULL AUTO_INCREMENT,
  `client_id` int DEFAULT NULL,
  `workflow_type` enum('initial','surveillance','recertification') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'initial',
  `current_step` enum('application_received','application_review','proposal_sent','contract_signed','audit_preparation','stage1_audit','stage1_report','stage2_audit','stage2_report','ncr_open','ncr_closed','document_review','dmc_review','certificate_issued','surveillance_due','completed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'application_received',
  `stage1_date` date DEFAULT NULL,
  `stage2_date` date DEFAULT NULL,
  `stage1_result` enum('pass','fail','conditional') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stage2_result` enum('pass','fail','conditional') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ncr_count` int DEFAULT '0',
  `ncr_closed` int DEFAULT '0',
  `dmc_decision` enum('granted','refused','pending') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `certificate_id` int DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `assigned_auditor` int DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`),
  CONSTRAINT `certification_workflow_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `certification_workflow`
--

LOCK TABLES `certification_workflow` WRITE;
/*!40000 ALTER TABLE `certification_workflow` DISABLE KEYS */;
/*!40000 ALTER TABLE `certification_workflow` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `checklist_submissions`
--

DROP TABLE IF EXISTS `checklist_submissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `checklist_submissions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `form_code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'F0427',
  `client_id` int DEFAULT NULL,
  `audit_plan_id` int DEFAULT NULL,
  `filled_by` enum('manufacturer','auditor') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'manufacturer',
  `manufacturer_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `auditor_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_person` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `checklist_date` date DEFAULT NULL,
  `revision` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `responses_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT 'JSON with all question responses',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `overall_result` enum('pass','fail','conditional','pending') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `status` enum('draft','submitted','reviewed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'draft',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `master_table_uploaded` tinyint(1) DEFAULT '0',
  `master_table_file` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `auditor_notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `auditor_reviewed_by` int DEFAULT NULL,
  `submitted_by_client` tinyint(1) DEFAULT '0',
  `auditor_reviewed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `checklist_submissions`
--

LOCK TABLES `checklist_submissions` WRITE;
/*!40000 ALTER TABLE `checklist_submissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `checklist_submissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clients`
--

DROP TABLE IF EXISTS `clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `clients` (
  `id` int NOT NULL AUTO_INCREMENT,
  `client_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `company_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `official_company_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_reg_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `city` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `postal_code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `website` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_person` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `company_type` enum('meat_processing','manufacturing','slaughtering','cosmetics','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'manufacturing',
  `certification_status` enum('prospect','application','in_audit','certified','suspended','withdrawn','expired') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'prospect',
  `certificate_expiry` date DEFAULT NULL,
  `risk_classification` enum('critical','high','low_medium','not_applicable') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'low_medium',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `preferred_language` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'en',
  `preferred_standard` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vat_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `website_url` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `client_code` (`client_code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clients`
--

LOCK TABLES `clients` WRITE;
/*!40000 ALTER TABLE `clients` DISABLE KEYS */;
INSERT INTO `clients` VALUES (1,'HQC-NL-2024-001','Al Baraka Foods BV','Al Baraka Foods B.V.',NULL,'Netherlands','Industrieweg 45','Rotterdam',NULL,NULL,'Mohammed Al-Rashid','m.alrashid@albarakafoods.nl','+31612345678','meat_processing','certified',NULL,'high',NULL,NULL,'2026-03-18 17:10:06','2026-03-18 17:10:06','en',NULL,NULL,NULL),(2,'HQC-NL-2024-002','Halal Slachterij Utrecht','Halal Slachterij Utrecht B.V.',NULL,'Netherlands','Vleesmarkt 12','Utrecht',NULL,NULL,'Ibrahim Hassan','i.hassan@halalslachterij.nl','+31687654321','slaughtering','in_audit',NULL,'critical',NULL,NULL,'2026-03-18 17:10:06','2026-03-18 17:10:06','en',NULL,NULL,NULL),(3,'HQC-NL-2024-003','Pure Cosmetics NL','Pure Cosmetics Netherlands B.V.',NULL,'Netherlands','Schoonheidsstraat 8','Amsterdam',NULL,NULL,'Fatima Bouali','f.bouali@purecosmetics.nl','+31698765432','cosmetics','application',NULL,'low_medium',NULL,NULL,'2026-03-18 17:10:06','2026-03-18 17:10:06','en',NULL,NULL,NULL);
/*!40000 ALTER TABLE `clients` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `complaints`
--

DROP TABLE IF EXISTS `complaints`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `complaints` (
  `id` int NOT NULL AUTO_INCREMENT,
  `complaint_number` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `client_id` int DEFAULT NULL,
  `complainant_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `complainant_email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `complainant_phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `complaint_type` enum('complaint','appeal') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'complaint',
  `subject` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `date_received` date DEFAULT NULL,
  `status` enum('open','under_review','resolved','closed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'open',
  `resolution` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `resolution_date` date DEFAULT NULL,
  `handled_by` int DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `company_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `complaint_date` date DEFAULT NULL,
  `action_taken` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `complaint_number` (`complaint_number`),
  KEY `client_id` (`client_id`),
  CONSTRAINT `complaints_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `complaints`
--

LOCK TABLES `complaints` WRITE;
/*!40000 ALTER TABLE `complaints` DISABLE KEYS */;
/*!40000 ALTER TABLE `complaints` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contracts`
--

DROP TABLE IF EXISTS `contracts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contracts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `contract_code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `client_id` int DEFAULT NULL,
  `contract_type` enum('proposal','service_agreement','confidentiality') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'service_agreement',
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_issued` date DEFAULT NULL,
  `date_signed` date DEFAULT NULL,
  `valid_until` date DEFAULT NULL,
  `status` enum('draft','sent','signed','expired','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'draft',
  `audit_days` decimal(4,1) DEFAULT NULL,
  `audit_cost` decimal(10,2) DEFAULT NULL,
  `currency` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'EUR',
  `scope_description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `halal_standards` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `contract_code` (`contract_code`),
  KEY `client_id` (`client_id`),
  CONSTRAINT `contracts_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contracts`
--

LOCK TABLES `contracts` WRITE;
/*!40000 ALTER TABLE `contracts` DISABLE KEYS */;
/*!40000 ALTER TABLE `contracts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_code_sequence`
--

DROP TABLE IF EXISTS `customer_code_sequence`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_code_sequence` (
  `id` int NOT NULL AUTO_INCREMENT,
  `year` int NOT NULL,
  `country_code` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'NL',
  `last_sequence` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `year_country` (`year`,`country_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_code_sequence`
--

LOCK TABLES `customer_code_sequence` WRITE;
/*!40000 ALTER TABLE `customer_code_sequence` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_code_sequence` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dmc_reports`
--

DROP TABLE IF EXISTS `dmc_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dmc_reports` (
  `id` int NOT NULL AUTO_INCREMENT,
  `form_code` varchar(20) COLLATE utf8mb4_general_ci DEFAULT 'F0403',
  `date_of_dmcr` date DEFAULT NULL,
  `company_names` text COLLATE utf8mb4_general_ci,
  `date_of_application` date DEFAULT NULL,
  `scope` text COLLATE utf8mb4_general_ci,
  `category` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `reference_standard` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `dmcr_revision` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `obj_granting` tinyint(1) DEFAULT '0',
  `obj_renewing` tinyint(1) DEFAULT '0',
  `obj_suspending` tinyint(1) DEFAULT '0',
  `obj_restoring` tinyint(1) DEFAULT '0',
  `obj_withdrawing` tinyint(1) DEFAULT '0',
  `obj_expanding` tinyint(1) DEFAULT '0',
  `obj_others` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `cert_type` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `review_application` enum('accepted','in_process','refused') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `review_contracts` enum('accepted','in_process','refused') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `review_preaudit` enum('accepted','in_process','refused') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `review_audit_planning` enum('accepted','in_process','refused') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `review_ncr` enum('accepted','in_process','refused') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `review_corrective` enum('accepted','in_process','refused') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `review_invoicing` enum('accepted','in_process','refused') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `review_next_audits` enum('accepted','in_process','refused') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `products_attachment_type` enum('excel','link') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `products_attachment_value` text COLLATE utf8mb4_general_ci,
  `conclusion_grant` tinyint(1) DEFAULT '0',
  `conclusion_renew` tinyint(1) DEFAULT '0',
  `conclusion_expand` tinyint(1) DEFAULT '0',
  `conclusion_suspend` tinyint(1) DEFAULT '0',
  `suspension_period` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `conclusion_withdraw` tinyint(1) DEFAULT '0',
  `withdrawal_date` date DEFAULT NULL,
  `conclusion_others` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_general_ci,
  `dmc_member1_name` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `dmc_member2_name` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `dmc_member3_name` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` enum('draft','submitted','approved') COLLATE utf8mb4_general_ci DEFAULT 'draft',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `client_id` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dmc_reports`
--

LOCK TABLES `dmc_reports` WRITE;
/*!40000 ALTER TABLE `dmc_reports` DISABLE KEYS */;
/*!40000 ALTER TABLE `dmc_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `file_uploads`
--

DROP TABLE IF EXISTS `file_uploads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `file_uploads` (
  `id` int NOT NULL AUTO_INCREMENT,
  `client_id` int DEFAULT NULL,
  `uploaded_by` int DEFAULT NULL,
  `file_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `original_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `stored_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `file_path` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `file_size` int DEFAULT NULL,
  `related_id` int DEFAULT NULL,
  `related_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `file_uploads`
--

LOCK TABLES `file_uploads` WRITE;
/*!40000 ALTER TABLE `file_uploads` DISABLE KEYS */;
/*!40000 ALTER TABLE `file_uploads` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `halal_master_table`
--

DROP TABLE IF EXISTS `halal_master_table`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `halal_master_table` (
  `id` int NOT NULL AUTO_INCREMENT,
  `form_code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'F0438',
  `client_id` int DEFAULT NULL,
  `audit_plan_id` int DEFAULT NULL,
  `company_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `audit_date` date DEFAULT NULL,
  `auditor_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_category` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `raw_materials` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ingredient_status` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `supplier_info` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `supplier_halal_certs` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `additives` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `processing_aids` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `packaging_materials` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `cleaning_agents` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `overall_status` enum('halal','haram','mashbooh','pending') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `remarks` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('draft','submitted','approved') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'draft',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`),
  CONSTRAINT `halal_master_table_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `halal_master_table`
--

LOCK TABLES `halal_master_table` WRITE;
/*!40000 ALTER TABLE `halal_master_table` DISABLE KEYS */;
/*!40000 ALTER TABLE `halal_master_table` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `halal_standards`
--

DROP TABLE IF EXISTS `halal_standards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `halal_standards` (
  `id` int NOT NULL AUTO_INCREMENT,
  `code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `halal_standards`
--

LOCK TABLES `halal_standards` WRITE;
/*!40000 ALTER TABLE `halal_standards` DISABLE KEYS */;
INSERT INTO `halal_standards` VALUES (1,'UAE.S 2055-1:2015','Halal products - Part 1: General Requirements for Halal Food','UAE Standards','General requirements for Halal food products in UAE',1),(2,'UAE.S 2055-2:2016','Halal products - Part 2: General Requirements for Halal Certification Bodies','UAE Standards','Requirements for bodies providing Halal certification in UAE',1),(3,'UAE.S 2055-3:2016','Halal products - Part 3: General Requirements for Halal Accreditation Bodies','UAE Standards','Requirements for accreditation bodies for Halal certification bodies',1),(4,'UAE.S 2055-4:2014','Halal Products - Part 4: Requirements for Cosmetics and Personal Care','UAE Standards','Halal requirements for cosmetics and personal care products',1),(5,'UAE.S 993:2015','Slaughtering Requirements According to Islamic Rules Animal','UAE Standards','Requirements for animal slaughtering according to Islamic rules',1),(6,'GSO 2055-1:2015','HALAL FOOD - Part 1: General Requirements','GSO Standards','Gulf Standards Organization - General requirements for Halal food',1),(7,'GSO 2055-2:2021','Halal products - Part 2: General Requirements for Halal Certification Bodies','GSO Standards','Gulf Standards Organization - Requirements for Halal certification bodies',1),(8,'GSO 2055-3:2021','Halal Products - Part 3: General Requirements For Halal Accreditation Bodies','GSO Standards','Gulf Standards Organization - Requirements for Halal accreditation bodies',1),(9,'GSO 2055-4:2021','Halal Products - Part 4: Requirements For Halal Cosmetics And Personal Care','GSO Standards','Gulf Standards Organization - Halal requirements for cosmetics',1),(10,'GSO 993:2015','Animal Slaughtering Requirements According To Islamic Rules','GSO Standards','Gulf Standards Organization - Animal slaughtering requirements',1),(11,'GSO 2470:2021','Halal Foods - Management System Requirements For Retailing','GSO Standards','Requirements for Halal food management in retail',1),(12,'GSO 2469:2021','Halal Foods - Management System Requirements For Warehousing And Related Activities','GSO Standards','Requirements for Halal food warehousing',1),(13,'GSO 2468:2021','Halal Food - Management System Requirements For Transportation','GSO Standards','Requirements for Halal food transportation',1),(14,'OIC-SMIIC-1:2019','General Requirements for Halal Food','OIC/SMIIC Standards','OIC/SMIIC general requirements for Halal food',1),(15,'OIC/SMIIC 2:2019','Conformity Assessment - Requirements for Bodies Providing Halal Certification','OIC/SMIIC Standards','Requirements for Halal certification bodies',1),(16,'OIC/SMIIC 4:2018','Halal Cosmetics - General Requirements','OIC/SMIIC Standards','General requirements for Halal cosmetics',1),(17,'MS 1500:2019','Halal Food - General Requirements (Malaysia)','National Standards','Malaysian standard for Halal food general requirements',1),(18,'HAS 23000','Halal Assurance System - Indonesia (BPJPH)','National Standards','Indonesian Halal Assurance System requirements',1),(19,'ISO/IEC 17021-1:2015','Conformity assessment - Requirements for bodies providing audit and certification of management systems','ISO Standards','Requirements for management system certification bodies',1),(20,'ISO/IEC 17065:2012','Conformity assessment - Requirements for bodies certifying products, processes and services','ISO Standards','Requirements for product certification bodies',1),(21,'ISO/TS 22003:2013','Food safety management systems - Requirements for bodies providing audit and certification','ISO Standards','Requirements for food safety management system certification',1),(22,'ISO 9000:2015','Quality Management System - Requirements','ISO Standards','Quality management system requirements',1),(23,'ISO 10002:2018','Quality management - Customer satisfaction - Guidelines for complaints handling','ISO Standards','Guidelines for complaints handling in organizations',1),(24,'EN ISO 19011:2018','Guidelines for auditing management systems','ISO Standards','Guidelines for auditing management systems',1),(25,'ISO/IEC 17000:2020','Conformity assessment - Vocabulary and general principles','ISO Standards','Vocabulary and general principles for conformity assessment',1),(26,'ISO/IEC 17011:2017','Conformity assessment - Requirements for accreditation bodies','ISO Standards','Requirements for accreditation bodies',1),(27,'ISO/IEC 17025:2017','General requirements for the competence of testing and calibration laboratories','ISO Standards','Requirements for testing and calibration laboratories',1),(28,'JAKIM','Malaysian Halal Certification (JAKIM)','National Standards','Malaysian Department of Islamic Development Halal certification',1),(29,'MUI','Indonesian Halal Certification (MUI/BPJPH)','National Standards','Indonesian Council of Ulama Halal certification',1);
/*!40000 ALTER TABLE `halal_standards` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoices` (
  `id` int NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `client_id` int DEFAULT NULL,
  `contract_id` int DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `vat_amount` decimal(10,2) DEFAULT '0.00',
  `total_amount` decimal(10,2) DEFAULT NULL,
  `currency` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'EUR',
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('draft','sent','paid','overdue','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'draft',
  `payment_date` date DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `invoice_date` date DEFAULT NULL,
  `company_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount_excl_vat` decimal(10,2) DEFAULT '0.00',
  `vat_percentage` decimal(5,2) DEFAULT '21.00',
  `amount_incl_vat` decimal(10,2) DEFAULT '0.00',
  `service_description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `payment_status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'unpaid',
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_number` (`invoice_number`),
  KEY `client_id` (`client_id`),
  CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `material_declarations`
--

DROP TABLE IF EXISTS `material_declarations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `material_declarations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `form_code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'F0439',
  `client_id` int DEFAULT NULL,
  `company_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `declaration_date` date DEFAULT NULL,
  `declaration_type` enum('new_material','product_change','scope_extension','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'new_material',
  `materials_json` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `certificates_attached` tinyint(1) DEFAULT '0',
  `change_description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `hqc_approval_status` enum('pending','approved','rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `hqc_approval_date` date DEFAULT NULL,
  `hqc_approved_by` int DEFAULT NULL,
  `remarks` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('draft','submitted','approved','rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'draft',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`),
  CONSTRAINT `material_declarations_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `material_declarations`
--

LOCK TABLES `material_declarations` WRITE;
/*!40000 ALTER TABLE `material_declarations` DISABLE KEYS */;
/*!40000 ALTER TABLE `material_declarations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ncr_audit_reports`
--

DROP TABLE IF EXISTS `ncr_audit_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ncr_audit_reports` (
  `id` int NOT NULL AUTO_INCREMENT,
  `form_code` varchar(20) COLLATE utf8mb4_general_ci DEFAULT 'F0436',
  `company_name` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `company_address` text COLLATE utf8mb4_general_ci,
  `reporting_date` date DEFAULT NULL,
  `company_country` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `lead_auditor` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `shariah_board_member` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `co_auditors` text COLLATE utf8mb4_general_ci,
  `auditor_presence` enum('online','onsite') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `findings` json DEFAULT NULL,
  `total_major` int DEFAULT '0',
  `total_minor` int DEFAULT '0',
  `total_observation` int DEFAULT '0',
  `scope_activities_fulfilled` enum('fulfilled','not_fulfilled') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `cert_scope_fulfilled` enum('fulfilled','not_fulfilled') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `corrective_action_timeframe` int DEFAULT NULL,
  `corrective_action_unit` enum('days','weeks','months') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `evidence_timeframe` int DEFAULT NULL,
  `evidence_unit` enum('days','weeks','months') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `date_approval_corrective` date DEFAULT NULL,
  `date_approval_evidence` date DEFAULT NULL,
  `sampling_article_description` text COLLATE utf8mb4_general_ci,
  `sampling_production_date` date DEFAULT NULL,
  `sampling_expiry_date` date DEFAULT NULL,
  `sampling_amount` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `sampling_lot_code` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `sampling_article_code` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `lab_method_dna` tinyint(1) DEFAULT '0',
  `lab_method_hplc` tinyint(1) DEFAULT '0',
  `lab_method_pcr` tinyint(1) DEFAULT '0',
  `lab_method_elisa` tinyint(1) DEFAULT '0',
  `lab_method_other` tinyint(1) DEFAULT '0',
  `testing_by` enum('customer','hqc') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `lab_name` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `lab_country` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `customer_analysis` json DEFAULT NULL,
  `followups` json DEFAULT NULL,
  `recommendation` enum('fulfilled','action_documentation','action_inspection','failure') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `conclusion` text COLLATE utf8mb4_general_ci,
  `opportunities` text COLLATE utf8mb4_general_ci,
  `unresolved_issues` text COLLATE utf8mb4_general_ci,
  `client_rep_name` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `lead_auditor_name` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `client_commitment_agreed` tinyint(1) DEFAULT '0',
  `auditor_commitment_agreed` tinyint(1) DEFAULT '0',
  `status` enum('draft','submitted','reviewed','closed') COLLATE utf8mb4_general_ci DEFAULT 'draft',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `client_id` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ncr_audit_reports`
--

LOCK TABLES `ncr_audit_reports` WRITE;
/*!40000 ALTER TABLE `ncr_audit_reports` DISABLE KEYS */;
/*!40000 ALTER TABLE `ncr_audit_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `related_id` int DEFAULT NULL,
  `related_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `for_role` enum('admin','auditor','staff','client','all') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'all',
  `for_user_id` int DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_for_role` (`for_role`),
  KEY `idx_for_user` (`for_user_id`),
  KEY `idx_is_read` (`is_read`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (1,'product_certificates_uploaded','Product Certificates Uploaded','Client Al Baraka Foods BV has uploaded 5 product certificate(s) (Batch: CERT-20260330-001). Please review them.',1,'client','admin',NULL,0,'2026-03-30 12:30:11');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pork_free_declarations`
--

DROP TABLE IF EXISTS `pork_free_declarations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pork_free_declarations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `form_code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'F0451',
  `client_id` int DEFAULT NULL,
  `company_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `company_address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `contact_person` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `declaration_date` date DEFAULT NULL,
  `product_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ingredients` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `no_pork_ingredients` tinyint(1) DEFAULT '0',
  `no_pork_derivatives` tinyint(1) DEFAULT '0',
  `no_cross_contamination` tinyint(1) DEFAULT '0',
  `separate_storage` tinyint(1) DEFAULT '0',
  `separate_processing` tinyint(1) DEFAULT '0',
  `signatory_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `signatory_position` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `signatory_date` date DEFAULT NULL,
  `remarks` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('draft','submitted','approved') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'draft',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`),
  CONSTRAINT `pork_free_declarations_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pork_free_declarations`
--

LOCK TABLES `pork_free_declarations` WRITE;
/*!40000 ALTER TABLE `pork_free_declarations` DISABLE KEYS */;
/*!40000 ALTER TABLE `pork_free_declarations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_certificate_uploads`
--

DROP TABLE IF EXISTS `product_certificate_uploads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_certificate_uploads` (
  `id` int NOT NULL AUTO_INCREMENT,
  `client_id` int NOT NULL,
  `uploaded_by` int NOT NULL,
  `batch_id` varchar(50) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `stored_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` int DEFAULT NULL,
  `file_type` varchar(50) DEFAULT 'product_certificate',
  `notes` text,
  `status` enum('pending','reviewed','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_client` (`client_id`),
  KEY `idx_batch` (`batch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_certificate_uploads`
--

LOCK TABLES `product_certificate_uploads` WRITE;
/*!40000 ALTER TABLE `product_certificate_uploads` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_certificate_uploads` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sampling_forms`
--

DROP TABLE IF EXISTS `sampling_forms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sampling_forms` (
  `id` int NOT NULL AUTO_INCREMENT,
  `form_code` varchar(20) COLLATE utf8mb4_general_ci DEFAULT 'F0449',
  `company_name` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `sampling_date` date DEFAULT NULL,
  `company_country` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `lead_auditor` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `last_assessment_date` date DEFAULT NULL,
  `sampling_collected` enum('physically','remotely') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `article_description` text COLLATE utf8mb4_general_ci,
  `production_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `amount_quantities` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `lot_batch_code` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `article_code` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `lab_method_dna` tinyint(1) DEFAULT '0',
  `lab_method_hplc` tinyint(1) DEFAULT '0',
  `lab_method_pcr` tinyint(1) DEFAULT '0',
  `lab_method_elisa` tinyint(1) DEFAULT '0',
  `lab_method_other` tinyint(1) DEFAULT '0',
  `testing_by` enum('customer','hqc') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `lab_name` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `lab_country` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `commitment_agreed` tinyint(1) DEFAULT '0',
  `status` enum('draft','submitted') COLLATE utf8mb4_general_ci DEFAULT 'draft',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `client_id` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sampling_forms`
--

LOCK TABLES `sampling_forms` WRITE;
/*!40000 ALTER TABLE `sampling_forms` DISABLE KEYS */;
INSERT INTO `sampling_forms` VALUES (1,'F0449','Test Company','2026-03-11','Netherlands','John Doe',NULL,NULL,'Test Product',NULL,NULL,'','','',0,0,0,0,0,NULL,'','',0,'draft',1,'2026-03-11 14:19:54','2026-03-11 14:19:54',NULL);
/*!40000 ALTER TABLE `sampling_forms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `full_name` varchar(200) COLLATE utf8mb4_general_ci NOT NULL,
  `email` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `role` enum('admin','auditor','staff','client') COLLATE utf8mb4_general_ci DEFAULT 'staff',
  `client_id` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `is_active` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'admin','$2y$10$JSnQEJKoaS91jMjsPks.dOoTT15QLN7oLYU3ZrptP/zbb1DF8Imym','Administrator','admin@halalqualitycontrol.com','admin',NULL,'2026-03-11 13:59:06','2026-03-23 12:16:11',1),(2,'auditor1','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Lead Auditor','auditor@halalqualitycontrol.com','auditor',NULL,'2026-03-11 13:59:06','2026-03-11 13:59:06',1),(3,'client_demo','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uXkGnXi6','Demo Client','client@demo.com','client',NULL,'2026-03-23 13:50:19','2026-03-23 13:50:19',1),(4,'testclient','$2y$10$iP3w/i6rEVxSiaIeGNys4eYrYgfgl7OzKNpLtsfmuvtZwpeNx26nW','Test Client User','client@test.com','client',1,'2026-03-23 14:10:28','2026-03-30 12:11:02',1);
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

-- Dump completed on 2026-03-30  8:31:47
