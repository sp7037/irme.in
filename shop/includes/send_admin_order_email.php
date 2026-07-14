<?php
/**
 * Send admin order notification emails: new order, reminders (every 12h), dispatched thanks.
 * Requires: $conn, shop/includes/mailer.php loaded (shop_send_mail).
 */
function shop_get_order_summary_html($conn, $order) {
    $orderId = (int)$order['id'];
    $items = [];
    $r = mysqli_query($conn, "SELECT * FROM shop_order_items WHERE order_id=$orderId");
    if ($r) {
        while ($row = mysqli_fetch_assoc($r)) {
            $items[] = $row['product_title'] . ' x ' . $row['quantity'] . ' - ₹' . number_format($row['total'], 0);
        }
    }
    $paymentDisplay = $order['razorpay_payment_id'] ?? $order['phonepe_provider_txn_id'] ?? $order['phonepe_txn_id'] ?? '-';
    $isCod = (($order['payment_method'] ?? '') === 'cod' || ($order['gateway'] ?? '') === 'cod');
    if ($isCod) {
        $paymentDisplay = 'Cash on Delivery';
    }
    $paymentLabel = $isCod ? 'Payment' : 'Payment ID';
    $phoneRow = !empty($order['customer_phone']) ? '<tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Phone</td><td style="padding:12px 16px;border:1px solid #e8ecf0;">' . htmlspecialchars($order['customer_phone']) . '</td></tr>' : '';
    return [
        'items' => $items,
        'paymentDisplay' => $paymentDisplay,
        'paymentLabel' => $paymentLabel,
        'isCod' => $isCod,
        'phoneRow' => $phoneRow,
    ];
}

/**
 * Send admin email: New order received (order summary + payment summary)
 */
function shop_send_admin_new_order($conn, $orderId) {
    // Ensure mail config loaded so SHOP_ADMIN_EMAIL is defined (e.g. on live if include order differs)
    if (!defined('SHOP_ADMIN_EMAIL')) {
        $cfg = dirname(__FILE__) . '/mail_config.php';
        if (file_exists($cfg)) require_once $cfg;
    }
    if (!$conn || !function_exists('shop_send_mail') || !defined('SHOP_ADMIN_EMAIL') || !SHOP_ADMIN_EMAIL) return false;
    $orderId = (int)$orderId;
    $order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_orders WHERE id=$orderId"));
    if (!$order) return false;

    $sum = shop_get_order_summary_html($conn, $order);
    $orderDate = date('d M Y H:i', strtotime($order['created_at']));

    $html = '
    <div style="font-family:\'Segoe UI\',Arial,sans-serif;max-width:600px;margin:0 auto;background:#ffffff;">
        <table width="100%" cellpadding="0" cellspacing="0" style="background:#c9302c;padding:24px 32px;">
            <tr><td><h1 style="margin:0;color:#ffffff;font-size:20px;font-weight:600;">IRME Shop – New Order Alert</h1><p style="margin:8px 0 0;color:#fecaca;font-size:14px;">Admin Notification</p></td></tr>
        </table>
        <div style="padding:32px;">
            <p style="margin:0 0 20px;font-size:16px;color:#334155;line-height:1.6;"><strong>Dear IRME Shop Admin,</strong></p>
            <p style="margin:0 0 24px;font-size:16px;color:#475569;line-height:1.6;">You have received a new ' . ($sum['isCod'] ? 'COD' : 'paid') . ' order today. Please process and dispatch at the earliest.</p>
            <div style="margin:24px 0;padding:16px;background:#fef2f2;border-radius:8px;border-left:4px solid #c9302c;">
                <p style="margin:0;font-size:18px;font-weight:600;color:#991b1b;">Order No. ' . htmlspecialchars($order['order_number']) . '</p>
                <p style="margin:8px 0 0;font-size:14px;color:#b91c1c;">' . $orderDate . '</p>
            </div>
            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:24px 0;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;">
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;width:140px;">Customer</td><td style="padding:12px 16px;border:1px solid #e8ecf0;">' . htmlspecialchars($order['customer_name']) . '</td></tr>
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Email</td><td style="padding:12px 16px;border:1px solid #e8ecf0;">' . htmlspecialchars($order['customer_email']) . '</td></tr>
                ' . $sum['phoneRow'] . '
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">' . $sum['paymentLabel'] . '</td><td style="padding:12px 16px;border:1px solid #e8ecf0;"><small>' . htmlspecialchars($sum['paymentDisplay']) . '</small></td></tr>
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Items</td><td style="padding:12px 16px;border:1px solid #e8ecf0;">' . implode('<br>', $sum['items']) . '</td></tr>
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Subtotal</td><td style="padding:12px 16px;border:1px solid #e8ecf0;">₹' . number_format($order['subtotal'], 0) . '</td></tr>
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Discount</td><td style="padding:12px 16px;border:1px solid #e8ecf0;">' . (floatval($order['discount_amount']) > 0 ? '-₹' . number_format($order['discount_amount'], 0) . ($order['coupon_code'] ? ' (' . htmlspecialchars($order['coupon_code']) . ')' : '') : '-') . '</td></tr>
                ' . (floatval($order['shipping_charge'] ?? 0) > 0 ? '<tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">COD Shipping</td><td style="padding:12px 16px;border:1px solid #e8ecf0;">₹' . number_format($order['shipping_charge'], 0) . '</td></tr>' : '') . '
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Total</td><td style="padding:12px 16px;border:1px solid #e8ecf0;font-weight:600;color:#1e3a5f;font-size:18px;">₹' . number_format($order['total'], 0) . '</td></tr>
            </table>
            <div style="margin:24px 0;padding:20px;background:#f1f5f9;border-radius:8px;border-left:4px solid #1e3a5f;">
                <p style="margin:0 0 8px;font-size:14px;font-weight:600;color:#334155;">Shipping Address</p>
                <p style="margin:0;font-size:15px;color:#475569;line-height:1.6;">' . nl2br(htmlspecialchars($order['shipping_address'])) . '<br>' . htmlspecialchars($order['shipping_city']) . ', ' . htmlspecialchars($order['shipping_state']) . ' - ' . htmlspecialchars($order['shipping_pincode']) . '</p>
            </div>
        </div>
        <table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;padding:24px 32px;border-top:1px solid #e2e8f0;">
            <tr><td><p style="margin:0;font-size:14px;color:#64748b;">Best regards,<br><strong style="color:#1e3a5f;">IRME Shop</strong></p></td></tr>
        </table>
    </div>';
    return shop_send_mail(SHOP_ADMIN_EMAIL, 'IRME Shop Admin', '[ADMIN] New Order Received - ' . $order['order_number'] . ' (' . $orderDate . ')', $html);
}

/**
 * Send admin reminder email (Reminder 1, 2, 3...)
 */
function shop_send_admin_reminder($conn, $orderId, $reminderNo) {
    if (!$conn || !function_exists('shop_send_mail') || !defined('SHOP_ADMIN_EMAIL')) return false;
    $orderId = (int)$orderId;
    $order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_orders WHERE id=$orderId"));
    if (!$order) return false;

    $orderDate = date('d M Y', strtotime($order['created_at']));
    $msg = $reminderNo === 1
        ? "This is a <strong>reminder</strong> for you to dispatch the order."
        : "Please dispatch the order at the earliest. This is <strong>Reminder #{$reminderNo}</strong>.";

    $html = '
    <div style="font-family:\'Segoe UI\',Arial,sans-serif;max-width:600px;margin:0 auto;background:#ffffff;">
        <table width="100%" cellpadding="0" cellspacing="0" style="background:#c9302c;padding:24px 32px;">
            <tr><td><h1 style="margin:0;color:#ffffff;font-size:20px;font-weight:600;">IRME Shop – Dispatch Reminder #' . (int)$reminderNo . '</h1><p style="margin:8px 0 0;color:#fecaca;font-size:14px;">Admin Notification</p></td></tr>
        </table>
        <div style="padding:32px;">
            <p style="margin:0 0 20px;font-size:16px;color:#334155;line-height:1.6;"><strong>Dear IRME Shop Admin,</strong></p>
            <p style="margin:0 0 24px;font-size:16px;color:#475569;line-height:1.6;">' . $msg . '</p>
            <div style="margin:24px 0;padding:16px;background:#fef2f2;border-radius:8px;border-left:4px solid #c9302c;">
                <p style="margin:0;font-size:18px;font-weight:600;color:#991b1b;">Order No. ' . htmlspecialchars($order['order_number']) . '</p>
                <p style="margin:8px 0 0;font-size:14px;color:#b91c1c;">Received ' . $orderDate . '</p>
            </div>
            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:24px 0;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;">
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Customer</td><td style="padding:12px 16px;border:1px solid #e8ecf0;">' . htmlspecialchars($order['customer_name']) . '</td></tr>
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Total</td><td style="padding:12px 16px;border:1px solid #e8ecf0;font-weight:600;">₹' . number_format($order['total'], 0) . '</td></tr>
            </table>
            <p style="margin:24px 0 0;font-size:15px;color:#64748b;">Please mark the order as dispatched in the admin panel once shipped.</p>
        </div>
        <table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;padding:24px 32px;border-top:1px solid #e2e8f0;">
            <tr><td><p style="margin:0;font-size:14px;color:#64748b;">Best regards,<br><strong style="color:#1e3a5f;">IRME Shop</strong></p></td></tr>
        </table>
    </div>';
    return shop_send_mail(SHOP_ADMIN_EMAIL, 'IRME Shop Admin', '[ADMIN] Reminder #' . $reminderNo . ' - Dispatch Order ' . $order['order_number'] . ' (Received ' . $orderDate . ')', $html);
}

/**
 * Send admin thank you email when order is dispatched
 */
function shop_send_admin_dispatched_thanks($conn, $orderId) {
    if (!$conn || !function_exists('shop_send_mail') || !defined('SHOP_ADMIN_EMAIL')) return false;
    $orderId = (int)$orderId;
    $order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_orders WHERE id=$orderId"));
    if (!$order) return false;

    $orderDate = date('d M Y', strtotime($order['created_at']));
    $html = '
    <div style="font-family:\'Segoe UI\',Arial,sans-serif;max-width:600px;margin:0 auto;background:#ffffff;">
        <table width="100%" cellpadding="0" cellspacing="0" style="background:#28a745;padding:24px 32px;">
            <tr><td><h1 style="margin:0;color:#ffffff;font-size:20px;font-weight:600;">IRME Shop – Order Dispatched</h1><p style="margin:8px 0 0;color:#bbf7d0;font-size:14px;">Admin Confirmation</p></td></tr>
        </table>
        <div style="padding:32px;">
            <p style="margin:0 0 20px;font-size:16px;color:#334155;line-height:1.6;"><strong>Dear IRME Shop Admin,</strong></p>
            <p style="margin:0 0 24px;font-size:16px;color:#475569;line-height:1.6;">Thank you for dispatching the order. Reminder emails will stop for this order.</p>
            <div style="margin:24px 0;padding:16px;background:#dcfce7;border-radius:8px;border-left:4px solid #28a745;">
                <p style="margin:0;font-size:18px;font-weight:600;color:#166534;">Order No. ' . htmlspecialchars($order['order_number']) . '</p>
                <p style="margin:8px 0 0;font-size:14px;color:#15803d;">Received ' . $orderDate . ' | Customer: ' . htmlspecialchars($order['customer_name']) . '</p>
            </div>
        </div>
        <table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;padding:24px 32px;border-top:1px solid #e2e8f0;">
            <tr><td><p style="margin:0;font-size:14px;color:#64748b;">Best regards,<br><strong style="color:#1e3a5f;">IRME Shop</strong></p></td></tr>
        </table>
    </div>';
    return shop_send_mail(SHOP_ADMIN_EMAIL, 'IRME Shop Admin', '[ADMIN] Thank You - Order ' . $order['order_number'] . ' Dispatched (Received ' . $orderDate . ')', $html);
}

/**
 * Admin: order created, payment not completed yet (customer may close Razorpay).
 */
function shop_send_admin_pending_payment($conn, $orderId, $resumeUrl = '') {
    if (!defined('SHOP_ADMIN_EMAIL')) {
        $cfg = dirname(__FILE__) . '/mail_config.php';
        if (file_exists($cfg)) {
            require_once $cfg;
        }
    }
    if (!$conn || !function_exists('shop_send_mail') || !defined('SHOP_ADMIN_EMAIL') || !SHOP_ADMIN_EMAIL) {
        return false;
    }
    $orderId = (int) $orderId;
    $order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_orders WHERE id=$orderId"));
    if (!$order) {
        return false;
    }

    $sum = shop_get_order_summary_html($conn, $order);
    $orderDate = date('d M Y H:i', strtotime($order['created_at']));
    $resumeBlock = $resumeUrl !== ''
        ? '<p style="margin:16px 0 0;font-size:14px;color:#475569;">Customer resume link (share only if needed):<br><a href="' . htmlspecialchars($resumeUrl) . '" style="color:#2563eb;word-break:break-all;">' . htmlspecialchars($resumeUrl) . '</a></p>'
        : '';

    $html = '
    <div style="font-family:\'Segoe UI\',Arial,sans-serif;max-width:600px;margin:0 auto;background:#ffffff;">
        <table width="100%" cellpadding="0" cellspacing="0" style="background:#ca8a04;padding:24px 32px;">
            <tr><td><h1 style="margin:0;color:#ffffff;font-size:20px;font-weight:600;">IRME Shop – Payment Pending</h1><p style="margin:8px 0 0;color:#fef9c3;font-size:14px;">Order saved; customer has not paid yet</p></td></tr>
        </table>
        <div style="padding:32px;">
            <p style="margin:0 0 20px;font-size:16px;color:#334155;line-height:1.6;"><strong>Dear IRME Shop Admin,</strong></p>
            <p style="margin:0 0 24px;font-size:16px;color:#475569;line-height:1.6;">A new checkout was started. Payment is still <strong>pending</strong>. Follow up if the customer abandoned the Razorpay window.</p>
            <div style="margin:24px 0;padding:16px;background:#fefce8;border-radius:8px;border-left:4px solid #ca8a04;">
                <p style="margin:0;font-size:18px;font-weight:600;color:#854d0e;">Order No. ' . htmlspecialchars($order['order_number']) . '</p>
                <p style="margin:8px 0 0;font-size:14px;color:#a16207;">' . $orderDate . ' · Status: pending</p>
            </div>
            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:24px 0;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;">
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;width:140px;">Customer</td><td style="padding:12px 16px;border:1px solid #e8ecf0;">' . htmlspecialchars($order['customer_name']) . '</td></tr>
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Email</td><td style="padding:12px 16px;border:1px solid #e8ecf0;">' . htmlspecialchars($order['customer_email']) . '</td></tr>
                ' . $sum['phoneRow'] . '
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Items</td><td style="padding:12px 16px;border:1px solid #e8ecf0;">' . implode('<br>', $sum['items']) . '</td></tr>
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Total due</td><td style="padding:12px 16px;border:1px solid #e8ecf0;font-weight:600;color:#1e3a5f;font-size:18px;">₹' . number_format($order['total'], 0) . '</td></tr>
            </table>
            <div style="margin:24px 0;padding:20px;background:#f1f5f9;border-radius:8px;border-left:4px solid #1e3a5f;">
                <p style="margin:0 0 8px;font-size:14px;font-weight:600;color:#334155;">Shipping Address</p>
                <p style="margin:0;font-size:15px;color:#475569;line-height:1.6;">' . nl2br(htmlspecialchars($order['shipping_address'])) . '<br>' . htmlspecialchars($order['shipping_city']) . ', ' . htmlspecialchars($order['shipping_state']) . ' - ' . htmlspecialchars($order['shipping_pincode']) . '</p>
            </div>
            ' . $resumeBlock . '
        </div>
        <table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;padding:24px 32px;border-top:1px solid #e2e8f0;">
            <tr><td><p style="margin:0;font-size:14px;color:#64748b;">IRME Shop</p></td></tr>
        </table>
    </div>';
    return shop_send_mail(SHOP_ADMIN_EMAIL, 'IRME Shop Admin', '[ADMIN] Payment Pending – ' . $order['order_number'] . ' (' . $orderDate . ')', $html);
}
