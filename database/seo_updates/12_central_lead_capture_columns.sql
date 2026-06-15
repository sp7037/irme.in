-- =====================================================================
-- Migration 12 — Central Lead Capture columns (Phase 3A)
-- Project: IRME.in  |  Table: seo_leads  |  Target: LOCAL MariaDB only
-- =====================================================================
--
-- PURPOSE
--   Extend the existing `seo_leads` table (the approved single lead CRM)
--   with the additive fields needed to centralise all inquiry sources.
--   The table is NOT renamed. No existing column is changed or removed.
--
-- SAFETY
--   * ADDITIVE ONLY  — every column is nullable or has a safe default,
--     so existing rows and existing SEO inserts keep working unchanged.
--   * IDEMPOTENT      — uses MariaDB `IF NOT EXISTS`, so re-running is safe.
--   * Run on the LOCAL database (irmein) only. Do NOT run on production
--     (the live/cPanel DB is named irmein_web). NOTE: this has ALREADY been
--     applied to local 'irmein' via phpMyAdmin — do not re-run.
--     from this file; the production plan documents that separately.
--
-- SYNTAX NOTE (read before running)
--   `ADD COLUMN IF NOT EXISTS` / `ADD INDEX IF NOT EXISTS` are MariaDB
--   features (10.0.2+). XAMPP ships MariaDB, so this is the expected path.
--   If your local server is actually Oracle MySQL 5.7 (check with
--   `SELECT VERSION();`), MySQL 5.7 does NOT support IF NOT EXISTS in
--   ALTER TABLE — in that case remove the `IF NOT EXISTS` clauses and run
--   each ADD only after confirming the column is absent via SHOW COLUMNS.
--
-- ALREADY-PRESENT COLUMNS DELIBERATELY NOT RE-ADDED
--   last_contacted_at  -> already exists in seo_leads (kept as-is)
--   next_followup_at   -> NOT added; existing `followup_date` is the
--                          equivalent column and is reused instead.
--   (status, conversion_type, converted_value, assigned_to, notes,
--    created_at, study_mode, lead_bucket, ip_address, user_agent already
--    exist and are reused.)
-- =====================================================================

-- Pre-flight inspection (read-only; run manually, results recorded in
-- deployment/inquiry-centralisation-phase3-local-implementation.md):
--   SHOW CREATE TABLE seo_leads;
--   SHOW COLUMNS FROM seo_leads;
--   SHOW INDEX FROM seo_leads;
--   SELECT COUNT(*) FROM seo_leads;
--   SELECT source, COUNT(*) FROM seo_leads GROUP BY source;

-- ---------------------------------------------------------------------
-- 1. Additive columns
-- ---------------------------------------------------------------------
ALTER TABLE `seo_leads`
  ADD COLUMN IF NOT EXISTS `email`               VARCHAR(190)  NULL          AFTER `mobile`,
  ADD COLUMN IF NOT EXISTS `district`            VARCHAR(100)  NULL          AFTER `city`,
  ADD COLUMN IF NOT EXISTS `pin_code`            VARCHAR(10)   NULL          AFTER `district`,
  ADD COLUMN IF NOT EXISTS `qualification`       VARCHAR(150)  NULL          AFTER `pin_code`,
  ADD COLUMN IF NOT EXISTS `inquiry_message`     TEXT          NULL          AFTER `notes`,
  ADD COLUMN IF NOT EXISTS `priority`            VARCHAR(20)   NOT NULL DEFAULT 'normal',
  ADD COLUMN IF NOT EXISTS `whatsapp_status`     VARCHAR(30)   NOT NULL DEFAULT 'none',
  ADD COLUMN IF NOT EXISTS `utm_source`          VARCHAR(100)  NULL,
  ADD COLUMN IF NOT EXISTS `utm_medium`          VARCHAR(100)  NULL,
  ADD COLUMN IF NOT EXISTS `utm_campaign`        VARCHAR(150)  NULL,
  ADD COLUMN IF NOT EXISTS `referrer_url`        VARCHAR(2000) NULL,
  ADD COLUMN IF NOT EXISTS `consent`             TINYINT(1)    NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `reference_no`        VARCHAR(32)   NULL,
  ADD COLUMN IF NOT EXISTS `related_module`      VARCHAR(50)   NULL,
  ADD COLUMN IF NOT EXISTS `related_record_id`   VARCHAR(100)  NULL,
  ADD COLUMN IF NOT EXISTS `is_possible_duplicate` TINYINT(1)  NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `duplicate_of_lead_id`  INT         NULL,
  ADD COLUMN IF NOT EXISTS `duplicate_reason`    VARCHAR(255)  NULL,
  ADD COLUMN IF NOT EXISTS `first_contacted_at`  DATETIME      NULL,
  ADD COLUMN IF NOT EXISTS `contact_attempts`    INT           NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `lead_temperature`    VARCHAR(20)   NULL,
  ADD COLUMN IF NOT EXISTS `closure_reason`      VARCHAR(255)  NULL,
  ADD COLUMN IF NOT EXISTS `partner_institute_id` VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS `admission_status`    VARCHAR(50)   NULL,
  ADD COLUMN IF NOT EXISTS `updated_at`          DATETIME      NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- ---------------------------------------------------------------------
-- 2. Additive indexes (only ones not already present)
--    Existing indexes: PRIMARY(id), idx_created, idx_source,
--                       idx_course(64), idx_state, idx_status
-- ---------------------------------------------------------------------
ALTER TABLE `seo_leads` ADD INDEX IF NOT EXISTS `idx_email` (`email`);
ALTER TABLE `seo_leads` ADD INDEX IF NOT EXISTS `idx_mobile_created` (`mobile`, `created_at`);
ALTER TABLE `seo_leads` ADD INDEX IF NOT EXISTS `idx_priority` (`priority`);
ALTER TABLE `seo_leads` ADD INDEX IF NOT EXISTS `idx_followup` (`followup_date`);
ALTER TABLE `seo_leads` ADD INDEX IF NOT EXISTS `idx_related` (`related_module`, `related_record_id`);
-- reference_no: normal index (not UNIQUE) so legacy NULL rows and any
-- future backfill cannot trigger a uniqueness failure. Can be promoted to
-- UNIQUE later once data is confirmed clean (see production plan).
ALTER TABLE `seo_leads` ADD INDEX IF NOT EXISTS `idx_reference_no` (`reference_no`);

-- ---------------------------------------------------------------------
-- 3. Post-migration verification (read-only)
--   SHOW COLUMNS FROM seo_leads;            -- confirm new columns present
--   SHOW INDEX FROM seo_leads;              -- confirm new indexes present
--   SELECT id, source, reference_no FROM seo_leads ORDER BY id DESC LIMIT 5;
-- =====================================================================
-- END migration 12
-- =====================================================================
