<?php
/**
 * Migration: Add admin reminder columns and dispatch details table. Run once.
 * Access via browser: /shop/migrate-admin-reminders-dispatch.php (then delete on production)
 */
require_once dirname(__DIR__) . '/include/config.php';
if (!$conn) die('DB connection error. Check database config.');

$ok = true;

// Add reminder tracking columns to shop_orders
$r = @mysqli_query($conn, "SHOW COLUMNS FROM shop_orders LIKE 'admin_reminder_count'");
if (!$r || mysqli_num_rows($r) === 0) {
    if (!mysqli_query($conn, "ALTER TABLE shop_orders ADD COLUMN admin_reminder_count INT UNSIGNED DEFAULT 0")) {
        echo "Error adding admin_reminder_count: " . mysqli_error($conn) . "<br>";
        $ok = false;
    }
}
$r = @mysqli_query($conn, "SHOW COLUMNS FROM shop_orders LIKE 'last_admin_reminder_at'");
if (!$r || mysqli_num_rows($r) === 0) {
    if (!mysqli_query($conn, "ALTER TABLE shop_orders ADD COLUMN last_admin_reminder_at DATETIME NULL")) {
        echo "Error adding last_admin_reminder_at: " . mysqli_error($conn) . "<br>";
        $ok = false;
    }
}

// Create shop_order_dispatch table for courier/tracking details
$createDispatch = "CREATE TABLE IF NOT EXISTS shop_order_dispatch (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    courier_service VARCHAR(100) NOT NULL,
    tracking_id VARCHAR(200) NOT NULL,
    dispatch_date DATE NOT NULL,
    remark TEXT NULL,
    receipt_path VARCHAR(500) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY order_id (order_id),
    FOREIGN KEY (order_id) REFERENCES shop_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
if (!mysqli_query($conn, $createDispatch)) {
    echo "Error creating shop_order_dispatch: " . mysqli_error($conn) . "<br>";
    $ok = false;
}

echo $ok ? "Migration completed. Reminder columns and dispatch table ready." : "Some errors occurred.";