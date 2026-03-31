-- Persistent certificate number (distinct from membership_no).
-- Stable across resend email / PDF until membership is renewed; new number on each renewal.
-- Run once on production DB (phpMyAdmin or mysql CLI).

SET NAMES utf8mb4;

ALTER TABLE `memberships`
  ADD COLUMN `certificate_no` varchar(44) COLLATE utf8mb4_unicode_ci DEFAULT NULL
    COMMENT 'Print certificate id; assigned at first issue, replaced on renewal'
    AFTER `membership_no`;

ALTER TABLE `memberships`
  ADD UNIQUE KEY `uk_membership_certificate_no` (`certificate_no`);
