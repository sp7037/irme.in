-- Central lead production migration bundle.
-- Select the live production database in phpMyAdmin before running.
-- Compatible with MariaDB 10.4. Additive only for seo_leads.
--
-- Do not run this until:
--   1. A full production DB backup has been downloaded.
--   2. database/production_checks/check_central_lead_schema_before_deployment.sql
--      has been run and saved.
--   3. The center.id precondition is PASS. If center.id is not AUTO_INCREMENT,
--      stop; the current center-registration linkage is NOT production-ready.
--
-- This script does not DROP, TRUNCATE, delete, or insert local test records.
-- It does not add a UNIQUE constraint on reference_no.
-- It creates center-registration idempotency storage and conditionally fixes
-- center.id only when production preconditions are clean.

-- ---------------------------------------------------------------------
-- Initial pre-checks: review before continuing.
-- ---------------------------------------------------------------------
SELECT 'selected_database' AS check_name, DATABASE() AS value;
SELECT 'database_version' AS check_name, VERSION() AS value;

SELECT
  'center_id_auto_increment_precondition' AS check_name,
  CASE
    WHEN c.column_name IS NULL THEN 'MISSING_CENTER_ID'
    WHEN c.column_key = 'PRI' AND c.extra LIKE '%auto_increment%' THEN 'PASS'
    ELSE 'FAIL_STOP_BEFORE_CENTER_DEPLOYMENT'
  END AS status,
  c.column_type,
  c.column_key,
  c.extra
FROM information_schema.columns AS c
WHERE c.table_schema = DATABASE()
  AND c.table_name = 'center'
  AND c.column_name = 'id';

SELECT
  'center_id_zero_rows' AS check_name,
  COUNT(*) AS rows_found
FROM center
WHERE id = 0;

SELECT
  'center_duplicate_ids' AS check_name,
  id,
  COUNT(*) AS rows_found
FROM center
GROUP BY id
HAVING COUNT(*) > 1;

DELIMITER //
CREATE PROCEDURE central_lead_fix_center_id_if_safe()
BEGIN
  DECLARE zero_rows INT DEFAULT 0;
  DECLARE duplicate_ids INT DEFAULT 0;
  DECLARE has_primary_id INT DEFAULT 0;
  DECLARE has_auto_increment INT DEFAULT 0;

  SELECT COUNT(*) INTO zero_rows FROM center WHERE id = 0;
  SELECT COUNT(*) INTO duplicate_ids FROM (
    SELECT id FROM center GROUP BY id HAVING COUNT(*) > 1
  ) AS d;
  SELECT COUNT(*) INTO has_primary_id
  FROM information_schema.statistics
  WHERE table_schema = DATABASE()
    AND table_name = 'center'
    AND index_name = 'PRIMARY'
    AND column_name = 'id';
  SELECT COUNT(*) INTO has_auto_increment
  FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'center'
    AND column_name = 'id'
    AND extra LIKE '%auto_increment%';

  IF zero_rows > 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'STOP: center.id has id=0 rows; remediate manually before migration';
  ELSEIF duplicate_ids > 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'STOP: center.id has duplicate values; remediate manually before migration';
  ELSEIF has_primary_id = 0 THEN
    ALTER TABLE center
      MODIFY COLUMN id INT(11) NOT NULL AUTO_INCREMENT,
      ADD PRIMARY KEY (id);
  ELSEIF has_auto_increment = 0 THEN
    ALTER TABLE center
      MODIFY COLUMN id INT(11) NOT NULL AUTO_INCREMENT;
  END IF;
END//
DELIMITER ;

CALL central_lead_fix_center_id_if_safe();
DROP PROCEDURE central_lead_fix_center_id_if_safe;

ALTER TABLE center
  ADD INDEX IF NOT EXISTS idx_center_repeat_guard (mobile, email, traningpartner, created);

CREATE TABLE IF NOT EXISTS center_registration_submissions (
  id INT NOT NULL AUTO_INCREMENT,
  token_hash CHAR(64) NOT NULL,
  session_id VARCHAR(128) NULL,
  center_id INT NULL,
  status ENUM('pending','consumed') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  consumed_at DATETIME NULL,
  updated_at DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_center_registration_token_hash (token_hash),
  KEY idx_center_registration_center_id (center_id),
  KEY idx_center_registration_status_created (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 1. Create seo_leads if production does not have it yet.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `seo_leads` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `mobile` VARCHAR(20) NOT NULL,
  `email` VARCHAR(190) NULL,
  `source` VARCHAR(100) NOT NULL DEFAULT 'seo_page',
  `form_context` VARCHAR(100) NULL,
  `cta_location` VARCHAR(100) NULL,
  `course` VARCHAR(255) NOT NULL DEFAULT '',
  `state` VARCHAR(100) NOT NULL DEFAULT '',
  `city` VARCHAR(100) NOT NULL DEFAULT '',
  `district` VARCHAR(100) NULL,
  `pin_code` VARCHAR(10) NULL,
  `qualification` VARCHAR(150) NULL,
  `page_url` TEXT NULL,
  `notes` TEXT NULL,
  `inquiry_message` TEXT NULL,
  `last_contacted_at` DATETIME NULL,
  `followup_date` DATE NULL,
  `converted_value` DECIMAL(10,2) NULL,
  `conversion_type` VARCHAR(100) NULL,
  `assigned_to` VARCHAR(100) NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` TEXT NULL,
  `status` ENUM('new','attempted','contacted','interested','not_interested','converted') NOT NULL DEFAULT 'new',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `study_mode` VARCHAR(100) NOT NULL DEFAULT '',
  `lead_bucket` VARCHAR(64) NOT NULL DEFAULT 'internal',
  `priority` VARCHAR(20) NOT NULL DEFAULT 'normal',
  `whatsapp_status` VARCHAR(30) NOT NULL DEFAULT 'none',
  `utm_source` VARCHAR(100) NULL,
  `utm_medium` VARCHAR(100) NULL,
  `utm_campaign` VARCHAR(150) NULL,
  `utm_content` VARCHAR(150) NULL,
  `utm_term` VARCHAR(150) NULL,
  `referrer_url` VARCHAR(2000) NULL,
  `consent` TINYINT(1) NOT NULL DEFAULT 0,
  `reference_no` VARCHAR(32) NULL,
  `related_module` VARCHAR(50) NULL,
  `related_record_id` VARCHAR(100) NULL,
  `is_possible_duplicate` TINYINT(1) NOT NULL DEFAULT 0,
  `duplicate_of_lead_id` INT NULL,
  `duplicate_reason` VARCHAR(255) NULL,
  `first_contacted_at` DATETIME NULL,
  `contact_attempts` INT NOT NULL DEFAULT 0,
  `lead_temperature` VARCHAR(20) NULL,
  `closure_reason` VARCHAR(255) NULL,
  `partner_institute_id` VARCHAR(100) NULL,
  `admission_status` VARCHAR(50) NULL,
  `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_created` (`created_at`),
  KEY `idx_source` (`source`),
  KEY `idx_course` (`course`(64)),
  KEY `idx_state` (`state`),
  KEY `idx_status` (`status`),
  KEY `idx_email` (`email`),
  KEY `idx_mobile_created` (`mobile`, `created_at`),
  KEY `idx_priority` (`priority`),
  KEY `idx_followup` (`followup_date`),
  KEY `idx_related` (`related_module`, `related_record_id`),
  KEY `idx_reference_no` (`reference_no`),
  KEY `idx_source_context_created` (`source`, `form_context`, `created_at`),
  KEY `idx_cta_location` (`cta_location`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Data pre-checks: review these before running the ALTERs below.
-- These run after CREATE TABLE IF NOT EXISTS so a brand-new production
-- table does not make the checks fail with "table does not exist".
-- ---------------------------------------------------------------------
SELECT
  'status_values_outside_target_enum' AS check_name,
  status,
  COUNT(*) AS rows_found
FROM seo_leads
WHERE status NOT IN ('new','attempted','contacted','interested','not_interested','converted')
GROUP BY status;

SELECT
  'duplicate_nonempty_reference_no' AS check_name,
  reference_no,
  COUNT(*) AS rows_found
FROM seo_leads
WHERE reference_no IS NOT NULL
  AND TRIM(reference_no) <> ''
GROUP BY reference_no
HAVING COUNT(*) > 1;

-- ---------------------------------------------------------------------
-- 2. Add columns required by migrations 08, 09, 12, and 13.
-- ---------------------------------------------------------------------
ALTER TABLE `seo_leads`
  ADD COLUMN IF NOT EXISTS `email` VARCHAR(190) NULL AFTER `mobile`,
  ADD COLUMN IF NOT EXISTS `form_context` VARCHAR(100) NULL AFTER `source`,
  ADD COLUMN IF NOT EXISTS `cta_location` VARCHAR(100) NULL AFTER `form_context`,
  ADD COLUMN IF NOT EXISTS `district` VARCHAR(100) NULL AFTER `city`,
  ADD COLUMN IF NOT EXISTS `pin_code` VARCHAR(10) NULL AFTER `district`,
  ADD COLUMN IF NOT EXISTS `qualification` VARCHAR(150) NULL AFTER `pin_code`,
  ADD COLUMN IF NOT EXISTS `notes` TEXT NULL AFTER `page_url`,
  ADD COLUMN IF NOT EXISTS `inquiry_message` TEXT NULL AFTER `notes`,
  ADD COLUMN IF NOT EXISTS `last_contacted_at` DATETIME NULL AFTER `inquiry_message`,
  ADD COLUMN IF NOT EXISTS `followup_date` DATE NULL AFTER `last_contacted_at`,
  ADD COLUMN IF NOT EXISTS `converted_value` DECIMAL(10,2) NULL AFTER `followup_date`,
  ADD COLUMN IF NOT EXISTS `conversion_type` VARCHAR(100) NULL AFTER `converted_value`,
  ADD COLUMN IF NOT EXISTS `assigned_to` VARCHAR(100) NULL AFTER `conversion_type`,
  ADD COLUMN IF NOT EXISTS `ip_address` VARCHAR(45) NULL AFTER `assigned_to`,
  ADD COLUMN IF NOT EXISTS `user_agent` TEXT NULL AFTER `ip_address`,
  ADD COLUMN IF NOT EXISTS `study_mode` VARCHAR(100) NOT NULL DEFAULT '' AFTER `created_at`,
  ADD COLUMN IF NOT EXISTS `lead_bucket` VARCHAR(64) NOT NULL DEFAULT 'internal' AFTER `study_mode`,
  ADD COLUMN IF NOT EXISTS `priority` VARCHAR(20) NOT NULL DEFAULT 'normal' AFTER `lead_bucket`,
  ADD COLUMN IF NOT EXISTS `whatsapp_status` VARCHAR(30) NOT NULL DEFAULT 'none' AFTER `priority`,
  ADD COLUMN IF NOT EXISTS `utm_source` VARCHAR(100) NULL AFTER `whatsapp_status`,
  ADD COLUMN IF NOT EXISTS `utm_medium` VARCHAR(100) NULL AFTER `utm_source`,
  ADD COLUMN IF NOT EXISTS `utm_campaign` VARCHAR(150) NULL AFTER `utm_medium`,
  ADD COLUMN IF NOT EXISTS `utm_content` VARCHAR(150) NULL AFTER `utm_campaign`,
  ADD COLUMN IF NOT EXISTS `utm_term` VARCHAR(150) NULL AFTER `utm_content`,
  ADD COLUMN IF NOT EXISTS `referrer_url` VARCHAR(2000) NULL AFTER `utm_term`,
  ADD COLUMN IF NOT EXISTS `consent` TINYINT(1) NOT NULL DEFAULT 0 AFTER `referrer_url`,
  ADD COLUMN IF NOT EXISTS `reference_no` VARCHAR(32) NULL AFTER `consent`,
  ADD COLUMN IF NOT EXISTS `related_module` VARCHAR(50) NULL AFTER `reference_no`,
  ADD COLUMN IF NOT EXISTS `related_record_id` VARCHAR(100) NULL AFTER `related_module`,
  ADD COLUMN IF NOT EXISTS `is_possible_duplicate` TINYINT(1) NOT NULL DEFAULT 0 AFTER `related_record_id`,
  ADD COLUMN IF NOT EXISTS `duplicate_of_lead_id` INT NULL AFTER `is_possible_duplicate`,
  ADD COLUMN IF NOT EXISTS `duplicate_reason` VARCHAR(255) NULL AFTER `duplicate_of_lead_id`,
  ADD COLUMN IF NOT EXISTS `first_contacted_at` DATETIME NULL AFTER `duplicate_reason`,
  ADD COLUMN IF NOT EXISTS `contact_attempts` INT NOT NULL DEFAULT 0 AFTER `first_contacted_at`,
  ADD COLUMN IF NOT EXISTS `lead_temperature` VARCHAR(20) NULL AFTER `contact_attempts`,
  ADD COLUMN IF NOT EXISTS `closure_reason` VARCHAR(255) NULL AFTER `lead_temperature`,
  ADD COLUMN IF NOT EXISTS `partner_institute_id` VARCHAR(100) NULL AFTER `closure_reason`,
  ADD COLUMN IF NOT EXISTS `admission_status` VARCHAR(50) NULL AFTER `partner_institute_id`,
  ADD COLUMN IF NOT EXISTS `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `admission_status`;

-- Expand CRM status values. Review the pre-check output first.
ALTER TABLE `seo_leads`
  MODIFY COLUMN `status` ENUM('new','attempted','contacted','interested','not_interested','converted') NOT NULL DEFAULT 'new';

-- ---------------------------------------------------------------------
-- 3. Add required non-unique indexes.
-- ---------------------------------------------------------------------
ALTER TABLE `seo_leads` ADD INDEX IF NOT EXISTS `idx_created` (`created_at`);
ALTER TABLE `seo_leads` ADD INDEX IF NOT EXISTS `idx_source` (`source`);
ALTER TABLE `seo_leads` ADD INDEX IF NOT EXISTS `idx_course` (`course`(64));
ALTER TABLE `seo_leads` ADD INDEX IF NOT EXISTS `idx_state` (`state`);
ALTER TABLE `seo_leads` ADD INDEX IF NOT EXISTS `idx_status` (`status`);
ALTER TABLE `seo_leads` ADD INDEX IF NOT EXISTS `idx_email` (`email`);
ALTER TABLE `seo_leads` ADD INDEX IF NOT EXISTS `idx_mobile_created` (`mobile`, `created_at`);
ALTER TABLE `seo_leads` ADD INDEX IF NOT EXISTS `idx_priority` (`priority`);
ALTER TABLE `seo_leads` ADD INDEX IF NOT EXISTS `idx_followup` (`followup_date`);
ALTER TABLE `seo_leads` ADD INDEX IF NOT EXISTS `idx_related` (`related_module`, `related_record_id`);
ALTER TABLE `seo_leads` ADD INDEX IF NOT EXISTS `idx_reference_no` (`reference_no`);
ALTER TABLE `seo_leads` ADD INDEX IF NOT EXISTS `idx_source_context_created` (`source`, `form_context`, `created_at`);
ALTER TABLE `seo_leads` ADD INDEX IF NOT EXISTS `idx_cta_location` (`cta_location`);

-- ---------------------------------------------------------------------
-- 4. Post-migration verification.
-- ---------------------------------------------------------------------
SELECT COUNT(*) AS seo_leads_row_count_after_migration FROM `seo_leads`;

SELECT
  column_name,
  column_type,
  is_nullable,
  column_default,
  extra
FROM information_schema.columns
WHERE table_schema = DATABASE()
  AND table_name = 'seo_leads'
  AND column_name IN (
    'email','form_context','cta_location','district','pin_code','qualification',
    'notes','inquiry_message','assigned_to','ip_address','user_agent','study_mode',
    'lead_bucket','priority','whatsapp_status','utm_source','utm_medium',
    'utm_campaign','utm_content','utm_term','referrer_url','consent','reference_no',
    'related_module','related_record_id','is_possible_duplicate',
    'duplicate_of_lead_id','duplicate_reason','updated_at'
  )
ORDER BY column_name;

SELECT
  index_name,
  non_unique,
  GROUP_CONCAT(column_name ORDER BY seq_in_index SEPARATOR ',') AS columns_in_index
FROM information_schema.statistics
WHERE table_schema = DATABASE()
  AND table_name = 'seo_leads'
GROUP BY index_name, non_unique
ORDER BY index_name;

SELECT
  'reference_no_unique_constraint_not_added' AS check_name,
  COUNT(*) AS unique_reference_indexes
FROM information_schema.statistics
WHERE table_schema = DATABASE()
  AND table_name = 'seo_leads'
  AND column_name = 'reference_no'
  AND non_unique = 0;

SELECT
  'center_id_after_migration' AS check_name,
  column_type,
  column_key,
  extra
FROM information_schema.columns
WHERE table_schema = DATABASE()
  AND table_name = 'center'
  AND column_name = 'id';

SELECT
  'center_registration_submissions_table' AS check_name,
  COUNT(*) AS table_present
FROM information_schema.tables
WHERE table_schema = DATABASE()
  AND table_name = 'center_registration_submissions';
