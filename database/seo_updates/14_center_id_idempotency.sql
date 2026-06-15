-- =====================================================================
-- Migration 14 - Center registration id and idempotency guard
-- Project: IRME.in | Target: MariaDB 10.4
-- =====================================================================
--
-- Purpose:
--   Fix local/prod prerequisite for center-registration CRM linkage:
--   center.id must be a positive AUTO_INCREMENT primary key.
--   Add token storage for server-side exact-repeat protection.
--
-- Safety:
--   No DROP, no TRUNCATE, no deletion of center/payment/lead data.
--   Review precondition SELECT output before running ALTER TABLE center.
-- =====================================================================

SELECT 'center_id_zero_rows' AS check_name, COUNT(*) AS rows_found
FROM center
WHERE id = 0;

SELECT 'center_duplicate_ids' AS check_name, id, COUNT(*) AS rows_found
FROM center
GROUP BY id
HAVING COUNT(*) > 1;

SELECT 'center_current_max_id' AS check_name, COALESCE(MAX(id), 0) AS max_id
FROM center;

SELECT 'payment_userid_zero' AS check_name, COUNT(*) AS rows_found
FROM payment
WHERE userid = 0;

SELECT 'crm_center_related_id_zero' AS check_name, COUNT(*) AS rows_found
FROM seo_leads
WHERE related_module = 'center'
  AND (related_record_id IS NULL OR related_record_id = '' OR related_record_id = '0');

-- Run the next ALTER only when:
--   * center.id exists
--   * id=0 rows = 0
--   * duplicate id rows = 0
--   * no other primary key exists on center
ALTER TABLE center
  MODIFY COLUMN id INT(11) NOT NULL AUTO_INCREMENT,
  ADD PRIMARY KEY (id);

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

SELECT 'center_after_migration' AS check_name, column_type, column_key, extra
FROM information_schema.columns
WHERE table_schema = DATABASE()
  AND table_name = 'center'
  AND column_name = 'id';

SHOW INDEX FROM center;

SHOW CREATE TABLE center_registration_submissions;
