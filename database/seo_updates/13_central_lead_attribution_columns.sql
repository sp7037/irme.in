-- =====================================================================
-- Migration 13 - Central Lead attribution columns
-- Project: IRME.in | Table: seo_leads | Target: LOCAL MariaDB only
-- =====================================================================
--
-- Purpose:
--   Add explicit attribution fields used by the central lead helper for
--   public WhatsApp CTAs, SEO lead forms, and center-registration dual-write.
--
-- Safety:
--   Additive only. No data is deleted, renamed, retyped, or backfilled.
--   Run locally against irmein only. Do not run against production without
--   the normal controlled deployment process and a fresh production backup.
--
-- Rollback note:
--   If rollback is ever required before production, restore the pre-change
--   local database backup. Do not drop columns from a live CRM table after
--   data has started flowing into them.
-- =====================================================================

ALTER TABLE `seo_leads`
  ADD COLUMN IF NOT EXISTS `form_context` VARCHAR(100) NULL AFTER `source`,
  ADD COLUMN IF NOT EXISTS `cta_location` VARCHAR(100) NULL AFTER `form_context`,
  ADD COLUMN IF NOT EXISTS `utm_content` VARCHAR(150) NULL AFTER `utm_campaign`,
  ADD COLUMN IF NOT EXISTS `utm_term` VARCHAR(150) NULL AFTER `utm_content`;

ALTER TABLE `seo_leads` ADD INDEX IF NOT EXISTS `idx_source_context_created` (`source`, `form_context`, `created_at`);
ALTER TABLE `seo_leads` ADD INDEX IF NOT EXISTS `idx_cta_location` (`cta_location`);

-- Verification:
--   SHOW COLUMNS FROM seo_leads LIKE 'form_context';
--   SHOW COLUMNS FROM seo_leads LIKE 'cta_location';
--   SHOW INDEX FROM seo_leads WHERE Key_name IN ('idx_source_context_created', 'idx_cta_location');
-- =====================================================================
