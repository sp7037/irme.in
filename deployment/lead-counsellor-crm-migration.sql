-- =====================================================================
-- IRME Central Lead Counsellor CRM migration
-- Date: 2026-06-15
-- Scope: Additive only. Review and run manually after taking a fresh DB backup.
-- Do NOT run from application code. Do NOT DROP/TRUNCATE/DELETE existing data.
-- Target table kept intact: seo_leads
-- =====================================================================

-- Pre-flight checks
SELECT DATABASE() AS current_database;
SHOW CREATE TABLE seo_leads;
SHOW COLUMNS FROM seo_leads;
SHOW INDEX FROM seo_leads;

-- 1. Counsellor master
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

-- 2. Full assignment/reassignment history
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

-- 3. Append-only lead activity timeline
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

-- 4. Separate counsellor session audit table for optional server-side invalidation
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

-- 5. Add only missing CRM columns to existing seo_leads
ALTER TABLE seo_leads
  ADD COLUMN IF NOT EXISTS assigned_counsellor_id BIGINT UNSIGNED NULL AFTER assigned_to,
  ADD COLUMN IF NOT EXISTS next_follow_up_at DATETIME NULL AFTER followup_date,
  ADD COLUMN IF NOT EXISTS contact_method VARCHAR(40) NULL AFTER last_contacted_at,
  ADD COLUMN IF NOT EXISTS lead_quality VARCHAR(40) NULL AFTER priority,
  ADD COLUMN IF NOT EXISTS closed_at DATETIME NULL AFTER closure_reason,
  ADD COLUMN IF NOT EXISTS updated_at DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

ALTER TABLE seo_leads
  MODIFY COLUMN status ENUM(
    'new','attempted','contacted','interested','not_interested','converted',
    'course_not_available','regular_course_needed','campus_study_needed','regular_campus_needed',
    'assigned','contact_pending','follow_up','documents_pending','payment_pending',
    'fake','duplicate','unreachable','closed'
  ) NOT NULL DEFAULT 'new';

-- 6. Additive indexes
ALTER TABLE seo_leads ADD INDEX IF NOT EXISTS idx_assigned_counsellor_id (assigned_counsellor_id);
ALTER TABLE seo_leads ADD INDEX IF NOT EXISTS idx_next_follow_up_at (next_follow_up_at);
ALTER TABLE seo_leads ADD INDEX IF NOT EXISTS idx_status_followup (status, next_follow_up_at);
ALTER TABLE seo_leads ADD INDEX IF NOT EXISTS idx_leads_created_status (created_at, status);

-- Post-flight checks
SHOW CREATE TABLE counsellors;
SHOW CREATE TABLE lead_assignments;
SHOW CREATE TABLE lead_activities;
SHOW COLUMNS FROM seo_leads;
SHOW INDEX FROM seo_leads;
