<?php
/**
 * Called from Razorpay checkout when user closes modal (ondismiss) or payment.failed.
 * Sends admin pending + customer resume emails once per order (not on Pay Now load).
 */
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'method']);
    exit;
}

$orderId = (int) ($_POST['order_id'] ?? 0);
if ($orderId <= 0) {
    $raw = file_get_contents('php://input');
    if ($raw !== '') {
        $j = json_decode($raw, true);
        if (is_array($j) && !empty($j['order_id'])) {
            $orderId = (int) $j['order_id'];
        }
    }
}

$sessOrder = (int) ($_SESSION['shop_order_id'] ?? 0);
// Same browser session that opened this checkout must match
if ($orderId <= 0 || $orderId !== $sessOrder || !$conn) {
    echo json_encode(['ok' => true]);
    exit;
}

function shop_ensure_dropout_email_column($conn): void
{
    static $done = false;
    if ($done || !$conn) {
        return;
    }
    $r = mysqli_query($conn, "SHOW COLUMNS FROM shop_orders LIKE 'dropout_email_sent'");
    if ($r && mysqli_num_rows($r) > 0) {
        $done = true;
        return;
    }
    @mysqli_query($conn, 'ALTER TABLE shop_orders ADD COLUMN dropout_email_sent TINYINT(1) NOT NULL DEFAULT 0');
    $done = true;
}

function shop_claim_dropout_once($conn, int $orderId): bool
{
    shop_ensure_dropout_email_column($conn);
    $orderIdEsc = (int) $orderId;
    $chk = mysqli_query($conn, "SHOW COLUMNS FROM shop_orders LIKE 'dropout_email_sent'");
    if ($chk && mysqli_num_rows($chk) > 0) {
        $res = mysqli_query(
            $conn,
            "UPDATE shop_orders SET dropout_email_sent = 1 WHERE id = $orderIdEsc AND status = 'pending' AND dropout_email_sent = 0"
        );
        return $res && mysqli_affected_rows($conn) === 1;
    }
    // DB column not available: dedupe per session only
    $sk = 'shop_dropout_sent_' . $orderIdEsc;
    if (!empty($_SESSION[$sk])) {
        return false;
    }
    $ord = mysqli_fetch_assoc(mysqli_query($conn, "SELECT status FROM shop_orders WHERE id = $orderIdEsc"));
    if (!$ord || ($ord['status'] ?? '') !== 'pending') {
        return false;
    }
    $_SESSION[$sk] = true;
    return true;
}

if (!shop_claim_dropout_once($conn, $orderId)) {
    echo json_encode(['ok' => true]);
    exit;
}

$orderIdEsc = (int) $orderId;

try {
    require_once __DIR__ . '/includes/mail_config.php';
    require_once __DIR__ . '/includes/mailer.php';
    require_once __DIR__ . '/includes/order_resume.php';
    require_once __DIR__ . '/includes/send_order_email.php';
    require_once __DIR__ . '/includes/send_admin_order_email.php';

    $order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_orders WHERE id=$orderIdEsc"));
    if (!$order || ($order['status'] ?? '') !== 'pending') {
        echo json_encode(['ok' => true]);
        exit;
    }

    $resumeUrl = shop_order_resume_url($orderIdEsc, (string) $order['order_number']);
    shop_send_admin_pending_payment($conn, $orderIdEsc, $resumeUrl);
    if ($resumeUrl !== '') {
        shop_send_customer_payment_pending($conn, $orderIdEsc, $resumeUrl);
    }
} catch (Throwable $e) {
    error_log('notify-payment-dropout: ' . $e->getMessage());
    $col = mysqli_query($conn, "SHOW COLUMNS FROM shop_orders LIKE 'dropout_email_sent'");
    if ($col && mysqli_num_rows($col) > 0) {
        @mysqli_query($conn, "UPDATE shop_orders SET dropout_email_sent = 0 WHERE id = $orderIdEsc AND status = 'pending'");
    } else {
        unset($_SESSION['shop_dropout_sent_' . $orderIdEsc]);
    }
}

echo json_encode(['ok' => true]);
