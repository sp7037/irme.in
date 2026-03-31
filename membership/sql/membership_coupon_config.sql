-- Create or upgrade membership coupon config table
CREATE TABLE IF NOT EXISTS `membership_coupon_config` (
  `id` tinyint(1) UNSIGNED NOT NULL DEFAULT 1,
  `coupon_code` varchar(40) NOT NULL DEFAULT '',
  `flat_discount_inr` decimal(10,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `membership_coupon_config`
  ADD COLUMN IF NOT EXISTS `max_uses` int(10) UNSIGNED NULL AFTER `flat_discount_inr`,
  ADD COLUMN IF NOT EXISTS `used_count` int(10) UNSIGNED NOT NULL DEFAULT 0 AFTER `max_uses`;

INSERT INTO `membership_coupon_config` (`id`, `coupon_code`, `flat_discount_inr`, `max_uses`, `used_count`, `is_active`)
VALUES (1, '', 0.00, NULL, 0, 0)
ON DUPLICATE KEY UPDATE `id` = VALUES(`id`);

