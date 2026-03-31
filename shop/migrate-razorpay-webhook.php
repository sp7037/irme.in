<?php
/**
 * Run once: create razorpay_webhook_events table and add paid_at, webhook_verified to shop_orders.
 * Access: /shop/migrate-razorpay-webhook.php (then delete or protect on live)
 */
require_once dirname(__DIR__) . '/include/config.php';

$host = $_SERVER['HTTP_HOST'] ?? '';
if (!$conn) {
    die('Database connection failed.');
}
if (!in_array($host, ['localhost', '127.0.0.1'], true) && php_sapi_name() !== 'cli') {
    die('Run on localhost only or via CLI.');
}

$ok = true;

// 1) Webhook events table
$sql = "CREATE TABLE IF NOT EXISTS razorpay_webhook_events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id VARCHAR(100) NOT NULL UNIQUE,
    event_name VARCHAR(80) NOT NULL,
    received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    order_id INT UNSIGNED NULL,
    payment_id VARCHAR(100) NULL,
    payload_json LONGTEXT NULL,
    processed TINYINT(1) NOT NULL DEFAULT 1,
    INDEX idx_event_id (event_id),
    INDEX idx_received (received_at),
    INDEX idx_event_name (event_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
if (!mysqli_query($conn, $sql)) {
    echo "Error creating razorpay_webhook_events: " . mysqli_error($conn) . "<br>";
    $ok = false;
} else {
    echo "razorpay_webhook_events table OK.<br>";
}

// 2) paid_at
$r = @mysqli_query($conn, "SHOW COLUMNS FROM shop_orders LIKE 'paid_at'");
if ($r && mysqli_num_rows($r) === 0) {
    if (!mysqli_query($conn, "ALTER TABLE shop_orders ADD COLUMN paid_at DATETIME NULL DEFAULT NULL")) {
        echo "Error adding paid_at: " . mysqli_error($conn) . "<br>";
        $ok = false;
    } else {
        echo "shop_orders.paid_at added.<br>";
    }
} else {
    echo "shop_orders.paid_at already exists.<br>";
}

// 3) webhook_verified
$r = @mysqli_query($conn, "SHOW COLUMNS FROM shop_orders LIKE 'webhook_verified'");
if ($r && mysqli_num_rows($r) === 0) {
    if (!mysqli_query($conn, "ALTER TABLE shop_orders ADD COLUMN webhook_verified TINYINT(1) NOT NULL DEFAULT 0")) {
        echo "Error adding webhook_verified: " . mysqli_error($conn) . "<br>";
        $ok = false;
    } else {
        echo "shop_orders.webhook_verified added.<br>";
    }
} else {
    echo "shop_orders.webhook_verified already exists.<br>";
}

// 4) Add refunded to status enum
@mysqli_query($conn, "ALTER TABLE shop_orders MODIFY COLUMN status ENUM('pending','paid','failed','cancelled','dispatched','refunded') DEFAULT 'pending'");
echo "shop_orders.status enum (refunded) updated.<br>";

if ($ok) {
    echo "<h3>Razorpay webhook migration done.</h3>";
} else {
    echo "<h3>Some steps failed. Check errors above.</h3>";
}
