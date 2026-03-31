-- ============================================================================
-- IRME Membership Phase 4 — benefits CMS, medical/professional updates, broadcast log
-- Run after install_membership_schema.sql. Safe to run once; ignore duplicate column errors.
-- ============================================================================

SET NAMES utf8mb4;

-- Extend benefits (existing: slug, title, body_html, sort_order, is_active)
ALTER TABLE `membership_benefits`
  ADD COLUMN `short_title` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Card heading' AFTER `title`,
  ADD COLUMN `summary_text` varchar(600) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Plain teaser if body empty' AFTER `short_title`,
  ADD COLUMN `icon_key` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Font Awesome icon class e.g. fa-book' AFTER `summary_text`,
  ADD COLUMN `audience_type` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all' COMMENT 'all, applicant, active_member, renewal, new_member, book_buyer' AFTER `is_active`;

-- Longer template keys for broadcast batches
ALTER TABLE `membership_notifications_log`
  MODIFY `template_key` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

-- Bulletins / professional updates (informational — not clinical advice)
CREATE TABLE IF NOT EXISTS `membership_updates` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `summary` text COLLATE utf8mb4_unicode_ci COMMENT 'Plain text or short HTML-free teaser',
  `content_html` mediumtext COLLATE utf8mb4_unicode_ci COMMENT 'Sanitized on output for members',
  `category` enum('medicine_updates','seasonal_disease','council_notice','telemedicine','practice_support','general') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `status` enum('draft','published') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `access_level` enum('public_teaser','active_members','expiring_members','expired_members','all_paid_members','book_buyers_only') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all_paid_members',
  `published_at` datetime DEFAULT NULL,
  `email_subject_override` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `whatsapp_text` varchar(2000) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Future WhatsApp; optional short plain text',
  `attachment_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Future file path relative to site',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_mu_slug` (`slug`),
  KEY `idx_mu_status_pub` (`status`,`published_at`),
  KEY `idx_mu_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per admin send action (email batch summary)
CREATE TABLE IF NOT EXISTS `membership_broadcast_batches` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_user_id` int(10) UNSIGNED DEFAULT NULL,
  `source_type` enum('published_update','custom_notice') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'custom_notice',
  `source_update_id` int(10) UNSIGNED DEFAULT NULL,
  `audience_key` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_snapshot` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `was_dry_run` tinyint(1) NOT NULL DEFAULT 0,
  `intended_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `sent_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `failed_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `skipped_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_mbb_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- If ALTER membership_benefits fails on duplicate column, add only missing columns by hand.
-- Optional seed (uncomment if slugs are free):
-- INSERT INTO membership_benefits (slug, title, short_title, summary_text, body_html, icon_key, sort_order, is_active, audience_type) VALUES
-- ('cms-ed-updates', 'Professional bulletins', 'Stay informed', 'Seasonal awareness and council notices by email.', '<p>Educational updates for members — informational only.</p>', 'fa fa-newspaper-o', 10, 1, 'all');
