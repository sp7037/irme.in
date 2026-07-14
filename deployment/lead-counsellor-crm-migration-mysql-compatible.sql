-- =====================================================================
-- IRME Central Lead Counsellor CRM migration
-- MySQL/phpMyAdmin compatible edition
-- Date: 2026-06-15
--
-- Use this file if phpMyAdmin fails on:
--   ADD COLUMN IF NOT EXISTS
--   ADD INDEX IF NOT EXISTS
--
-- Safe to re-run: each column/index is checked in information_schema first.
-- Additive only. No DROP, TRUNCATE, DELETE, or destructive data changes.
-- =====================================================================

SELECT DATABASE() AS current_database;

-- ---------------------------------------------------------------------
-- 1. Tables
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS counsellors (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  counsellor_code VARCHAR(30) NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  mobile VARCHAR(20) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  profile_photo VARCHAR(255) NULL,
  designation VARCHAR(100) NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  notes TEXT NULL,
  last_login_at DATETIME NULL,
  failed_login_count INT NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  created_by BIGINT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_counsellor_code (counsellor_code),
  UNIQUE KEY uq_counsellor_email (email),
  UNIQUE KEY uq_counsellor_mobile (mobile),
  KEY idx_counsellor_status (status),
  KEY idx_counsellor_last_login (last_login_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lead_assignments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  lead_id BIGINT UNSIGNED NOT NULL,
  counsellor_id BIGINT UNSIGNED NOT NULL,
  assigned_by BIGINT NULL,
  assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  unassigned_at DATETIME NULL,
  assignment_status ENUM('active','reassigned','completed','cancelled') NOT NULL DEFAULT 'active',
  reassignment_reason TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_assignment_lead (lead_id),
  KEY idx_assignment_counsellor (counsellor_id),
  KEY idx_assignment_status (assignment_status),
  KEY idx_assignment_active_lead (lead_id, assignment_status),
  KEY idx_assignment_counsellor_status (counsellor_id, assignment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lead_activities (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  lead_id BIGINT UNSIGNED NOT NULL,
  counsellor_id BIGINT UNSIGNED NULL,
  admin_id BIGINT UNSIGNED NULL,
  actor_type ENUM('admin','counsellor','system') NOT NULL DEFAULT 'system',
  activity_type VARCHAR(50) NOT NULL,
  old_value TEXT NULL,
  new_value TEXT NULL,
  note TEXT NULL,
  follow_up_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_activity_lead (lead_id),
  KEY idx_activity_counsellor (counsellor_id),
  KEY idx_activity_type (activity_type),
  KEY idx_activity_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS counsellor_sessions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  counsellor_id BIGINT UNSIGNED NOT NULL,
  session_id VARCHAR(128) NOT NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  last_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  revoked_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_counsellor_session_id (session_id),
  KEY idx_counsellor_session_counsellor (counsellor_id),
  KEY idx_counsellor_session_seen (last_seen_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Column helpers, written inline for phpMyAdmin compatibility.
-- ---------------------------------------------------------------------

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'seo_leads' AND column_name = 'priority') = 0,
  'ALTER TABLE seo_leads ADD COLUMN priority VARCHAR(20) NOT NULL DEFAULT ''normal''',
  'SELECT ''priority already exists'' AS migration_note'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'seo_leads' AND column_name = 'assigned_counsellor_id') = 0,
  'ALTER TABLE seo_leads ADD COLUMN assigned_counsellor_id BIGINT UNSIGNED NULL AFTER assigned_to',
  'SELECT ''assigned_counsellor_id already exists'' AS migration_note'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'seo_leads' AND column_name = 'next_follow_up_at') = 0,
  'ALTER TABLE seo_leads ADD COLUMN next_follow_up_at DATETIME NULL AFTER followup_date',
  'SELECT ''next_follow_up_at already exists'' AS migration_note'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'seo_leads' AND column_name = 'contact_method') = 0,
  'ALTER TABLE seo_leads ADD COLUMN contact_method VARCHAR(40) NULL AFTER last_contacted_at',
  'SELECT ''contact_method already exists'' AS migration_note'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'seo_leads' AND column_name = 'lead_quality') = 0,
  'ALTER TABLE seo_leads ADD COLUMN lead_quality VARCHAR(40) NULL AFTER priority',
  'SELECT ''lead_quality already exists'' AS migration_note'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'seo_leads' AND column_name = 'closure_reason') = 0,
  'ALTER TABLE seo_leads ADD COLUMN closure_reason VARCHAR(255) NULL AFTER notes',
  'SELECT ''closure_reason already exists'' AS migration_note'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'seo_leads' AND column_name = 'closed_at') = 0,
  'ALTER TABLE seo_leads ADD COLUMN closed_at DATETIME NULL AFTER closure_reason',
  'SELECT ''closed_at already exists'' AS migration_note'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'seo_leads' AND column_name = 'updated_at') = 0,
  'ALTER TABLE seo_leads ADD COLUMN updated_at DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
  'SELECT ''updated_at already exists'' AS migration_note'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Expand status enum after columns are present.
ALTER TABLE seo_leads
  MODIFY COLUMN status ENUM(
    'new','attempted','contacted','interested','not_interested','converted',
    'assigned','contact_pending','follow_up','documents_pending','payment_pending',
    'fake','duplicate','unreachable','closed'
  ) NOT NULL DEFAULT 'new';

-- ---------------------------------------------------------------------
-- 3. Index helpers
-- ---------------------------------------------------------------------

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'seo_leads' AND index_name = 'idx_assigned_counsellor_id') = 0,
  'ALTER TABLE seo_leads ADD INDEX idx_assigned_counsellor_id (assigned_counsellor_id)',
  'SELECT ''idx_assigned_counsellor_id already exists'' AS migration_note'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'seo_leads' AND index_name = 'idx_next_follow_up_at') = 0,
  'ALTER TABLE seo_leads ADD INDEX idx_next_follow_up_at (next_follow_up_at)',
  'SELECT ''idx_next_follow_up_at already exists'' AS migration_note'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'seo_leads' AND index_name = 'idx_status_followup') = 0,
  'ALTER TABLE seo_leads ADD INDEX idx_status_followup (status, next_follow_up_at)',
  'SELECT ''idx_status_followup already exists'' AS migration_note'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'seo_leads' AND index_name = 'idx_leads_created_status') = 0,
  'ALTER TABLE seo_leads ADD INDEX idx_leads_created_status (created_at, status)',
  'SELECT ''idx_leads_created_status already exists'' AS migration_note'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------
-- 4. Verification summary
-- ---------------------------------------------------------------------
SELECT 'required_table' AS check_type, t.table_name,
       CASE WHEN x.table_name IS NULL THEN 'MISSING' ELSE 'OK' END AS result
FROM (
  SELECT 'counsellors' table_name UNION ALL
  SELECT 'lead_assignments' UNION ALL
  SELECT 'lead_activities' UNION ALL
  SELECT 'counsellor_sessions'
) t
LEFT JOIN information_schema.tables x
  ON x.table_schema = DATABASE()
 AND x.table_name = t.table_name;

SELECT 'seo_leads_column' AS check_type, c.column_name,
       CASE WHEN x.column_name IS NULL THEN 'MISSING' ELSE 'OK' END AS result
FROM (
  SELECT 'assigned_counsellor_id' column_name UNION ALL
  SELECT 'next_follow_up_at' UNION ALL
  SELECT 'contact_method' UNION ALL
  SELECT 'lead_quality' UNION ALL
  SELECT 'closed_at' UNION ALL
  SELECT 'updated_at'
) c
LEFT JOIN information_schema.columns x
  ON x.table_schema = DATABASE()
 AND x.table_name = 'seo_leads'
 AND x.column_name = c.column_name;

SELECT 'migration_complete' AS status_message;
