<?php
/**
 * Cron: Send admin reminder emails for paid orders not yet sent to Shiprocket/dispatched.
 * Run via cron every hour: php cron_admin_reminders.php
 * Or call via HTTP: /shop/cron_admin_reminders.php (ensure .htaccess or server blocks public access; use auth key in production)
 *
 * REMINDER_INTERVAL_MINUTES: Time after which to send next reminder.
 * - Production: 720 (12 hours)
 * - Testing: 2 (2 minutes) – set to 2, run cron every 1–2 mins or call script manually twice
 *
 * Only status=paid receives reminders. After Shiprocket push (shiprocket_sent) or dispatch, reminders stop.
 */
$REMINDER_INTERVAL_MINUTES = 720; // 720 = 12 hours. Use 2 for testing (reminders every 2 mins).

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/send_admin_order_email.php';

if (!$conn) {
    exit(1);
}

$now = date('Y-m-d H:i:s');
$intervalAgo = date('Y-m-d H:i:s', strtotime("-{$REMINDER_INTERVAL_MINUTES} minutes"));

// Orders: status=paid only (shiprocket_sent + dispatched excluded); interval via admin_reminder_count/last_admin_reminder_at
$q = "SELECT id, order_number, created_at, admin_reminder_count, last_admin_reminder_at
      FROM shop_orders
      WHERE status = 'paid'
      AND (
          (admin_reminder_count = 0 AND created_at <= '$intervalAgo')
          OR (last_admin_reminder_at IS NOT NULL AND last_admin_reminder_at <= '$intervalAgo')
      )
      ORDER BY created_at ASC";
$res = mysqli_query($conn, $q);
if (!$res) exit(1);

while ($row = mysqli_fetch_assoc($res)) {
    $orderId = (int)$row['id'];
    $reminderNo = (int)$row['admin_reminder_count'] + 1;

    $sent = shop_send_admin_reminder($conn, $orderId, $reminderNo);
    if ($sent) {
        mysqli_query($conn, "UPDATE shop_orders SET admin_reminder_count = $reminderNo, last_admin_reminder_at = '$now' WHERE id = $orderId");
    }
}
