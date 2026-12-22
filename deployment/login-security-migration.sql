-- IRME login security tables and admin email/status columns.
-- Safe to run more than once. Application code also creates these automatically.

ALTER TABLE admin MODIFY password VARCHAR(255) NOT NULL;

SET @exist := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'admin' AND column_name = 'email'
);
SET @sql := IF(@exist = 0, 'ALTER TABLE admin ADD COLUMN email VARCHAR(255) NULL AFTER username', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'admin' AND column_name = 'status'
);
SET @sql := IF(@exist = 0, 'ALTER TABLE admin ADD COLUMN status INT NOT NULL DEFAULT 1', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

ALTER TABLE students MODIFY password VARCHAR(255) NOT NULL;

CREATE TABLE IF NOT EXISTS irme_trusted_devices (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  role VARCHAR(20) NOT NULL,
  user_id BIGINT NOT NULL,
  token_hash CHAR(64) NOT NULL,
  user_agent VARCHAR(255) NULL,
  ip_address VARCHAR(45) NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_irme_trusted_token (token_hash),
  KEY idx_irme_trusted_user (role, user_id),
  KEY idx_irme_trusted_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS irme_password_resets (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  role VARCHAR(20) NOT NULL,
  user_id BIGINT NOT NULL,
  email VARCHAR(190) NOT NULL,
  otp_hash VARCHAR(255) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_irme_reset_lookup (role, email),
  KEY idx_irme_reset_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
