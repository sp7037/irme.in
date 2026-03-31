<?php
/**
 * PhonePe callback - user returns here after payment
 * Handles GET (redirect) or POST (form callback) with payment status
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/mailer.php';

$orderId = (int)($_GET['order'] ?? $_POST['order'] ?? 0);
$code = $_GET['code'] ?? $_POST['code'] ?? '';
$transactionId = $_GET['transactionId'] ?? $_POST['transactionId'] ?? '';

$order = $orderId ? mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_orders WHERE id=$orderId")) : null;

if (!$order) {
    header('Location: checkout.php?product=cms-ed-book&err=invalid');
    exit;
}

// Already paid
if ($order['status'] === 'paid') {
    header('Location: thank-you.php?order=' . $orderId);
    exit;
}

$success = ($code === 'PAYMENT_SUCCESS');

if ($success) {
    mysqli_query($conn, "UPDATE shop_orders SET razorpay_payment_id='" . mysqli_real_escape_string($conn, $transactionId) . "', status='paid' WHERE id=$orderId");

    if (!empty($order['coupon_code'])) {
        mysqli_query($conn, "UPDATE shop_coupons SET used_count = used_count + 1 WHERE UPPER(code) = UPPER('" . mysqli_real_escape_string($conn, $order['coupon_code']) . "')");
    }

    $items = [];
    $r = mysqli_query($conn, "SELECT * FROM shop_order_items WHERE order_id=$orderId");
    while ($row = mysqli_fetch_assoc($r)) {
        $items[] = $row['product_title'] . ' x ' . $row['quantity'] . ' - ₹' . number_format($row['total'], 0);
    }

    $html = '
    <div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;">
        <h2 style="color:#1e3a5f;">Thank You for Your Order!</h2>
        <p>Dear ' . htmlspecialchars($order['customer_name']) . ',</p>
        <p>Your order has been placed successfully via PhonePe.</p>
        <table style="border-collapse:collapse;width:100%;margin:20px 0;">
            <tr><td style="padding:8px;border:1px solid #ddd;"><strong>Order No.</strong></td><td style="padding:8px;border:1px solid #ddd;">' . htmlspecialchars($order['order_number']) . '</td></tr>
            <tr><td style="padding:8px;border:1px solid #ddd;"><strong>Transaction ID</strong></td><td style="padding:8px;border:1px solid #ddd;">' . htmlspecialchars($transactionId) . '</td></tr>
            <tr><td style="padding:8px;border:1px solid #ddd;"><strong>Items</strong></td><td style="padding:8px;border:1px solid #ddd;">' . implode('<br>', $items) . '</td></tr>
            <tr><td style="padding:8px;border:1px solid #ddd;"><strong>Total</strong></td><td style="padding:8px;border:1px solid #ddd;">₹' . number_format($order['total'], 0) . '</td></tr>
        </table>
        <p><strong>Shipping Address:</strong><br>' . nl2br(htmlspecialchars($order['shipping_address'])) . '<br>' . htmlspecialchars($order['shipping_city']) . ', ' . htmlspecialchars($order['shipping_state']) . ' - ' . htmlspecialchars($order['shipping_pincode']) . '</p>
        <p>Best regards,<br><strong>IRME Institute</strong></p>
    </div>';
    shop_send_mail($order['customer_email'], $order['customer_name'], 'Order Confirmation - ' . $order['order_number'], $html);
    if (defined('SHOP_ADMIN_EMAIL')) {
        require_once __DIR__ . '/includes/send_admin_order_email.php';
        shop_send_admin_new_order($conn, $orderId);
    }

    unset($_SESSION['shop_order_id']);
}

header('Location: thank-you.php?order=' . $orderId . ($success ? '' : '&payment=failed'));
exit;
