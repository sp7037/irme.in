-- Admin suspend: blocks public verify as “active”, certificate gate, member portal, renewal, bulletins & reminders.
-- Run once (safe to re-run only if column missing; if “Duplicate column” ignore).

ALTER TABLE `memberships`
  ADD COLUMN `rights_suspended` TINYINT(1) NOT NULL DEFAULT 0
  COMMENT '1 = rights suspended by admin'
  AFTER `membership_status`;
