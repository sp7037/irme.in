<?php
/**
 * Verify Razorpay payment, update order, send thank you email
 */
require_once __DIR__ . '/config.php';
require_once dirname(__DIR__) . '/razorpay-php/Razorpay.php';
require_once __DIR__ . '/includes/mailer.php';

use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;

$orderId = (int)($_SESSION['shop_order_id'] ?? 0);
$rzOrderId = $_SESSION['shop_rz_order_id'] ?? '';
$paymentId = $_POST['razorpay_payment_id'] ?? '';
$signature = $_POST['razorpay_signature'] ?? '';

if (!$orderId || !$rzOrderId || !$paymentId || !$signature) {
    header('Location: checkout.php?product=cms-ed-book&err=invalid');
    exit;
}

$order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_orders WHERE id=$orderId"));
if (!$order || $order['status'] === 'paid') {
    header('Location: thank-you.php?order=' . $orderId);
    exit;
}

$success = false;
try {
    $api = new Api($keyId, $keySecret);
    $api->utility->verifyPaymentSignature([
        'razorpay_order_id' => $rzOrderId,
        'razorpay_payment_id' => $paymentId,
        'razorpay_signature' => $signature
    ]);
    $success = true;
} catch (SignatureVerificationError $e) {
    if ($conn) {
        mysqli_query($conn, "UPDATE shop_orders SET status='failed' WHERE id=$orderId");
    }
    header('Location: checkout.php?product=cms-ed-book&err=verify');
    exit;
} catch (Throwable $e) {
    error_log('verify-payment Razorpay error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    header('Location: thank-you.php?order=' . $orderId . '&pending=1');
    exit;
}

if ($success) {
    try {
        $now = date('Y-m-d H:i:s');
        $paymentIdEsc = mysqli_real_escape_string($conn, $paymentId);
        $setClause = "razorpay_payment_id='$paymentIdEsc', status='paid'";
        $hasPaidAt = $conn && mysqli_fetch_row(mysqli_query($conn, "SHOW COLUMNS FROM shop_orders LIKE 'paid_at'"));
        if ($hasPaidAt) {
            $setClause .= ", paid_at='$now'";
        }
        mysqli_query($conn, "UPDATE shop_orders SET $setClause WHERE id=$orderId");

        if (!empty($order['coupon_code'])) {
            mysqli_query($conn, "UPDATE shop_coupons SET used_count = used_count + 1 WHERE UPPER(code) = UPPER('" . mysqli_real_escape_string($conn, $order['coupon_code']) . "')");
        }

        // Ensure mail config is loaded (SHOP_ADMIN_EMAIL) before sending
        $mailConfigPath = __DIR__ . '/includes/mail_config.php';
        if (file_exists($mailConfigPath)) {
            require_once $mailConfigPath;
        }
        require_once __DIR__ . '/includes/send_order_email.php';
        require_once __DIR__ . '/includes/send_admin_order_email.php';
        // Send admin first (to SHOP_ADMIN_EMAIL), then customer (to order customer_email). BCC admin on customer email as fallback.
        shop_send_admin_new_order($conn, $orderId);
        shop_send_order_confirmation($conn, $orderId, $paymentId);
    } catch (Throwable $e) {
        error_log('verify-payment success block: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    }
    unset($_SESSION['shop_order_id'], $_SESSION['shop_rz_order_id']);
}

header('Location: thank-you.php?order=' . $orderId);
exit;
