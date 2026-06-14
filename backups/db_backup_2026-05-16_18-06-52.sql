-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: mmi_cfms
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
-- Table structure for table `asset_depreciation_history`
--

DROP TABLE IF EXISTS `asset_depreciation_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `asset_depreciation_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `asset_id` int(11) NOT NULL,
  `depreciation_date` date NOT NULL,
  `depreciation_amount` decimal(18,2) NOT NULL,
  `accumulated_after` decimal(18,2) DEFAULT NULL,
  `book_value_after` decimal(18,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `asset_id` (`asset_id`),
  CONSTRAINT `asset_depreciation_history_ibfk_1` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=211 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `asset_depreciation_history`
--

LOCK TABLES `asset_depreciation_history` WRITE;
/*!40000 ALTER TABLE `asset_depreciation_history` DISABLE KEYS */;
/*!40000 ALTER TABLE `asset_depreciation_history` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_after_depreciation_post
AFTER INSERT ON asset_depreciation_history
FOR EACH ROW
BEGIN
    UPDATE assets 
    SET accumulated_depreciation = accumulated_depreciation + NEW.depreciation_amount
    WHERE id = NEW.asset_id;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `asset_locations`
--

DROP TABLE IF EXISTS `asset_locations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `asset_locations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `location_name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `location_name` (`location_name`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `asset_locations`
--

LOCK TABLES `asset_locations` WRITE;
/*!40000 ALTER TABLE `asset_locations` DISABLE KEYS */;
/*!40000 ALTER TABLE `asset_locations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `assets`
--

DROP TABLE IF EXISTS `assets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `asset_code` varchar(50) NOT NULL,
  `asset_description` varchar(200) NOT NULL,
  `asset_category` varchar(100) DEFAULT NULL,
  `gl_code` varchar(20) DEFAULT NULL,
  `account_name` varchar(100) DEFAULT NULL,
  `purchase_date` date NOT NULL,
  `cost_value` decimal(18,2) NOT NULL,
  `salvage_value` decimal(18,2) DEFAULT 0.00,
  `useful_life_years` int(11) NOT NULL,
  `depreciation_method` enum('Straight Line','Reducing Balance','Exempt') NOT NULL DEFAULT 'Straight Line',
  `accumulated_depreciation` decimal(18,2) DEFAULT 0.00,
  `current_book_value` decimal(18,2) GENERATED ALWAYS AS (`cost_value` - `accumulated_depreciation`) STORED,
  `location` varchar(100) DEFAULT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `status` enum('Active','Disposed','Transferred') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `purchase_order_id` int(11) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `custodian` varchar(100) DEFAULT NULL,
  `depreciation_rate_percent` decimal(5,2) DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `asset_code` (`asset_code`),
  KEY `idx_asset_code` (`asset_code`)
) ENGINE=InnoDB AUTO_INCREMENT=52 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `assets`
--

LOCK TABLES `assets` WRITE;
/*!40000 ALTER TABLE `assets` DISABLE KEYS */;
/*!40000 ALTER TABLE `assets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_log`
--

DROP TABLE IF EXISTS `audit_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_log` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(200) NOT NULL,
  `table_name` varchar(50) DEFAULT NULL,
  `record_id` int(11) DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `audit_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=265 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_log`
--

LOCK TABLES `audit_log` WRITE;
/*!40000 ALTER TABLE `audit_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `backup_log`
--

DROP TABLE IF EXISTS `backup_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `backup_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `backup_file` varchar(255) NOT NULL,
  `backup_type` enum('full','transactions','files') DEFAULT 'full',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `backup_log_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `backup_log`
--

LOCK TABLES `backup_log` WRITE;
/*!40000 ALTER TABLE `backup_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `backup_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `budget_commitments`
--

DROP TABLE IF EXISTS `budget_commitments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `budget_commitments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `budget_id` int(11) DEFAULT NULL,
  `source_module` varchar(50) DEFAULT NULL,
  `source_ref` varchar(100) DEFAULT NULL,
  `amount` decimal(18,2) DEFAULT NULL,
  `status` enum('Reserved','Released','Cancelled') DEFAULT 'Reserved',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `budget_commitments`
--

LOCK TABLES `budget_commitments` WRITE;
/*!40000 ALTER TABLE `budget_commitments` DISABLE KEYS */;
/*!40000 ALTER TABLE `budget_commitments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `budget_documents`
--

DROP TABLE IF EXISTS `budget_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `budget_documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `budget_id` int(11) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `budget_documents`
--

LOCK TABLES `budget_documents` WRITE;
/*!40000 ALTER TABLE `budget_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `budget_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `budget_releases`
--

DROP TABLE IF EXISTS `budget_releases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `budget_releases` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `budget_id` int(11) DEFAULT NULL,
  `amount` decimal(18,2) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `released_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `budget_releases`
--

LOCK TABLES `budget_releases` WRITE;
/*!40000 ALTER TABLE `budget_releases` DISABLE KEYS */;
/*!40000 ALTER TABLE `budget_releases` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `budgets`
--

DROP TABLE IF EXISTS `budgets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `budgets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `budget_code` varchar(50) DEFAULT NULL,
  `budget_year` year(4) NOT NULL,
  `department` varchar(100) DEFAULT NULL,
  `account_id` int(11) DEFAULT NULL,
  `budgeted_amount` decimal(18,2) NOT NULL,
  `revised_amount` decimal(18,2) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `approval_status` enum('Draft','Pending','Approved','Rejected') DEFAULT 'Approved',
  `approved_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` varchar(20) DEFAULT 'Active',
  `budget_period` enum('Annual','Quarterly','Semi-Annual') DEFAULT 'Annual',
  `quarter` tinyint(4) DEFAULT NULL,
  `half_year` tinyint(4) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `account_id` (`account_id`),
  CONSTRAINT `budgets_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `chart_of_accounts` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `budgets`
--

LOCK TABLES `budgets` WRITE;
/*!40000 ALTER TABLE `budgets` DISABLE KEYS */;
/*!40000 ALTER TABLE `budgets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chart_of_accounts`
--

DROP TABLE IF EXISTS `chart_of_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chart_of_accounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `account_code` varchar(20) DEFAULT NULL,
  `account_name` varchar(150) NOT NULL,
  `account_description` text DEFAULT NULL,
  `sub_group` varchar(100) DEFAULT NULL,
  `account_type` enum('Asset','Liability','Equity','Revenue','Expense') NOT NULL,
  `group_name` varchar(100) DEFAULT NULL,
  `sub_group_name` varchar(100) DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `is_control_account` tinyint(1) DEFAULT 0,
  `currency` varchar(3) DEFAULT 'RWF',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `classification` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `account_code` (`account_code`),
  KEY `parent_id` (`parent_id`),
  KEY `account_code_2` (`account_code`),
  CONSTRAINT `chart_of_accounts_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `chart_of_accounts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=287 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chart_of_accounts`
--

LOCK TABLES `chart_of_accounts` WRITE;
/*!40000 ALTER TABLE `chart_of_accounts` DISABLE KEYS */;
INSERT INTO `chart_of_accounts` VALUES (42,'11100','Furniture & Fittings','Office furniture','Direct','Asset','Asset',NULL,NULL,0,'RWF','2026-03-29 15:49:06','PPE'),(43,'11200','Electronic Equipment','Electronics','Direct','Asset','Asset',NULL,NULL,0,'RWF','2026-03-29 15:49:06','PPE'),(44,'11300','Computer Hardware','IT equipment','Direct','Asset','Asset',NULL,NULL,0,'RWF','2026-03-29 15:49:06','PPE'),(45,'11400','IT Software','Systems','Direct','Asset','Asset',NULL,NULL,0,'RWF','2026-03-29 15:49:06','PPE'),(46,'11500','Vehicles','Company vehicles','Direct','Asset','Asset',NULL,NULL,0,'RWF','2026-03-29 15:49:06','PPE'),(47,'11600','Other Equipments','Other Equipments','Direct','Asset','Asset',NULL,NULL,0,'RWF','2026-03-29 15:49:06','PPE'),(48,'11700','Buildings','Buildings','Direct','Asset','Asset',NULL,NULL,0,'RWF','2026-03-29 15:49:06','PPE'),(49,'11800','Land','Land','Direct','Asset','Asset',NULL,NULL,0,'RWF','2026-03-29 15:49:06','PPE'),(50,'11900','Accumulated Depreciation','Contra',NULL,'Asset','Asset',NULL,NULL,1,'RWF','2026-03-29 15:49:06','PPE'),(51,'15000','Current Assets','Short-term assets',NULL,'Asset','Assets','Current Assets',NULL,1,'RWF','2026-03-29 15:49:33','Current Assets'),(52,'15100','Inventory','Stock items',NULL,'Asset','Assets','Current Assets',51,1,'RWF','2026-03-29 15:49:33','Inventory'),(53,'15110','Stock inflow','Stock Items',NULL,'Asset','Assets','Current Assets',52,0,'RWF','2026-03-29 15:49:33','Inventory'),(55,'16000','Private Individuals Patients','Private Individuals Patients Due',NULL,'Asset','Asset',NULL,51,1,'RWF','2026-03-29 15:49:33','Receivables'),(56,'16100','Insurance Companies','Insurance Contribution due',NULL,'Asset','Asset',NULL,55,0,'RWF','2026-03-29 15:49:33','Receivables'),(57,'16110','Patients Contribution Due','Patients Contribution Due',NULL,'Asset','Asset',NULL,55,0,'RWF','2026-03-29 15:49:33','Receivables'),(58,'16120','Staff Advances','Staff loans',NULL,'Asset','Asset',NULL,55,0,'RWF','2026-03-29 15:49:33','Receivables'),(59,'17000','Cash & Bank','Cash balances',NULL,'Asset','Asset',NULL,51,1,'RWF','2026-03-29 15:49:33','Cash'),(60,'17100','Petty Cash','Office cash',NULL,'Asset','Asset',NULL,59,0,'RWF','2026-03-29 15:49:33','Cash'),(61,'17200','Bank Operating','Main account',NULL,'Asset','Asset',NULL,59,0,'RWF','2026-03-29 15:49:33','Cash'),(62,'17210','Bank Claims','Claims account',NULL,'Asset','Asset',NULL,59,0,'RWF','2026-03-29 15:49:33','Cash'),(63,'20000','Liabilities','All obligations',NULL,'Liability','Liabilities','Payables',NULL,1,'RWF','2026-03-29 15:50:03','Total Liabilities'),(64,'21000','Current Liabilities','Short-term',NULL,'Liability','Liability',NULL,63,1,'RWF','2026-03-29 15:50:03','Liability'),(66,'21110','Trade Payables','Suppliers',NULL,'Liability','Liability',NULL,NULL,0,'RWF','2026-03-29 15:50:03','Payables'),(67,'21120','Accrued Expenses','Accruals',NULL,'Liability','Liability',NULL,NULL,0,'RWF','2026-03-29 15:50:03','Payables'),(69,'21210','Other Staff Accruals','Other Staff Accruals',NULL,'Liability','Liability',NULL,NULL,0,'RWF','2026-03-29 15:50:03','Claims'),(70,'21220','IBNR','Reserve',NULL,'Liability','Liability',NULL,NULL,0,'RWF','2026-03-29 15:50:03','Claims'),(71,'30000','Equity','Owners funds',NULL,'Equity','Equity','Capital & Reserves',NULL,1,'RWF','2026-03-29 15:50:42','Equity'),(72,'31000','Share Capital','Capital',NULL,'Equity','Equity',NULL,71,0,'RWF','2026-03-29 15:50:42','Equity'),(73,'32000','Retained Earnings','Profits',NULL,'Equity','Equity',NULL,71,0,'RWF','2026-03-29 15:50:42','Equity'),(74,'40000','Private Individuals Patients','Private Individual Contribution',NULL,'Revenue','Revenue','Contribution Revenue',NULL,1,'RWF','2026-03-29 15:51:37','Revenue'),(75,'41000','Insurance Contribution','Insurance Companies',NULL,'Revenue','Revenue',NULL,74,1,'RWF','2026-03-29 15:51:38','Revenue'),(76,'41100','Patients Contribution','Patients Contribution (Portion paid by am insured patient)',NULL,'Revenue','Revenue',NULL,75,0,'RWF','2026-03-29 15:51:38','Revenue'),(77,'41110','Other Income','Other  Income',NULL,'Revenue','Revenue',NULL,75,0,'RWF','2026-03-29 15:51:38','Revenue'),(78,'50000','General Expenses','All costs',NULL,'Expense','Expense',NULL,NULL,1,'RWF','2026-03-29 15:51:53','Expense'),(79,'51000','Other staff Claims Cost','Other staff Claims Cost',NULL,'Expense','Expense',NULL,78,1,'RWF','2026-03-29 15:51:53','Expense'),(80,'51100','Gross Salary','Total Earnings',NULL,'Expense','Expense',NULL,79,0,'RWF','2026-03-29 15:51:53','Expense'),(81,'52000','Staff Costs','HR',NULL,'Expense','Expense',NULL,78,0,'RWF','2026-03-29 15:51:53','Expense'),(124,'21100','Payables','Suppliers',NULL,'Liability',NULL,NULL,NULL,1,'RWF','2026-04-20 05:31:56','Payables'),(125,'21200','Salaries Payable','Staff Salaries Due',NULL,'Liability',NULL,NULL,NULL,0,'RWF','2026-04-20 05:31:56','Claims'),(268,'49000','Consumables','Purchases / Consumables Bought',NULL,'Expense',NULL,NULL,NULL,0,'RWF','2026-04-20 07:01:40','Expense'),(272,'50001','Stock materials consumed Expense','Stock Consumed','Indirect','Expense',NULL,NULL,NULL,0,'RWF','2026-04-27 06:56:08',NULL),(273,'50049','Depreciation','Fixed Assets Depreciation','Indirect','Expense',NULL,NULL,NULL,0,'RWF','2026-04-27 09:59:19',NULL),(274,'21310','PAYE','Personal Income Tax','','Liability',NULL,NULL,NULL,0,'RWF','2026-04-30 18:27:20',NULL),(275,'21320','RSSB (3% + 3% + 2%)','Pension & Occupational Haz.','','Liability',NULL,NULL,NULL,0,'RWF','2026-04-30 18:30:08',NULL),(276,'21330','RAMA (7.5% + 7.5%)','Medical Insurance','','Liability',NULL,NULL,NULL,0,'RWF','2026-04-30 18:32:47',NULL),(277,'21340','Maternity (0.3% + 0.3%)','Maternity Fund','','Liability',NULL,NULL,NULL,0,'RWF','2026-04-30 18:37:15',NULL),(278,'21350','CBHI (0.5%)','Mutuelle de Santé','','Liability',NULL,NULL,NULL,0,'RWF','2026-04-30 18:39:39',NULL),(279,'50101','Salary & Wages Expense',NULL,NULL,'Expense',NULL,NULL,NULL,0,'RWF','2026-05-01 17:41:54',NULL),(281,'21370','VAT 18%','Value Added Tax','','Liability',NULL,NULL,NULL,0,'RWF','2026-05-03 11:34:21',NULL),(282,'21380','Withholding Tax 15%','Withholding Tax','','Liability',NULL,NULL,NULL,0,'RWF','2026-05-03 11:35:32',NULL),(283,'21390','Withholding Tax 3&','Withholding Tax','','Liability',NULL,NULL,NULL,0,'RWF','2026-05-03 11:36:34',NULL),(284,'21395','Other Taxes','Other Taxes & Penalities','','Liability',NULL,NULL,NULL,0,'RWF','2026-05-03 11:38:48',NULL),(285,'21499','Accrued Corporation Tax Payable','Corporation Tax','','Liability',NULL,NULL,NULL,0,'RWF','2026-05-03 12:27:52',NULL),(286,'16115','Pre-Payments & Other receivables','Pre-Payments & Other receivables','','Asset',NULL,NULL,NULL,0,'RWF','2026-05-13 22:05:08',NULL);
/*!40000 ALTER TABLE `chart_of_accounts` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_update_supplier_gl_name
AFTER UPDATE ON chart_of_accounts
FOR EACH ROW
BEGIN
    IF OLD.account_name <> NEW.account_name THEN
        UPDATE suppliers 
        SET gl_account_name = NEW.account_name
        WHERE gl_account_code = NEW.account_code;
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_sync_journal_account_name
AFTER UPDATE ON chart_of_accounts
FOR EACH ROW
BEGIN
    -- Update journals if the account name changes
    IF OLD.account_name <> NEW.account_name THEN
        UPDATE journal_entries 
        SET account_name = NEW.account_name
        WHERE gl_code = NEW.account_code;
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_sync_supplier_gl_name
AFTER UPDATE ON chart_of_accounts
FOR EACH ROW
BEGIN
    -- Update supplier linkage if the account name changes
    IF OLD.account_name <> NEW.account_name THEN
        UPDATE suppliers 
        SET gl_account_name = NEW.account_name
        WHERE gl_account_code = NEW.account_code;
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `closed_requisitions`
--

DROP TABLE IF EXISTS `closed_requisitions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `closed_requisitions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `requisition_id` int(11) NOT NULL,
  `closed_by` int(11) NOT NULL,
  `closed_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `reason` text NOT NULL,
  PRIMARY KEY (`id`),
  KEY `requisition_id` (`requisition_id`),
  CONSTRAINT `closed_requisitions_ibfk_1` FOREIGN KEY (`requisition_id`) REFERENCES `prc_requisitions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=77 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `closed_requisitions`
--

LOCK TABLES `closed_requisitions` WRITE;
/*!40000 ALTER TABLE `closed_requisitions` DISABLE KEYS */;
/*!40000 ALTER TABLE `closed_requisitions` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_lock_requisition_on_po
AFTER INSERT ON closed_requisitions
FOR EACH ROW
BEGIN
    UPDATE prc_requisitions 
    SET status = 'Converted to PO' 
    WHERE id = NEW.requisition_id;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `company_settings`
--

DROP TABLE IF EXISTS `company_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `company_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `company_name` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `website` varchar(150) DEFAULT NULL,
  `tin_number` varchar(100) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `company_settings`
--

LOCK TABLES `company_settings` WRITE;
/*!40000 ALTER TABLE `company_settings` DISABLE KEYS */;
INSERT INTO `company_settings` VALUES (1,'COMPANY NAME LIMITED','Kicukiro, Kigali - Rwanda','+250783673863','rpcclimited@gmail.com','mmi-cfms.co,rw','122844997','uploads/logo/1778087908_KNET1.jpg','2026-05-06 17:18:28');
/*!40000 ALTER TABLE `company_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `departments`
--

DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `departments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `dept_name` varchar(100) NOT NULL,
  `dept_code` varchar(10) DEFAULT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `departments`
--

LOCK TABLES `departments` WRITE;
/*!40000 ALTER TABLE `departments` DISABLE KEYS */;
INSERT INTO `departments` VALUES (1,'Executive Office','EXEC','Active'),(2,'Finance & Accounting','FIN','Active'),(3,'Human Resources','HR','Active'),(4,'Information Technology','IT','Active'),(5,'Procurement & Supply','PROC','Active'),(6,'Operations & Logistics','OPS','Active'),(7,'Legal & Compliance','LEGAL','Active'),(8,'Marketing & Sales','MKT','Active'),(9,'Audit & Internal Control','AUDIT','Active');
/*!40000 ALTER TABLE `departments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `documents`
--

DROP TABLE IF EXISTS `documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `doc_number` varchar(50) DEFAULT NULL,
  `doc_type` varchar(50) DEFAULT NULL,
  `title` varchar(150) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `owner_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `doc_number` (`doc_number`),
  KEY `owner_id` (`owner_id`),
  CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `documents`
--

LOCK TABLES `documents` WRITE;
/*!40000 ALTER TABLE `documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dts_audit_log`
--

DROP TABLE IF EXISTS `dts_audit_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dts_audit_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) DEFAULT NULL,
  `log_time` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dts_audit_log`
--

LOCK TABLES `dts_audit_log` WRITE;
/*!40000 ALTER TABLE `dts_audit_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `dts_audit_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dts_comments`
--

DROP TABLE IF EXISTS `dts_comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dts_comments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_no` varchar(50) NOT NULL,
  `user_id` int(11) NOT NULL,
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dts_comments`
--

LOCK TABLES `dts_comments` WRITE;
/*!40000 ALTER TABLE `dts_comments` DISABLE KEYS */;
/*!40000 ALTER TABLE `dts_comments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dts_digital_signatures`
--

DROP TABLE IF EXISTS `dts_digital_signatures`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dts_digital_signatures` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `role` varchar(100) DEFAULT NULL,
  `signature_image` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `signed_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dts_digital_signatures`
--

LOCK TABLES `dts_digital_signatures` WRITE;
/*!40000 ALTER TABLE `dts_digital_signatures` DISABLE KEYS */;
/*!40000 ALTER TABLE `dts_digital_signatures` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dts_document_versions`
--

DROP TABLE IF EXISTS `dts_document_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dts_document_versions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_id` int(11) DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `revision_comment` text DEFAULT NULL,
  `previous_status` varchar(100) DEFAULT NULL,
  `version` int(11) DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dts_document_versions`
--

LOCK TABLES `dts_document_versions` WRITE;
/*!40000 ALTER TABLE `dts_document_versions` DISABLE KEYS */;
/*!40000 ALTER TABLE `dts_document_versions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dts_documents`
--

DROP TABLE IF EXISTS `dts_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dts_documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_no` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `sender` varchar(255) DEFAULT NULL,
  `assigned_dept` varchar(100) DEFAULT NULL,
  `priority` varchar(50) DEFAULT 'Normal',
  `status` varchar(50) DEFAULT 'Pending',
  `attachment` varchar(255) DEFAULT NULL,
  `date_received` datetime DEFAULT NULL,
  `current_level` int(11) DEFAULT 1,
  `submitted_by` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `rejected_by` int(11) DEFAULT NULL,
  `final_action_date` datetime DEFAULT NULL,
  `workflow_state` varchar(50) DEFAULT 'CREATED',
  `assigned_user` int(11) DEFAULT NULL,
  `sla_deadline` datetime DEFAULT NULL,
  `priority_level` varchar(20) DEFAULT 'Normal',
  `assigned_to` int(11) DEFAULT NULL,
  `workflow_status` varchar(50) DEFAULT 'Pending',
  `version_no` int(11) DEFAULT 1,
  `parent_document_id` int(11) DEFAULT NULL,
  `revision_status` varchar(50) DEFAULT 'Original',
  `last_modified_by` int(11) DEFAULT NULL,
  `last_modified_at` datetime DEFAULT NULL,
  `director_name` varchar(255) DEFAULT NULL,
  `director_signed_at` datetime DEFAULT NULL,
  `director_signature` varchar(255) DEFAULT NULL,
  `director_remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dts_documents`
--

LOCK TABLES `dts_documents` WRITE;
/*!40000 ALTER TABLE `dts_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `dts_documents` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=``*/ /*!50003 TRIGGER trg_dts_workflow_insert
AFTER INSERT ON dts_documents
FOR EACH ROW
BEGIN

    INSERT INTO workflow_logs (
        document_id,
        action_by,
        action_type,
        comments,
        created_at
    )
    VALUES (
        NEW.id,
        NEW.submitted_by,
        'DOCUMENT_CREATED',
        'Document submitted into system',
        NOW()
    );

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=``*/ /*!50003 TRIGGER trg_dts_notifications_insert
AFTER INSERT ON dts_documents
FOR EACH ROW
BEGIN

    INSERT INTO dts_notifications (
        user_id,
        document_id,
        message,
        is_read,
        created_at
    )
    VALUES (
        IFNULL(NEW.assigned_to, 0),
        NEW.id,
        CONCAT('📄 New document assigned: ', NEW.document_no),
        0,
        NOW()
    );

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=``*/ /*!50003 TRIGGER trg_dts_notifications_update
AFTER UPDATE ON dts_documents
FOR EACH ROW
BEGIN

    -- LEVEL CHANGE
    IF NEW.current_level <> OLD.current_level THEN

        INSERT INTO dts_notifications (
            user_id,
            document_id,
            message,
            is_read,
            created_at
        )
        VALUES (
            IFNULL(NEW.assigned_to, 0),
            NEW.id,
            CONCAT('📢 Document moved to Level ', NEW.current_level),
            0,
            NOW()
        );

    END IF;

    -- STATUS CHANGE
    IF NEW.status <> OLD.status THEN

        INSERT INTO dts_notifications (
            user_id,
            document_id,
            message,
            is_read,
            created_at
        )
        VALUES (
            IFNULL(NEW.assigned_to, 0),
            NEW.id,
            CONCAT('📌 Status changed: ', NEW.status),
            0,
            NOW()
        );

    END IF;

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=``*/ /*!50003 TRIGGER trg_dts_workflow_update
AFTER UPDATE ON dts_documents
FOR EACH ROW
BEGIN

    IF OLD.current_level <> NEW.current_level THEN

        INSERT INTO dts_workflow_log (
            document_id,
            action,
            from_level,
            to_level,
            performed_by,
            comment,
            created_at
        )
        VALUES (
            NEW.id,
            'Level Changed',
            OLD.current_level,
            NEW.current_level,
            NEW.last_modified_by,
            CONCAT('Workflow moved from Level ', OLD.current_level, ' to Level ', NEW.current_level),
            NOW()
        );

    END IF;

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `dts_notifications`
--

DROP TABLE IF EXISTS `dts_notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dts_notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `document_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dts_notifications`
--

LOCK TABLES `dts_notifications` WRITE;
/*!40000 ALTER TABLE `dts_notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `dts_notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dts_workflow`
--

DROP TABLE IF EXISTS `dts_workflow`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dts_workflow` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_id` int(11) DEFAULT NULL,
  `from_user` int(11) DEFAULT NULL,
  `to_user` int(11) DEFAULT NULL,
  `action` varchar(50) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `action_date` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dts_workflow`
--

LOCK TABLES `dts_workflow` WRITE;
/*!40000 ALTER TABLE `dts_workflow` DISABLE KEYS */;
/*!40000 ALTER TABLE `dts_workflow` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dts_workflow_actions`
--

DROP TABLE IF EXISTS `dts_workflow_actions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dts_workflow_actions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_id` int(11) DEFAULT NULL,
  `action_by` int(11) DEFAULT NULL,
  `action_level` int(11) DEFAULT NULL,
  `action` varchar(50) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dts_workflow_actions`
--

LOCK TABLES `dts_workflow_actions` WRITE;
/*!40000 ALTER TABLE `dts_workflow_actions` DISABLE KEYS */;
/*!40000 ALTER TABLE `dts_workflow_actions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dts_workflow_log`
--

DROP TABLE IF EXISTS `dts_workflow_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dts_workflow_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_id` int(11) DEFAULT NULL,
  `action` varchar(100) DEFAULT NULL,
  `from_level` int(11) DEFAULT NULL,
  `to_level` int(11) DEFAULT NULL,
  `performed_by` int(11) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dts_workflow_log`
--

LOCK TABLES `dts_workflow_log` WRITE;
/*!40000 ALTER TABLE `dts_workflow_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `dts_workflow_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dts_workflow_rules`
--

DROP TABLE IF EXISTS `dts_workflow_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dts_workflow_rules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_type` varchar(100) DEFAULT NULL,
  `step_order` int(11) DEFAULT NULL,
  `role_required` varchar(100) DEFAULT NULL,
  `action` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dts_workflow_rules`
--

LOCK TABLES `dts_workflow_rules` WRITE;
/*!40000 ALTER TABLE `dts_workflow_rules` DISABLE KEYS */;
/*!40000 ALTER TABLE `dts_workflow_rules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `feedback`
--

DROP TABLE IF EXISTS `feedback`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `feedback` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(150) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `feedback`
--

LOCK TABLES `feedback` WRITE;
/*!40000 ALTER TABLE `feedback` DISABLE KEYS */;
INSERT INTO `feedback` VALUES (1,'simphen20@gmail.com','+250783673863','I would like to talk to you Developer','2026-05-11 09:30:54'),(2,'simphen20@gmail.com','+250783673863','I would like to talk to you Developer','2026-05-11 09:36:29');
/*!40000 ALTER TABLE `feedback` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `goods_received_notes`
--

DROP TABLE IF EXISTS `goods_received_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `goods_received_notes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `grn_number` varchar(50) NOT NULL,
  `grn_date` date NOT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `purchase_order_id` int(11) DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `movement_type` varchar(50) DEFAULT 'Service/Goods Receipt',
  `total_amount` decimal(18,2) DEFAULT NULL,
  `status` enum('Pending','Posted') DEFAULT 'Pending',
  `created_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `grn_number` (`grn_number`),
  KEY `supplier_id` (`supplier_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `goods_received_notes_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `goods_received_notes_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=73 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `goods_received_notes`
--

LOCK TABLES `goods_received_notes` WRITE;
/*!40000 ALTER TABLE `goods_received_notes` DISABLE KEYS */;
/*!40000 ALTER TABLE `goods_received_notes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `grn_items`
--

DROP TABLE IF EXISTS `grn_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `grn_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `grn_id` int(11) NOT NULL,
  `item_id` int(11) DEFAULT NULL,
  `service_name` varchar(255) DEFAULT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `unit_price` decimal(18,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(18,2) NOT NULL DEFAULT 0.00,
  `gl_code` varchar(20) DEFAULT NULL,
  `account_name` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `grn_id` (`grn_id`),
  CONSTRAINT `grn_items_ibfk_1` FOREIGN KEY (`grn_id`) REFERENCES `goods_received_notes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=78 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `grn_items`
--

LOCK TABLES `grn_items` WRITE;
/*!40000 ALTER TABLE `grn_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `grn_items` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_prevent_over_receive
BEFORE INSERT ON grn_items
FOR EACH ROW
BEGIN
    SET @ordered = (SELECT ordered_qty FROM purchase_order_items WHERE po_id = (SELECT purchase_order_id FROM goods_received_notes WHERE id = NEW.grn_id) AND (item_id = NEW.item_id OR service_name = NEW.service_name) LIMIT 1);
    
    IF NEW.quantity > @ordered THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Double Entry Error: Received quantity exceeds Purchase Order quantity.';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=``*/ /*!50003 TRIGGER after_grn_item_insert
AFTER INSERT ON grn_items
FOR EACH ROW
BEGIN
    DECLARE found_item_id INT;
    SET found_item_id = NEW.item_id;

    -- SELF-HEALING: If item_id is NULL, try to find it by name
    IF found_item_id IS NULL THEN
        SET found_item_id = (SELECT id FROM inventory_items WHERE item_name = NEW.service_name LIMIT 1);
    END IF;

    -- Now, only post if we actually found an ID (to avoid service-only rows)
    IF found_item_id IS NOT NULL THEN
        INSERT INTO stock_movements (
            movement_date,
            movement_type,
            item_id,
            quantity,
            unit_cost,
            reference_no,
            notes
        )
        VALUES (
            CURRENT_DATE,
            'Receipt',
            found_item_id,
            NEW.quantity,
            NEW.unit_price,
            CAST(NEW.grn_id AS CHAR),
            CONCAT('Auto-GRN: ', NEW.service_name)
        );
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `hr_advance_requests`
--

DROP TABLE IF EXISTS `hr_advance_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_advance_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `request_date` date NOT NULL,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `reason` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected','Paid') DEFAULT 'Pending',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_employee` (`employee_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_advance_requests`
--

LOCK TABLES `hr_advance_requests` WRITE;
/*!40000 ALTER TABLE `hr_advance_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_advance_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_advances`
--

DROP TABLE IF EXISTS `hr_advances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_advances` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `type` enum('Advance','Recovery') NOT NULL,
  `description` text DEFAULT NULL,
  `date_posted` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_advances`
--

LOCK TABLES `hr_advances` WRITE;
/*!40000 ALTER TABLE `hr_advances` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_advances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_attendance`
--

DROP TABLE IF EXISTS `hr_attendance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_attendance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) DEFAULT NULL,
  `attendance_date` date DEFAULT NULL,
  `check_in` time DEFAULT NULL,
  `check_out` time DEFAULT NULL,
  `status` enum('Present','Absent','Late','Half Day') DEFAULT 'Present',
  `remarks` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_attendance`
--

LOCK TABLES `hr_attendance` WRITE;
/*!40000 ALTER TABLE `hr_attendance` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_attendance` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_documents`
--

DROP TABLE IF EXISTS `hr_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `related_id` int(11) NOT NULL,
  `module` varchar(50) DEFAULT 'budget',
  `title` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_documents`
--

LOCK TABLES `hr_documents` WRITE;
/*!40000 ALTER TABLE `hr_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_employee_contracts`
--

DROP TABLE IF EXISTS `hr_employee_contracts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_employee_contracts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) DEFAULT NULL,
  `contract_title` varchar(255) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `contract_file` varchar(255) DEFAULT NULL,
  `status` enum('Active','Expired','Terminated') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_employee_contracts`
--

LOCK TABLES `hr_employee_contracts` WRITE;
/*!40000 ALTER TABLE `hr_employee_contracts` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_employee_contracts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_employee_documents`
--

DROP TABLE IF EXISTS `hr_employee_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_employee_documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `document_title` varchar(255) NOT NULL,
  `document_file` varchar(255) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `employee_id` (`employee_id`),
  CONSTRAINT `hr_employee_documents_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_employee_documents`
--

LOCK TABLES `hr_employee_documents` WRITE;
/*!40000 ALTER TABLE `hr_employee_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_employee_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_employees`
--

DROP TABLE IF EXISTS `hr_employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_employees` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` varchar(20) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `department` varchar(50) NOT NULL,
  `designation` varchar(50) NOT NULL,
  `net_salary` decimal(15,2) DEFAULT NULL,
  `net_pay` decimal(15,2) DEFAULT 0.00,
  `join_date` date NOT NULL,
  `photo` varchar(255) DEFAULT 'default_avatar.png',
  `status` varchar(20) DEFAULT 'Active',
  `gross_salary` decimal(15,2) DEFAULT 0.00,
  `housing_allowance` decimal(15,2) DEFAULT 0.00,
  `transport_allowance` decimal(15,2) DEFAULT 0.00,
  `last_paid_month` varchar(20) DEFAULT '',
  `contract_start_date` date DEFAULT NULL,
  `contract_end_date` date DEFAULT NULL,
  `contract_type` varchar(50) DEFAULT 'Permanent',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_employees`
--

LOCK TABLES `hr_employees` WRITE;
/*!40000 ALTER TABLE `hr_employees` DISABLE KEYS */;
INSERT INTO `hr_employees` VALUES (1,'EMP-001','Staff -02','staff1@company.com','001','Finance','Clinical Director',526177.00,600000.00,'2026-04-30','default_avatar.png','Active',918071.92,0.00,0.00,'May 2026',NULL,NULL,'Permanent'),(2,'EMP-002','Staff -01','staff2@company.com','002','Finance','Managing Director',442223.00,500000.00,'2026-04-30','default_avatar.png','Active',760887.26,0.00,0.00,'May 2026',NULL,NULL,'Permanent'),(3,'EMP-003','Staff -05','staff3@company.com','003','Operations','Clinic Assistant',232339.00,250000.00,'2026-04-30','default_avatar.png','Active',367932.72,0.00,0.00,'May 2026',NULL,NULL,'Permanent'),(4,'EMP -004','Staff -03','amos@gmail.com','Contract 04','Finance','Accountant',358270.00,400000.00,'2026-05-01','1777629259_Staff-04.jpg','Active',603705.94,0.00,0.00,'May 2026',NULL,NULL,'Permanent'),(5,'EMP -005','Staff -04','isack@gmail.com','0782412300','Operations','Clinic Assistant',450000.00,0.00,'2026-05-01','default_avatar.png','Active',775449.37,155090.05,232635.07,'',NULL,NULL,'Permanent'),(6,'EMP -006','Staff -07','nantume@gmail.com','0783542185','Administration','Receptionist',300000.00,0.00,'2026-05-01','default_avatar.png','Active',494611.36,0.00,0.00,'',NULL,NULL,'Permanent'),(7,'EMP -007','Staff -06','marry@gmail.com','0788415210','Administration','Cleaner',200001.00,0.00,'2026-05-02','default_avatar.png','Active',307386.79,0.00,0.00,'','2026-05-02','2029-05-31','Permanent');
/*!40000 ALTER TABLE `hr_employees` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_exit_clearance`
--

DROP TABLE IF EXISTS `hr_exit_clearance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_exit_clearance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) DEFAULT NULL,
  `clearance_item` varchar(255) DEFAULT NULL,
  `cleared_by` varchar(100) DEFAULT NULL,
  `status` enum('Pending','Cleared') DEFAULT 'Pending',
  `remarks` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_exit_clearance`
--

LOCK TABLES `hr_exit_clearance` WRITE;
/*!40000 ALTER TABLE `hr_exit_clearance` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_exit_clearance` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_hr_transactions`
--

DROP TABLE IF EXISTS `hr_hr_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_hr_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) DEFAULT NULL,
  `type` enum('Overtime','Casual','Penalty') DEFAULT NULL,
  `amount` decimal(15,2) DEFAULT NULL,
  `gl_debit` int(11) DEFAULT NULL,
  `gl_credit` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `transaction_date` date DEFAULT NULL,
  `posted_to_gl` enum('No','Yes') DEFAULT 'No',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_hr_transactions`
--

LOCK TABLES `hr_hr_transactions` WRITE;
/*!40000 ALTER TABLE `hr_hr_transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_hr_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_leave_requests`
--

DROP TABLE IF EXISTS `hr_leave_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_leave_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) DEFAULT NULL,
  `leave_type_id` int(11) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `approved_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_leave_requests`
--

LOCK TABLES `hr_leave_requests` WRITE;
/*!40000 ALTER TABLE `hr_leave_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_leave_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_leave_types`
--

DROP TABLE IF EXISTS `hr_leave_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_leave_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `paid` enum('Yes','No') DEFAULT 'Yes',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_leave_types`
--

LOCK TABLES `hr_leave_types` WRITE;
/*!40000 ALTER TABLE `hr_leave_types` DISABLE KEYS */;
INSERT INTO `hr_leave_types` VALUES (1,'Sick Leave',NULL);
/*!40000 ALTER TABLE `hr_leave_types` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_overtime_requests`
--

DROP TABLE IF EXISTS `hr_overtime_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_overtime_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `request_date` date NOT NULL,
  `hours` decimal(10,2) NOT NULL DEFAULT 0.00,
  `claim_amount` decimal(15,2) DEFAULT 0.00,
  `reason` text DEFAULT NULL,
  `status` varchar(20) DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_overtime_employee` (`employee_id`),
  CONSTRAINT `fk_overtime_employee` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_overtime_requests`
--

LOCK TABLES `hr_overtime_requests` WRITE;
/*!40000 ALTER TABLE `hr_overtime_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_overtime_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_payments`
--

DROP TABLE IF EXISTS `hr_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `payment_month` varchar(20) DEFAULT NULL,
  `gross_salary` decimal(15,2) DEFAULT NULL,
  `advance_deduction` decimal(15,2) DEFAULT NULL,
  `net_payout` decimal(15,2) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `gl_account` varchar(10) DEFAULT NULL,
  `paid_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_payments`
--

LOCK TABLES `hr_payments` WRITE;
/*!40000 ALTER TABLE `hr_payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_staff`
--

DROP TABLE IF EXISTS `hr_staff`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_staff` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `staff_id` varchar(20) DEFAULT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `department` varchar(50) DEFAULT NULL,
  `designation` varchar(50) DEFAULT NULL,
  `basic_salary` decimal(15,2) DEFAULT NULL,
  `bank_account` varchar(50) DEFAULT NULL,
  `status` enum('Active','Suspended','Terminated') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `staff_id` (`staff_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_staff`
--

LOCK TABLES `hr_staff` WRITE;
/*!40000 ALTER TABLE `hr_staff` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_staff` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ifrs17_groups`
--

DROP TABLE IF EXISTS `ifrs17_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ifrs17_groups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `group_id` varchar(50) NOT NULL,
  `model_type` enum('BBA','VFA','PAA') DEFAULT 'BBA',
  `pvfcf` decimal(15,2) DEFAULT 0.00,
  `risk_adj` decimal(15,2) DEFAULT 0.00,
  `csm` decimal(15,2) DEFAULT 0.00,
  `status` varchar(20) DEFAULT 'Balanced',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ifrs17_groups`
--

LOCK TABLES `ifrs17_groups` WRITE;
/*!40000 ALTER TABLE `ifrs17_groups` DISABLE KEYS */;
/*!40000 ALTER TABLE `ifrs17_groups` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ifrs_contracts`
--

DROP TABLE IF EXISTS `ifrs_contracts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ifrs_contracts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `contract_number` varchar(50) NOT NULL,
  `member_id` int(11) DEFAULT NULL,
  `portfolio_id` int(11) DEFAULT NULL,
  `cohort_year` year(4) NOT NULL,
  `profitability` enum('onerous','non-onerous','remaining') NOT NULL,
  `measurement_model` enum('GMM','PAA','VFA') DEFAULT 'GMM',
  `inception_date` date NOT NULL,
  `coverage_end_date` date NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `contract_number` (`contract_number`),
  KEY `portfolio_id` (`portfolio_id`),
  KEY `idx_ifrs_contract` (`contract_number`),
  CONSTRAINT `ifrs_contracts_ibfk_1` FOREIGN KEY (`portfolio_id`) REFERENCES `ifrs_portfolios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ifrs_contracts`
--

LOCK TABLES `ifrs_contracts` WRITE;
/*!40000 ALTER TABLE `ifrs_contracts` DISABLE KEYS */;
/*!40000 ALTER TABLE `ifrs_contracts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ifrs_csm_rollforward`
--

DROP TABLE IF EXISTS `ifrs_csm_rollforward`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ifrs_csm_rollforward` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `contract_id` int(11) NOT NULL,
  `reporting_period` date NOT NULL,
  `opening_csm` decimal(18,2) DEFAULT NULL,
  `interest_accrual` decimal(18,2) DEFAULT NULL,
  `new_contracts` decimal(18,2) DEFAULT NULL,
  `release_to_revenue` decimal(18,2) DEFAULT NULL,
  `changes_in_assumptions` decimal(18,2) DEFAULT NULL,
  `closing_csm` decimal(18,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `contract_id` (`contract_id`),
  CONSTRAINT `ifrs_csm_rollforward_ibfk_1` FOREIGN KEY (`contract_id`) REFERENCES `ifrs_contracts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ifrs_csm_rollforward`
--

LOCK TABLES `ifrs_csm_rollforward` WRITE;
/*!40000 ALTER TABLE `ifrs_csm_rollforward` DISABLE KEYS */;
/*!40000 ALTER TABLE `ifrs_csm_rollforward` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ifrs_fulfilment_cashflows`
--

DROP TABLE IF EXISTS `ifrs_fulfilment_cashflows`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ifrs_fulfilment_cashflows` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `contract_id` int(11) NOT NULL,
  `estimate_date` date NOT NULL,
  `cashflow_type` enum('premium_in','claim_out','expense') NOT NULL,
  `undiscounted_amount` decimal(18,2) NOT NULL,
  `discount_rate` decimal(6,4) DEFAULT NULL,
  `present_value` decimal(18,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `contract_id` (`contract_id`),
  CONSTRAINT `ifrs_fulfilment_cashflows_ibfk_1` FOREIGN KEY (`contract_id`) REFERENCES `ifrs_contracts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ifrs_fulfilment_cashflows`
--

LOCK TABLES `ifrs_fulfilment_cashflows` WRITE;
/*!40000 ALTER TABLE `ifrs_fulfilment_cashflows` DISABLE KEYS */;
/*!40000 ALTER TABLE `ifrs_fulfilment_cashflows` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ifrs_portfolios`
--

DROP TABLE IF EXISTS `ifrs_portfolios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ifrs_portfolios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `portfolio_name` varchar(100) NOT NULL,
  `risk_type` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ifrs_portfolios`
--

LOCK TABLES `ifrs_portfolios` WRITE;
/*!40000 ALTER TABLE `ifrs_portfolios` DISABLE KEYS */;
/*!40000 ALTER TABLE `ifrs_portfolios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inv_assets`
--

DROP TABLE IF EXISTS `inv_assets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inv_assets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `asset_name` varchar(255) NOT NULL,
  `asset_type` varchar(100) NOT NULL,
  `principal_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `maturity_date` date DEFAULT NULL,
  `interest_rate` decimal(5,2) DEFAULT 0.00,
  `status` varchar(20) DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inv_assets`
--

LOCK TABLES `inv_assets` WRITE;
/*!40000 ALTER TABLE `inv_assets` DISABLE KEYS */;
/*!40000 ALTER TABLE `inv_assets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_items`
--

DROP TABLE IF EXISTS `inventory_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_id` int(11) DEFAULT NULL,
  `item_code` varchar(50) NOT NULL,
  `item_name` varchar(150) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `sub_category` varchar(100) DEFAULT NULL,
  `unit` varchar(20) DEFAULT NULL,
  `quantity` decimal(12,2) DEFAULT 0.00,
  `unit_cost` decimal(18,2) DEFAULT NULL,
  `gl_code` varchar(20) DEFAULT '11001',
  `valuation_method` enum('FIFO','Weighted_Average') DEFAULT 'Weighted_Average',
  `reorder_level` int(11) DEFAULT 10,
  PRIMARY KEY (`id`),
  UNIQUE KEY `item_code` (`item_code`),
  UNIQUE KEY `item_code_2` (`item_code`),
  KEY `fk_item_category` (`category_id`),
  CONSTRAINT `fk_item_category` FOREIGN KEY (`category_id`) REFERENCES `stock_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_items`
--

LOCK TABLES `inventory_items` WRITE;
/*!40000 ALTER TABLE `inventory_items` DISABLE KEYS */;
INSERT INTO `inventory_items` VALUES (4,8,'MED*001','soap','Cleaning Supplies','Consummables','Pcs',-28.00,2500.00,'11001','Weighted_Average',10),(5,6,'MED 002','Pen','Office Stationary','Consummables','Box',-15.00,5000.00,'11001','Weighted_Average',10),(6,6,'MED 003','Rim of Paper','Office Stationary','Consummables','Rim',-8.00,4500.00,'11001','Weighted_Average',10);
/*!40000 ALTER TABLE `inventory_items` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_audit_inventory_update
AFTER UPDATE ON inventory_items
FOR EACH ROW
BEGIN
    INSERT INTO audit_log (user_id, action, table_name, record_id, old_values, new_values)
    VALUES (
        NULL, -- System automated
        'QUANTITY_CHANGE',
        'inventory_items',
        NEW.id,
        JSON_OBJECT('qty', OLD.quantity, 'cost', OLD.unit_cost),
        JSON_OBJECT('qty', NEW.quantity, 'cost', NEW.unit_cost)
    );
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `investments`
--

DROP TABLE IF EXISTS `investments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `investments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `investment_type` enum('Bonds','Equities','Deposits','Real_Estate') NOT NULL,
  `description` varchar(200) DEFAULT NULL,
  `acquisition_date` date DEFAULT NULL,
  `amount` decimal(18,2) DEFAULT NULL,
  `current_value` decimal(18,2) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `investments`
--

LOCK TABLES `investments` WRITE;
/*!40000 ALTER TABLE `investments` DISABLE KEYS */;
/*!40000 ALTER TABLE `investments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `journal_entries`
--

DROP TABLE IF EXISTS `journal_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `journal_entries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transaction_date` date DEFAULT NULL,
  `gl_code` varchar(20) DEFAULT NULL,
  `account_name` varchar(100) DEFAULT NULL,
  `debit` decimal(15,2) DEFAULT 0.00,
  `credit` decimal(15,2) DEFAULT 0.00,
  `reference` varchar(50) DEFAULT NULL,
  `transaction_type` varchar(20) DEFAULT 'Sales',
  `description` text DEFAULT NULL,
  `member_id` int(11) DEFAULT NULL,
  `full_name` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `journal_entries`
--

LOCK TABLES `journal_entries` WRITE;
/*!40000 ALTER TABLE `journal_entries` DISABLE KEYS */;
/*!40000 ALTER TABLE `journal_entries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `journal_lines`
--

DROP TABLE IF EXISTS `journal_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `journal_lines` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `journal_id` int(11) NOT NULL,
  `account_id` int(11) NOT NULL,
  `gl_code` varchar(20) DEFAULT NULL,
  `account_name` varchar(100) DEFAULT NULL,
  `debit` decimal(18,2) DEFAULT 0.00,
  `credit` decimal(18,2) DEFAULT 0.00,
  `description` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `journal_id` (`journal_id`),
  KEY `account_id` (`account_id`),
  CONSTRAINT `journal_lines_ibfk_1` FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`) ON DELETE CASCADE,
  CONSTRAINT `journal_lines_ibfk_2` FOREIGN KEY (`account_id`) REFERENCES `chart_of_accounts` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `journal_lines`
--

LOCK TABLES `journal_lines` WRITE;
/*!40000 ALTER TABLE `journal_lines` DISABLE KEYS */;
/*!40000 ALTER TABLE `journal_lines` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `journals`
--

DROP TABLE IF EXISTS `journals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `journals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reference` varchar(100) DEFAULT NULL,
  `journal_date` date NOT NULL,
  `journal_reference` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `period` varchar(7) NOT NULL,
  `initiated_by` int(11) NOT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `confirmed_by` int(11) DEFAULT NULL,
  `status` enum('draft','initiated','processed','verified','confirmed','posted','rejected') DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `journal_reference` (`journal_reference`),
  KEY `initiated_by` (`initiated_by`),
  KEY `processed_by` (`processed_by`),
  KEY `verified_by` (`verified_by`),
  KEY `confirmed_by` (`confirmed_by`),
  KEY `idx_journal_date` (`journal_date`),
  KEY `idx_journal_status` (`status`),
  CONSTRAINT `journals_ibfk_1` FOREIGN KEY (`initiated_by`) REFERENCES `users` (`id`),
  CONSTRAINT `journals_ibfk_2` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`),
  CONSTRAINT `journals_ibfk_3` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`),
  CONSTRAINT `journals_ibfk_4` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `journals`
--

LOCK TABLES `journals` WRITE;
/*!40000 ALTER TABLE `journals` DISABLE KEYS */;
/*!40000 ALTER TABLE `journals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `members_clients`
--

DROP TABLE IF EXISTS `members_clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `members_clients` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_number` varchar(50) DEFAULT NULL,
  `full_name` varchar(255) DEFAULT NULL,
  `contribution_balance` decimal(15,2) DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `member_number` (`member_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `members_clients`
--

LOCK TABLES `members_clients` WRITE;
/*!40000 ALTER TABLE `members_clients` DISABLE KEYS */;
/*!40000 ALTER TABLE `members_clients` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mmi_settings`
--

DROP TABLE IF EXISTS `mmi_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mmi_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `org_name` varchar(100) DEFAULT 'Military Medical Insurance',
  `logo_path` varchar(255) DEFAULT 'assets/images/logo.jpg',
  `primary_color` varchar(7) DEFAULT '#00BFFF',
  `accent_color` varchar(7) DEFAULT '#20B2AA',
  `email_from` varchar(100) DEFAULT 'no-reply@mmi.rw',
  `backup_path` varchar(255) DEFAULT '../backups/',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mmi_settings`
--

LOCK TABLES `mmi_settings` WRITE;
/*!40000 ALTER TABLE `mmi_settings` DISABLE KEYS */;
INSERT INTO `mmi_settings` VALUES (1,'Military Medical Insurance','assets/images/logo.jpg','#00BFFF','#20B2AA','no-reply@mmi.rw','../backups/','2026-03-28 21:34:42');
/*!40000 ALTER TABLE `mmi_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `type` enum('registration','transaction','approval','rejection','backup','system') NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `is_sent` tinyint(1) DEFAULT 0,
  `sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notification_user` (`user_id`,`is_read`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `oc_invoice_staging`
--

DROP TABLE IF EXISTS `oc_invoice_staging`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `oc_invoice_staging` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `openclinic_invoice_id` varchar(50) NOT NULL,
  `invoice_number` varchar(50) DEFAULT NULL,
  `invoice_date` datetime DEFAULT NULL,
  `patient_uid` varchar(25) DEFAULT NULL,
  `total_amount` decimal(18,2) DEFAULT NULL,
  `balance` decimal(18,2) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `raw_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_data`)),
  `sync_status` enum('PENDING','SUCCESS','FAILED') DEFAULT 'PENDING',
  `error_message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `processed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_oc_invoice` (`openclinic_invoice_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `oc_invoice_staging`
--

LOCK TABLES `oc_invoice_staging` WRITE;
/*!40000 ALTER TABLE `oc_invoice_staging` DISABLE KEYS */;
/*!40000 ALTER TABLE `oc_invoice_staging` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `oc_prestation_mapping`
--

DROP TABLE IF EXISTS `oc_prestation_mapping`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `oc_prestation_mapping` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `openclinic_prestationuid` varchar(50) NOT NULL,
  `mmi_service_id` int(11) DEFAULT NULL,
  `mmi_gl_code` varchar(20) DEFAULT NULL,
  `last_sync_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_oc_prestation` (`openclinic_prestationuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `oc_prestation_mapping`
--

LOCK TABLES `oc_prestation_mapping` WRITE;
/*!40000 ALTER TABLE `oc_prestation_mapping` DISABLE KEYS */;
/*!40000 ALTER TABLE `oc_prestation_mapping` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `oc_sync_log`
--

DROP TABLE IF EXISTS `oc_sync_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `oc_sync_log` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `source_table` varchar(50) DEFAULT NULL,
  `source_id` varchar(50) DEFAULT NULL,
  `action` varchar(20) DEFAULT NULL,
  `sync_status` enum('PENDING','SUCCESS','FAILED') DEFAULT 'PENDING',
  `error_message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `processed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`sync_status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `oc_sync_log`
--

LOCK TABLES `oc_sync_log` WRITE;
/*!40000 ALTER TABLE `oc_sync_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `oc_sync_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `openclinic_billing_sync`
--

DROP TABLE IF EXISTS `openclinic_billing_sync`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `openclinic_billing_sync` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `oc_invoice_number` varchar(50) NOT NULL,
  `patient_id` varchar(50) DEFAULT NULL,
  `patient_name` varchar(150) DEFAULT NULL,
  `total_billed` decimal(18,2) NOT NULL,
  `patient_contribution` decimal(18,2) DEFAULT 0.00,
  `insurance_contribution` decimal(18,2) DEFAULT 0.00,
  `insurance_company` varchar(100) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_amount` decimal(18,2) DEFAULT 0.00,
  `transaction_date` date NOT NULL,
  `status` enum('pending','processed','error') DEFAULT 'pending',
  `error_message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `processed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_oc_invoice` (`oc_invoice_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `openclinic_billing_sync`
--

LOCK TABLES `openclinic_billing_sync` WRITE;
/*!40000 ALTER TABLE `openclinic_billing_sync` DISABLE KEYS */;
/*!40000 ALTER TABLE `openclinic_billing_sync` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payroll_runs`
--

DROP TABLE IF EXISTS `payroll_runs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payroll_runs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `month_year` varchar(7) DEFAULT NULL,
  `status` enum('Draft','Verified','Approved') DEFAULT 'Draft',
  `total_debit` decimal(15,2) DEFAULT NULL,
  `total_credit` decimal(15,2) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payroll_runs`
--

LOCK TABLES `payroll_runs` WRITE;
/*!40000 ALTER TABLE `payroll_runs` DISABLE KEYS */;
/*!40000 ALTER TABLE `payroll_runs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `prc_requisitions`
--

DROP TABLE IF EXISTS `prc_requisitions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `prc_requisitions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `req_no` varchar(50) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL,
  `estimated_cost` decimal(15,2) NOT NULL,
  `department` varchar(100) NOT NULL,
  `type` enum('goods','service','fixed_asset') NOT NULL DEFAULT 'goods',
  `status` varchar(50) DEFAULT 'Pending',
  `requested_by` int(11) DEFAULT NULL,
  `date_requested` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=104 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `prc_requisitions`
--

LOCK TABLES `prc_requisitions` WRITE;
/*!40000 ALTER TABLE `prc_requisitions` DISABLE KEYS */;
/*!40000 ALTER TABLE `prc_requisitions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_order_items`
--

DROP TABLE IF EXISTS `purchase_order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `purchase_order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `po_id` int(11) NOT NULL,
  `po_number` varchar(50) DEFAULT NULL,
  `item_id` int(11) DEFAULT NULL,
  `service_name` varchar(255) DEFAULT NULL,
  `ordered_qty` decimal(12,2) NOT NULL,
  `unit_price` decimal(18,2) NOT NULL,
  `line_total` decimal(18,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `po_id` (`po_id`),
  KEY `idx_po_number` (`po_number`),
  CONSTRAINT `purchase_order_items_ibfk_1` FOREIGN KEY (`po_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=81 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_order_items`
--

LOCK TABLES `purchase_order_items` WRITE;
/*!40000 ALTER TABLE `purchase_order_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchase_order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_orders`
--

DROP TABLE IF EXISTS `purchase_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `purchase_orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `po_line_id` int(11) DEFAULT NULL,
  `requisition_id` int(11) DEFAULT NULL,
  `po_number` varchar(50) NOT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `item_name` varchar(255) DEFAULT NULL,
  `quantity` decimal(12,2) DEFAULT NULL,
  `unit_price` decimal(18,2) DEFAULT NULL,
  `line_total` decimal(18,2) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `type` enum('goods','service','fixed_asset') NOT NULL DEFAULT 'goods',
  `order_date` date NOT NULL,
  `delivery_date` date DEFAULT NULL,
  `status` enum('Draft','Approved','Received','Invoiced') DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `supplier_id` (`supplier_id`),
  KEY `created_by` (`created_by`),
  KEY `idx_requisition` (`requisition_id`),
  CONSTRAINT `purchase_orders_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `purchase_orders_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=85 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_orders`
--

LOCK TABLES `purchase_orders` WRITE;
/*!40000 ALTER TABLE `purchase_orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchase_orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_permissions`
--

DROP TABLE IF EXISTS `role_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_permissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role_id` int(11) DEFAULT NULL,
  `module` varchar(100) DEFAULT NULL,
  `can_view` tinyint(4) DEFAULT 0,
  `can_create` tinyint(4) DEFAULT 0,
  `can_edit` tinyint(4) DEFAULT 0,
  `can_delete` tinyint(4) DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_permissions`
--

LOCK TABLES `role_permissions` WRITE;
/*!40000 ALTER TABLE `role_permissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `role_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role_name` varchar(60) NOT NULL,
  `approval_level` tinyint(4) NOT NULL DEFAULT 1,
  `permissions` longtext NOT NULL COMMENT 'JSON array of permissions',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_name` (`role_name`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Stores system access levels and functional permissions';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'Admin',4,'[\"all\"]','Full access','2026-03-28 21:34:42'),(2,'Managing Director',4,'[\"approve_high\",\"view_reports\"]','High approval','2026-03-28 21:34:42'),(3,'Finance_Officer',3,'[\"gl_post\",\"ifrs17_view\",\"verify\"]','Verification','2026-03-28 21:34:42'),(4,'Initiator',1,'[\"create\",\"initiate\"]','Initiation','2026-03-28 21:34:42'),(5,'Finance Manager',3,'[\"gl_post\",\"ifrs17_view\",\"verify\",\"approve_high\"]','CFO / Finance Department','2026-03-29 14:05:02'),(6,'Accountant',2,'[\"gl_post\",\"record\",\"verify\"]','Financial Accounting & GL','2026-03-29 14:05:02'),(7,'Procurement Officer',2,'[\"procurement\",\"verify\"]','Procurement & Stores','2026-03-29 14:05:02'),(8,'Claims Officer',2,'[\"claims_process\",\"verify\"]','Medical & Claims Department','2026-03-29 14:05:02'),(9,'Sales Officer',1,'[\"record\",\"initiate\"]','Sales & Marketing','2026-03-29 14:05:02'),(10,'Storekeeper',1,'[\"stock_record\",\"initiate\"]','Stores & Inventory','2026-03-29 14:05:02'),(11,'HR Officer',2,'[\"hr_manage\",\"verify\"]','Human Resources','2026-03-29 14:05:02'),(12,'Viewer',1,'[\"view_reports\"]','Read-only access','2026-03-29 14:05:02');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales_invoice_items`
--

DROP TABLE IF EXISTS `sales_invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sales_invoice_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `invoice_id` int(11) NOT NULL,
  `item_description` text DEFAULT NULL,
  `quantity` decimal(18,2) DEFAULT NULL,
  `unit_price` decimal(18,2) DEFAULT NULL,
  `total_amount` decimal(18,2) DEFAULT NULL,
  `revenue_account` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_invoice_items`
--

LOCK TABLES `sales_invoice_items` WRITE;
/*!40000 ALTER TABLE `sales_invoice_items` DISABLE KEYS */;
INSERT INTO `sales_invoice_items` VALUES (4,7,'Consultancy Services',1.00,20000000.00,20000000.00,'41100','2026-05-07 07:24:49'),(5,143,'General services',1.00,12500000.00,12500000.00,'41110','2026-05-15 19:32:44');
/*!40000 ALTER TABLE `sales_invoice_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales_invoices`
--

DROP TABLE IF EXISTS `sales_invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sales_invoices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(50) DEFAULT NULL,
  `invoice_date` date DEFAULT NULL,
  `member_id` int(11) DEFAULT NULL,
  `amount` decimal(15,2) DEFAULT NULL,
  `grand_total` decimal(15,2) DEFAULT NULL,
  `balance_due` decimal(15,2) DEFAULT NULL,
  `invoice_status` varchar(20) DEFAULT 'Unpaid',
  `description` text DEFAULT NULL,
  `created_by` int(11) DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_number` (`invoice_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_invoices`
--

LOCK TABLES `sales_invoices` WRITE;
/*!40000 ALTER TABLE `sales_invoices` DISABLE KEYS */;
/*!40000 ALTER TABLE `sales_invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_advances`
--

DROP TABLE IF EXISTS `staff_advances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_advances` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `request_date` date NOT NULL,
  `status` enum('Pending','Approved','Deducted') DEFAULT 'Approved',
  `description` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `employee_id` (`employee_id`),
  CONSTRAINT `staff_advances_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_advances`
--

LOCK TABLES `staff_advances` WRITE;
/*!40000 ALTER TABLE `staff_advances` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_advances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_categories`
--

DROP TABLE IF EXISTS `stock_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_name` varchar(100) NOT NULL,
  `category_type` enum('Goods','Service','Fixed Asset') DEFAULT 'Goods',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_categories`
--

LOCK TABLES `stock_categories` WRITE;
/*!40000 ALTER TABLE `stock_categories` DISABLE KEYS */;
INSERT INTO `stock_categories` VALUES (5,'Medical Supplies','Goods','Clinical consumables, medicine, and surgical tools','2026-04-22 08:46:10','2026-04-22 08:46:10'),(6,'Office Stationary','Goods','Paper, pens, toner, and general office supplies','2026-04-22 08:46:10','2026-04-22 08:46:10'),(7,'Other Consumable Items','Goods','General use items that are depleted upon use','2026-04-22 08:46:10','2026-04-22 08:46:10'),(8,'Cleaning Supplies','Goods','Detergents, disinfectants, and janitorial tools','2026-04-22 08:56:53','2026-04-22 08:56:53');
/*!40000 ALTER TABLE `stock_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_issue_notes`
--

DROP TABLE IF EXISTS `stock_issue_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_issue_notes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `issue_number` varchar(50) NOT NULL,
  `issue_date` date NOT NULL,
  `requisition_id` int(11) DEFAULT NULL,
  `issued_by` int(11) DEFAULT NULL,
  `received_by` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `issue_number` (`issue_number`),
  KEY `requisition_id` (`requisition_id`),
  CONSTRAINT `stock_issue_notes_ibfk_1` FOREIGN KEY (`requisition_id`) REFERENCES `stock_requisitions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_issue_notes`
--

LOCK TABLES `stock_issue_notes` WRITE;
/*!40000 ALTER TABLE `stock_issue_notes` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_issue_notes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_movements`
--

DROP TABLE IF EXISTS `stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_movements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `movement_date` date NOT NULL,
  `movement_type` enum('Receipt','Issue','Transfer','Adjustment','WriteOff') NOT NULL,
  `item_id` int(11) NOT NULL,
  `quantity` decimal(12,2) NOT NULL,
  `unit_cost` decimal(18,2) DEFAULT NULL,
  `reference` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `reference_no` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `item_id` (`item_id`),
  KEY `created_by` (`created_by`),
  KEY `idx_stock_date` (`movement_date`),
  CONSTRAINT `stock_movements_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `inventory_items` (`id`),
  CONSTRAINT `stock_movements_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=73 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_movements`
--

LOCK TABLES `stock_movements` WRITE;
/*!40000 ALTER TABLE `stock_movements` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_requisitions`
--

DROP TABLE IF EXISTS `stock_requisitions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_requisitions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `requisition_number` varchar(50) NOT NULL,
  `requisition_date` date NOT NULL,
  `requested_by` int(11) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `item_id` int(11) DEFAULT NULL,
  `quantity` decimal(15,2) DEFAULT NULL,
  `status` enum('Pending','Approved','Issued','Rejected') DEFAULT 'Pending',
  PRIMARY KEY (`id`),
  UNIQUE KEY `requisition_number` (`requisition_number`),
  KEY `requested_by` (`requested_by`),
  CONSTRAINT `stock_requisitions_ibfk_1` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_requisitions`
--

LOCK TABLES `stock_requisitions` WRITE;
/*!40000 ALTER TABLE `stock_requisitions` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_requisitions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `suppliers`
--

DROP TABLE IF EXISTS `suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `supplier_code` varchar(50) DEFAULT NULL,
  `supplier_name` varchar(150) NOT NULL,
  `gl_account_code` varchar(20) DEFAULT NULL,
  `gl_account_name` varchar(100) DEFAULT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `service_offered` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `supplier_code` (`supplier_code`),
  KEY `gl_account_code` (`gl_account_code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `suppliers`
--

LOCK TABLES `suppliers` WRITE;
/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
INSERT INTO `suppliers` VALUES (1,'V001','XXL LIMITED','21110','Trade Payables','John Doe','0788415210','hdoe@gmail.com','soap supplier','Kasubi Zone III'),(2,'002','Aman Limited','21120','Accrued Expenses','Alex Okello','0784124541','Aman@gmail.com','Omo',''),(3,'SUP*003','Morgan limited','2110','Payables','Richard','07881245141','richard@gmail.com','Chairs supplier','Kimironko - Kigali');
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_config`
--

DROP TABLE IF EXISTS `system_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `system_config` (
  `config_key` varchar(50) NOT NULL,
  `config_value` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`config_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_config`
--

LOCK TABLES `system_config` WRITE;
/*!40000 ALTER TABLE `system_config` DISABLE KEYS */;
INSERT INTO `system_config` VALUES ('stock_valuation_method','FIFO','Stock valuation method used across all inventory reports and forms','2026-05-04 08:24:07');
/*!40000 ALTER TABLE `system_config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tax_rates`
--

DROP TABLE IF EXISTS `tax_rates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tax_rates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tax_name` varchar(100) DEFAULT NULL,
  `tax_rate` decimal(10,2) DEFAULT NULL,
  `tax_account_code` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tax_rates`
--

LOCK TABLES `tax_rates` WRITE;
/*!40000 ALTER TABLE `tax_rates` DISABLE KEYS */;
INSERT INTO `tax_rates` VALUES (10,'VAT 18%',18.00,'21370','Value Added Tax'),(11,'Withholding Tax 15%',15.00,'21380','Withholding Tax Liability'),(12,'Withholding Tax 3%',3.00,'21390','Withholding Tax Liability'),(13,'Other Taxes',0.00,'21395','Other Tax Liabilities'),(14,'No Tax',0.00,NULL,'No Tax Applied'),(15,'Corporation Tax',28.00,'21499','Corporate income tax provision');
/*!40000 ALTER TABLE `tax_rates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `responsibility` varchar(150) DEFAULT NULL,
  `role_id` int(11) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `employee_id` int(11) DEFAULT NULL,
  `full_name` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `employee_id` (`employee_id`),
  UNIQUE KEY `uq_employee_user` (`employee_id`),
  KEY `fk_user_role` (`role_id`),
  CONSTRAINT `fk_user_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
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

-- Dump completed on 2026-05-16 19:06:53
