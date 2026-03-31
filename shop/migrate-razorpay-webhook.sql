-- Razorpay webhook + order columns. Run once on existing DB.
-- 1) Webhook idempotency table
CREATE TABLE IF NOT EXISTS razorpay_webhook_events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id VARCHAR(100) NOT NULL UNIQUE COMMENT 'x-razorpay-event-id',
    event_name VARCHAR(80) NOT NULL,
    received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    order_id INT UNSIGNED NULL COMMENT 'internal shop_orders.id if resolved',
    payment_id VARCHAR(100) NULL COMMENT 'razorpay payment id if present',
    payload_json LONGTEXT NULL,
    processed TINYINT(1) NOT NULL DEFAULT 1,
    INDEX idx_event_id (event_id),
    INDEX idx_received (received_at),
    INDEX idx_event_name (event_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) shop_orders: paid_at, webhook_verified, refunded status
-- Run each ALTER only if the column does not exist (or use shop/migrate-razorpay-webhook.php).
-- ALTER TABLE shop_orders ADD COLUMN paid_at DATETIME NULL DEFAULT NULL;
-- ALTER TABLE shop_orders ADD COLUMN webhook_verified TINYINT(1) NOT NULL DEFAULT 0;

-- Add 'refunded' to status enum (run once)
ALTER TABLE shop_orders MODIFY COLUMN status ENUM('pending','paid','failed','cancelled','dispatched','refunded') DEFAULT 'pending';
