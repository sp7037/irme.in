-- Admin-managed membership fees (single row id=1). Run once on live after other membership SQL.
-- New amounts apply to the next Razorpay order (existing unpaid rows keep their stored amount_payable until re-created).

CREATE TABLE IF NOT EXISTS `membership_fee_config` (
  `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `fee_regular_inr` DECIMAL(10,2) NOT NULL DEFAULT 1590.00,
  `fee_book_buyer_inr` DECIMAL(10,2) NOT NULL DEFAULT 999.00,
  `fee_renewal_inr` DECIMAL(10,2) NOT NULL DEFAULT 1590.00,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `membership_fee_config` (`id`, `fee_regular_inr`, `fee_book_buyer_inr`, `fee_renewal_inr`, `updated_at`)
VALUES (1, 1590.00, 999.00, 1590.00, NOW());
