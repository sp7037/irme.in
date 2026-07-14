-- Student application workflow (MySQL 5.7 / MariaDB / cPanel compatible)
-- Database: irmein_web (live) | irmein (local)
--
-- HOW TO RUN: phpMyAdmin → select database → SQL tab → paste ALL of this → Go
-- Safe to re-run: skips columns/tables that already exist.
-- Alternative: open students.php once on the live site — PHP auto-migrates the same columns.

-- ---------------------------------------------------------------------------
-- 1) Add columns only if missing (no "IF NOT EXISTS" — not supported on older MySQL)
-- ---------------------------------------------------------------------------

SET @db := DATABASE();

-- application_status
SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'students' AND COLUMN_NAME = 'application_status'
);
SET @sql := IF(@exists = 0,
  "ALTER TABLE `students` ADD COLUMN `application_status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending' AFTER `status`",
  'SELECT ''application_status already exists'' AS note');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- aadhar
SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'students' AND COLUMN_NAME = 'aadhar'
);
SET @sql := IF(@exists = 0,
  "ALTER TABLE `students` ADD COLUMN `aadhar` VARCHAR(12) NULL DEFAULT NULL AFTER `pan`",
  'SELECT ''aadhar already exists'' AS note');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- pan_doc
SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'students' AND COLUMN_NAME = 'pan_doc'
);
SET @sql := IF(@exists = 0,
  "ALTER TABLE `students` ADD COLUMN `pan_doc` VARCHAR(255) NULL DEFAULT NULL AFTER `aadhar`",
  'SELECT ''pan_doc already exists'' AS note');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- approved_at
SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'students' AND COLUMN_NAME = 'approved_at'
);
SET @sql := IF(@exists = 0,
  "ALTER TABLE `students` ADD COLUMN `approved_at` DATETIME NULL DEFAULT NULL",
  'SELECT ''approved_at already exists'' AS note');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- approved_by
SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'students' AND COLUMN_NAME = 'approved_by'
);
SET @sql := IF(@exists = 0,
  "ALTER TABLE `students` ADD COLUMN `approved_by` INT NULL DEFAULT NULL",
  'SELECT ''approved_by already exists'' AS note');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- registration_fee_status
SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'students' AND COLUMN_NAME = 'registration_fee_status'
);
SET @sql := IF(@exists = 0,
  "ALTER TABLE `students` ADD COLUMN `registration_fee_status` ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending'",
  'SELECT ''registration_fee_status already exists'' AS note');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- reg_fee_paid_at
SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'students' AND COLUMN_NAME = 'reg_fee_paid_at'
);
SET @sql := IF(@exists = 0,
  "ALTER TABLE `students` ADD COLUMN `reg_fee_paid_at` DATETIME NULL DEFAULT NULL",
  'SELECT ''reg_fee_paid_at already exists'' AS note');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- 2) Migrate existing student rows (run after columns exist)
-- ---------------------------------------------------------------------------

UPDATE `students` SET `application_status` = 'approved' WHERE `status` = 1;

UPDATE `students` SET `application_status` = 'approved'
WHERE `status` = 0
  AND `username` IS NOT NULL AND `username` != '' AND `username` NOT LIKE 'PENDING%';

UPDATE `students` SET `registration_fee_status` = 'paid'
WHERE `pay_status` = 1 AND `amount` >= 199;

-- ---------------------------------------------------------------------------
-- 3) Reminder log table (email / WhatsApp resend from admin)
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `student_registration_reminder_log` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `channel` ENUM('email','whatsapp') NOT NULL,
  `sent_at` DATETIME NOT NULL,
  KEY `idx_student` (`student_id`),
  KEY `idx_sent` (`sent_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Done. Verify: SHOW COLUMNS FROM students LIKE 'application_status';
