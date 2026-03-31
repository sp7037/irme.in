<?php
/**
 * Migration: Add 'dispatched' to shop_orders status. Run once.
 */
require_once dirname(__DIR__) . '/include/config.php';
if (!$conn) die('DB error');
$r = @mysqli_query($conn, "ALTER TABLE shop_orders MODIFY COLUMN status ENUM('pending','paid','failed','cancelled','dispatched') DEFAULT 'pending'");
echo $r ? 'Done. Dispatched status added.' : 'Error or already applied: ' . mysqli_error($conn);
