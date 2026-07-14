-- =====================================================================
-- IRME Counsellor Activity / Work-Session Tracking migration
-- Date: 2026-07-13  (verification/correction pass)
-- Target: MySQL 5.7+ (production is 5.7.23) and MariaDB. phpMyAdmin safe.
-- Additive only. No DROP / TRUNCATE / DELETE of EXISTING project tables.
--
-- SCOPE OF IDEMPOTENCY (read carefully):
--   This file is FIRST-INSTALL IDEMPOTENT ONLY (CREATE TABLE IF NOT EXISTS).
--   It is NOT a full upgrade migration: it will NOT alter a table that already
--   exists with an older/partial shape. If you ran the earlier Stage-2 draft
--   (which used ON DELETE CASCADE, CURRENT_TIMESTAMP defaults and no dedup
--   unique key) and the two tracking tables are EMPTY, run SECTION 2 first to
--   drop them, then run SECTION 1. If they already hold data you care about,
--   run SECTION 3 (guarded, phpMyAdmin-safe ALTERs) instead of dropping.
--
-- TIMEZONE CONVENTION:
--   All tracking timestamps are UTC. The APPLICATION writes every timestamp
--   explicitly with UTC_TIMESTAMP() (see include/counsellor_activity.php).
--   These columns therefore have NO CURRENT_TIMESTAMP defaults, so the DB
--   server/connection timezone (IST) can never silently leak into them.
--   Existing project tables (seo_leads, counsellors, ...) keep their IST
--   behaviour untouched. Display is converted to Asia/Kolkata in PHP.
--
-- RETENTION:
--   Foreign keys use ON DELETE RESTRICT so attendance/work history cannot be
--   erased by deleting a counsellor row. Counsellors are disabled (status
--   'inactive'), never physically deleted.
--
-- Run manually in phpMyAdmin AFTER a fresh DB backup. Do NOT run from app code.
-- =====================================================================

SELECT DATABASE() AS current_database;

-- Confirm the referenced key type matches (must be BIGINT UNSIGNED).
-- counsellors.id is BIGINT UNSIGNED per deployment/lead-counsellor-crm-migration.sql
SHOW COLUMNS FROM counsellors LIKE 'id';

-- =====================================================================
-- SECTION 1 — FIRST INSTALL (safe to run on a clean database)
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Work sessions: one row per counsellor login session (per device/tab-group)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS counsellor_work_sessions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  counsellor_id BIGINT UNSIGNED NOT NULL,          -- matches counsellors.id (BIGINT UNSIGNED)
  work_session_uuid CHAR(36) NOT NULL,             -- securely generated; NOT a PHP session id
  session_lookup_hash CHAR(64) NOT NULL,           -- sha256(salt|php_session_id); raw id never stored
  active_lookup_hash CHAR(64) NULL,                -- = session_lookup_hash while OPEN, NULL once ended
  login_at DATETIME NOT NULL,                       -- UTC (app-written)
  last_heartbeat_at DATETIME NULL,                  -- UTC — last successful heartbeat (presence proof)
  last_active_at DATETIME NULL,                     -- UTC — last real interaction
  logout_at DATETIME NULL,                          -- UTC — manual logout time
  ended_at DATETIME NULL,                            -- UTC — attributable end (near last heartbeat for stale)
  stale_detected_at DATETIME NULL,                  -- UTC — when a sweep NOTICED the session was stale
  ended_reason ENUM('manual_logout','timed_out','stale','browser_close','admin_revoked','replaced','expired') NULL,
  current_state ENUM('active','idle','offline','ended') NOT NULL DEFAULT 'active',
  total_active_seconds INT UNSIGNED NOT NULL DEFAULT 0,
  total_idle_seconds INT UNSIGNED NOT NULL DEFAULT 0,
  total_session_seconds INT UNSIGNED NOT NULL DEFAULT 0,  -- = active + idle (offline gaps excluded)
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  device_label VARCHAR(120) NULL,                   -- coarse browser/OS label only
  created_at DATETIME NOT NULL,                      -- UTC (app-written; no CURRENT_TIMESTAMP default)
  updated_at DATETIME NULL,                          -- UTC (app-written)
  PRIMARY KEY (id),
  UNIQUE KEY uq_cws_uuid (work_session_uuid),
  -- Enforces at most ONE OPEN session per (counsellor, php-session-hash).
  -- NULLs don't collide in MySQL unique indexes, so many CLOSED sessions coexist.
  UNIQUE KEY uq_cws_open (counsellor_id, active_lookup_hash),
  KEY idx_cws_counsellor (counsellor_id),
  KEY idx_cws_state (current_state),
  KEY idx_cws_login (login_at),
  KEY idx_cws_heartbeat (last_heartbeat_at),
  KEY idx_cws_lookup (session_lookup_hash),
  KEY idx_cws_counsellor_login (counsellor_id, login_at),
  CONSTRAINT fk_cws_counsellor FOREIGN KEY (counsellor_id)
    REFERENCES counsellors (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Activity periods: append-only active/idle/offline intervals
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS counsellor_activity_periods (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  work_session_id BIGINT UNSIGNED NOT NULL,
  counsellor_id BIGINT UNSIGNED NOT NULL,
  state ENUM('active','idle','offline') NOT NULL,
  started_at DATETIME NOT NULL,                      -- UTC (app-written)
  ended_at DATETIME NULL,                             -- UTC; NULL = currently open
  duration_seconds INT UNSIGNED NULL,                -- server-computed on close
  transition_reason VARCHAR(40) NULL,                -- login|heartbeat|visibility|interaction|logout|stale_gap|timeout
  page_identifier VARCHAR(120) NULL,
  created_at DATETIME NOT NULL,                       -- UTC (app-written)
  PRIMARY KEY (id),
  KEY idx_cap_session (work_session_id),
  KEY idx_cap_counsellor (counsellor_id),
  KEY idx_cap_state (state),
  KEY idx_cap_started (started_at),
  KEY idx_cap_counsellor_started (counsellor_id, started_at),
  KEY idx_cap_open (work_session_id, ended_at),
  -- RESTRICT: periods are never physically deleted; sessions are never deleted.
  CONSTRAINT fk_cap_session FOREIGN KEY (work_session_id)
    REFERENCES counsellor_work_sessions (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_cap_counsellor FOREIGN KEY (counsellor_id)
    REFERENCES counsellors (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Post-flight verification
SHOW CREATE TABLE counsellor_work_sessions;
SHOW CREATE TABLE counsellor_activity_periods;

-- =====================================================================
-- SECTION 2 — OPTIONAL: upgrade from the earlier Stage-2 draft when the
-- tables are EMPTY. The tracking tables hold NO business data (only
-- attendance telemetry). If you have not gone live with tracking yet,
-- the simplest correct upgrade is to drop and recreate via SECTION 1.
-- Uncomment and run ONLY if you understand these two tables are empty:
--
--   SET FOREIGN_KEY_CHECKS = 0;
--   DROP TABLE IF EXISTS counsellor_activity_periods;
--   DROP TABLE IF EXISTS counsellor_work_sessions;
--   SET FOREIGN_KEY_CHECKS = 1;
--   -- then re-run SECTION 1 above.
-- =====================================================================

-- =====================================================================
-- SECTION 3 — OPTIONAL: guarded in-place upgrade (phpMyAdmin-safe) for the
-- case where the earlier-draft tables already exist AND you must preserve
-- their rows. Each step checks information_schema before altering, so it is
-- safe to re-run. Run the whole section; harmless no-ops where already applied.
-- (Skip entirely if you used SECTION 1 on a clean DB or SECTION 2.)
-- =====================================================================
-- Add active_lookup_hash if missing
SET @c := (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='counsellor_work_sessions' AND column_name='active_lookup_hash');
SET @s := IF(@c=0, 'ALTER TABLE counsellor_work_sessions ADD COLUMN active_lookup_hash CHAR(64) NULL AFTER session_lookup_hash', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
-- Backfill active_lookup_hash for any still-open rows so the unique key is consistent
UPDATE counsellor_work_sessions SET active_lookup_hash = session_lookup_hash WHERE ended_at IS NULL AND active_lookup_hash IS NULL;
-- Add stale_detected_at if missing
SET @c := (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='counsellor_work_sessions' AND column_name='stale_detected_at');
SET @s := IF(@c=0, 'ALTER TABLE counsellor_work_sessions ADD COLUMN stale_detected_at DATETIME NULL AFTER ended_at', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
-- Add the open-session unique key if missing
SET @c := (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='counsellor_work_sessions' AND index_name='uq_cws_open');
SET @s := IF(@c=0, 'ALTER TABLE counsellor_work_sessions ADD UNIQUE KEY uq_cws_open (counsellor_id, active_lookup_hash)', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
-- NOTE: converting ON DELETE CASCADE -> RESTRICT requires dropping and re-adding
-- the foreign keys. Do this deliberately (names: fk_cws_counsellor, fk_cap_session,
-- fk_cap_counsellor) only if the earlier draft created them as CASCADE:
--   ALTER TABLE counsellor_work_sessions DROP FOREIGN KEY fk_cws_counsellor;
--   ALTER TABLE counsellor_work_sessions ADD CONSTRAINT fk_cws_counsellor
--     FOREIGN KEY (counsellor_id) REFERENCES counsellors(id) ON DELETE RESTRICT ON UPDATE CASCADE;
-- (repeat for fk_cap_session, fk_cap_counsellor)
