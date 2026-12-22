<?php
/**
 * Ensure BASE_URL / SHOP_BASE for absolute links in mail bodies (admin/cron safe).
 */
require_once __DIR__ . '/../../include/irme_contact.php';

if (!function_exists('shop_mail_ensure_shop_globals')) {
    function shop_mail_ensure_shop_globals(): void
    {
        global $BASE_URL, $SHOP_BASE;
        if (isset($SHOP_BASE) && $SHOP_BASE !== '') {
            return;
        }
        $host = preg_replace('/:\d+$/', '', strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? ''))));
        $isLocal = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
        $BASE_URL = $isLocal ? '/irme.in' : '';
        $SHOP_BASE = $isLocal ? '/irme.in/shop' : '/shop';
    }
}

if (!function_exists('shop_mail_require_public_url')) {
    function shop_mail_require_public_url(): void
    {
        if (!function_exists('shop_get_public_base_url')) {
            require_once __DIR__ . '/order_resume.php';
        }
        shop_mail_ensure_shop_globals();
    }
}

if (!function_exists('shop_mail_normalize_image_src')) {
    /**
     * Fix common image URL mistakes so Gmail/proxies can fetch the file (HTTP 200).
     * - Strips #fragments (never sent to server; bad data sometimes includes #https://...)
     * - Collapses duplicate extensions, e.g. CMSED_Book_title_front.jpeg.jpeg → .jpeg
     */
    function shop_mail_normalize_image_src(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (strpos($url, '#') !== false) {
            $url = explode('#', $url, 2)[0];
        }
        $url = trim($url);
        $url = html_entity_decode($url, ENT_QUOTES, 'UTF-8');
        $prev = '';
        while ($prev !== $url) {
            $prev = $url;
            $url = preg_replace('#(\.(?:jpe?g|png|gif|webp|svg))\1+$#i', '$1', $url);
        }
        return $url;
    }
}

if (!function_exists('shop_mail_force_https_irme')) {
    /** Gmail and clients fetch images better over HTTPS; upgrade bare http for irme.in. */
    function shop_mail_force_https_irme(string $url): string
    {
        if ($url === '') {
            return '';
        }
        if (preg_match('#^http://(www\.)?irme\.in#i', $url)) {
            return preg_replace('#^http://#i', 'https://', $url);
        }
        return $url;
    }
}

if (!function_exists('shop_mail_absolutize_url')) {
    function shop_mail_absolutize_url(string $path): string
    {
        shop_mail_require_public_url();
        $path = trim($path);
        if ($path === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $path)) {
            return shop_mail_force_https_irme($path);
        }
        $root = shop_get_public_base_url();
        $out = $root . ($path[0] === '/' ? '' : '/') . $path;
        return shop_mail_force_https_irme($out);
    }
}

if (!function_exists('shop_mail_checkout_url')) {
    function shop_mail_checkout_url(?string $slug): string
    {
        shop_mail_require_public_url();
        global $SHOP_BASE;
        $sp = isset($SHOP_BASE) ? (string) $SHOP_BASE : '/shop';
        $slug = trim((string) $slug);
        if ($slug === '') {
            $slug = 'cms-ed-book';
        }
        return shop_get_public_base_url() . $sp . '/checkout.php?product=' . rawurlencode($slug);
    }
}

if (!function_exists('shop_mail_shop_index_url')) {
    function shop_mail_shop_index_url(?string $slug): string
    {
        shop_mail_require_public_url();
        global $SHOP_BASE;
        $sp = isset($SHOP_BASE) ? (string) $SHOP_BASE : '/shop';
        $slug = trim((string) $slug);
        if ($slug === '') {
            return shop_get_public_base_url() . $sp . '/';
        }
        return shop_get_public_base_url() . $sp . '/?product=' . rawurlencode($slug);
    }
}

if (!function_exists('shop_get_order_items_with_products')) {
    function shop_get_order_items_with_products($conn, int $orderId): array
    {
        $orderId = (int) $orderId;
        if (!$conn || $orderId <= 0) {
            return [];
        }
        $rows = [];
        $q = mysqli_query(
            $conn,
            "SELECT oi.*, p.slug AS product_slug, p.image_url, p.title AS product_db_title
             FROM shop_order_items oi
             LEFT JOIN shop_products p ON p.id = oi.product_id
             WHERE oi.order_id = $orderId"
        );
        if ($q) {
            while ($r = mysqli_fetch_assoc($q)) {
                $rows[] = $r;
            }
        }
        return $rows;
    }
}

if (!function_exists('shop_build_whatsapp_payment_reminder_text')) {
    /**
     * Multi-line WhatsApp body: order summary + product lines + image URLs + shop + pay links.
     * Note: wa.me only supports plain text — images appear as tappable links (full file size on server).
     */
    function shop_build_whatsapp_payment_reminder_text($conn, array $order, string $resumeUrl): string
    {
        shop_mail_require_public_url();
        $name = trim((string) ($order['customer_name'] ?? 'Customer'));
        $on = (string) ($order['order_number'] ?? '');
        $total = number_format((float) ($order['total'] ?? 0), 0);
        $lines = ["Hello {$name},", '', "Your IRME order *{$on}* (₹{$total}) is still *waiting for payment*. No charge has been made yet.", '', '*Your order includes:*'];
        $items = shop_get_order_items_with_products($conn, (int) ($order['id'] ?? 0));
        if (empty($items)) {
            $lines[] = '• (see email for details)';
        } else {
            $n = 0;
            foreach ($items as $it) {
                $n++;
                $title = trim((string) ($it['product_title'] ?? $it['product_db_title'] ?? 'Item'));
                $qty = (int) ($it['quantity'] ?? 1);
                $lineTotal = number_format((float) ($it['total'] ?? 0), 0);
                $lines[] = "*{$n})* {$title}";
                $lines[] = "   Qty ×{$qty} — ₹{$lineTotal}";
                $slug = trim((string) ($it['product_slug'] ?? ''));
                if ($slug !== '') {
                    $lines[] = '   Shop: ' . shop_mail_shop_index_url($slug);
                }
                $imgRaw = shop_mail_normalize_image_src((string) ($it['image_url'] ?? ''));
                if ($imgRaw !== '') {
                    $imgAbs = shop_mail_absolutize_url($imgRaw);
                    if ($imgAbs !== '') {
                        $lines[] = '   Full-size product photo:';
                        $lines[] = '   ' . $imgAbs;
                    }
                }
                if ($n < count($items)) {
                    $lines[] = '';
                }
            }
        }
        $lines[] = '';
        $lines[] = '*Review / checkout (cart):*';
        $firstSlug = '';
        if (!empty($items)) {
            $firstSlug = trim((string) ($items[0]['product_slug'] ?? ''));
        }
        $lines[] = shop_mail_checkout_url($firstSlug);
        $lines[] = '';
        $lines[] = '*Pay securely (resume payment):*';
        $lines[] = $resumeUrl;
        $lines[] = '';
        $lines[] = '— IRME Institute';
        return implode("\n", $lines);
    }
}

/**
 * Send order confirmation email. Used by verify-payment.php and webhook.
 * Requires: $conn, and shop/includes/mailer.php loaded (for shop_send_mail).
 */
function shop_send_order_confirmation($conn, $orderId, $paymentId = '') {
    if (!$conn || !function_exists('shop_send_mail')) {
        return false;
    }
    $orderId = (int)$orderId;
    $order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_orders WHERE id=$orderId"));
    if (!$order || empty($order['customer_email'])) {
        return false;
    }
    $items = [];
    $r = mysqli_query($conn, "SELECT * FROM shop_order_items WHERE order_id=$orderId");
    if ($r) {
        while ($row = mysqli_fetch_assoc($r)) {
            $items[] = $row['product_title'] . ' x ' . $row['quantity'] . ' - ₹' . number_format($row['total'], 0);
        }
    }
    $paymentDisplay = $paymentId !== '' ? $paymentId : ($order['razorpay_payment_id'] ?? '');
    $isCod = (($order['payment_method'] ?? '') === 'cod' || ($order['gateway'] ?? '') === 'cod');
    if ($isCod) {
        $paymentDisplay = 'Cash on Delivery';
    }
    $shippingRow = '';
    if (!empty($order['shipping_charge']) && floatval($order['shipping_charge']) > 0) {
        $shippingRow = '<tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Shipping</td><td style="padding:12px 16px;border:1px solid #e8ecf0;">₹' . number_format($order['shipping_charge'], 0) . ' (COD)</td></tr>';
    }
    $paymentLabel = $isCod ? 'Payment Method' : 'Payment ID';
    $confirmText = $isCod
        ? 'Thank you for your order. Your Cash on Delivery order is confirmed and we will dispatch your items at the earliest. Please keep cash ready at delivery.'
        : 'Thank you for your order. We have received your payment and will dispatch your items at the earliest.';
    $phoneRow = !empty($order['customer_phone']) ? '<tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Phone</td><td style="padding:12px 16px;border:1px solid #e8ecf0;">' . htmlspecialchars($order['customer_phone']) . '</td></tr>' : '';
    $html = '
    <div style="font-family:\'Segoe UI\',Arial,sans-serif;max-width:600px;margin:0 auto;background:#ffffff;">
        <table width="100%" cellpadding="0" cellspacing="0" style="background:#1e3a5f;padding:24px 32px;">
            <tr><td><h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:600;">IRME Institute</h1><p style="margin:8px 0 0;color:#94a3b8;font-size:14px;">Order Confirmation</p></td></tr>
        </table>
        <div style="padding:32px;">
            <p style="margin:0 0 24px;font-size:16px;color:#334155;line-height:1.6;">Dear ' . htmlspecialchars($order['customer_name']) . ',</p>
            <p style="margin:0 0 24px;font-size:16px;color:#475569;line-height:1.6;">' . $confirmText . '</p>
            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:24px 0;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;">
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;width:140px;">Order No.</td><td style="padding:12px 16px;border:1px solid #e8ecf0;font-weight:600;color:#1e3a5f;">' . htmlspecialchars($order['order_number']) . '</td></tr>
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">' . $paymentLabel . '</td><td style="padding:12px 16px;border:1px solid #e8ecf0;">' . htmlspecialchars($paymentDisplay) . '</td></tr>
                ' . $phoneRow . '
                ' . $shippingRow . '
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Items</td><td style="padding:12px 16px;border:1px solid #e8ecf0;">' . implode('<br>', $items) . '</td></tr>
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Total Amount</td><td style="padding:12px 16px;border:1px solid #e8ecf0;font-weight:600;color:#1e3a5f;font-size:18px;">₹' . number_format($order['total'], 0) . '</td></tr>
            </table>
            <div style="margin:24px 0;padding:20px;background:#f1f5f9;border-radius:8px;border-left:4px solid #1e3a5f;">
                <p style="margin:0 0 8px;font-size:14px;font-weight:600;color:#334155;">Shipping Address</p>
                <p style="margin:0;font-size:15px;color:#475569;line-height:1.6;">' . nl2br(htmlspecialchars($order['shipping_address'])) . '<br>' . htmlspecialchars($order['shipping_city']) . ', ' . htmlspecialchars($order['shipping_state']) . ' - ' . htmlspecialchars($order['shipping_pincode']) . '</p>
            </div>';
    $mcPath = dirname(__DIR__, 2) . '/membership/includes/membership_constants.php';
    if (is_file($mcPath)) {
        require_once $mcPath;
    }
    $memLand = function_exists('membership_public_main_landing_url') ? membership_public_main_landing_url() : 'https://irme.in/membership.php';
    $memApply = function_exists('membership_public_apply_url') ? membership_public_apply_url() : 'https://irme.in/membership/apply.php';
    $html .= '
            <div style="margin:24px 0;padding:20px;background:#eff6ff;border-radius:8px;border-left:4px solid #2563eb;">
                <p style="margin:0 0 8px;font-size:14px;font-weight:600;color:#1e3a5f;">ALL INDIA PARAMEDICAL COUNCIL (I.R.M.E) membership</p>
                <p style="margin:0;font-size:14px;color:#475569;line-height:1.6;">If you purchased the CMS ED book, you may explore <strong>annual council membership</strong> on our main site — including the <strong>verified book-buyer fee (₹999/year)</strong>, digital certificate, and renewal information.</p>
                <p style="margin:12px 0 0;font-size:14px;"><a href="' . htmlspecialchars($memLand, ENT_QUOTES, 'UTF-8') . '" style="color:#2563eb;font-weight:600;">Membership information →</a> &nbsp;·&nbsp; <a href="' . htmlspecialchars($memApply, ENT_QUOTES, 'UTF-8') . '" style="color:#2563eb;">Apply online →</a></p>
            </div>
            <p style="margin:24px 0 0;font-size:15px;color:#64748b;">We will notify you once your order is dispatched.</p>
        </div>
        <table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;padding:24px 32px;border-top:1px solid #e2e8f0;">
            <tr><td><p style="margin:0;font-size:14px;color:#64748b;">Best regards,<br><strong style="color:#1e3a5f;">IRME Institute</strong><br><a href="mailto:info@irme.in" style="color:#3b82f6;">info@irme.in</a></p></td></tr>
        </table>
    </div>';
    // Customer-only: admin gets separate mail via shop_send_admin_new_order (no BCC of customer template).
    return shop_send_mail($order['customer_email'], $order['customer_name'], 'Order Confirmation - ' . $order['order_number'], $html, null);
}

/**
 * Customer: payment not completed – link to resume Razorpay checkout.
 */
function shop_send_customer_payment_pending($conn, $orderId, $resumeUrl) {
    if (!$conn || !function_exists('shop_send_mail') || $resumeUrl === '') {
        return false;
    }
    shop_mail_require_public_url();
    $orderId = (int) $orderId;
    $order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_orders WHERE id=$orderId"));
    if (!$order || empty($order['customer_email']) || ($order['status'] ?? '') === 'paid') {
        return false;
    }
    $lineItems = shop_get_order_items_with_products($conn, $orderId);
    $firstSlug = '';
    if (!empty($lineItems[0]['product_slug'])) {
        $firstSlug = trim((string) $lineItems[0]['product_slug']);
    }
    $checkoutUrl = shop_mail_checkout_url($firstSlug);

    $productRowsHtml = '';
    foreach ($lineItems as $it) {
        $title = htmlspecialchars((string) ($it['product_title'] ?? $it['product_db_title'] ?? 'Item'));
        $qty = (int) ($it['quantity'] ?? 1);
        $line = number_format((float) ($it['total'] ?? 0), 0);
        $slug = trim((string) ($it['product_slug'] ?? ''));
        $imgRaw = shop_mail_normalize_image_src((string) ($it['image_url'] ?? ''));
        $imgAbs = $imgRaw !== '' ? shop_mail_absolutize_url($imgRaw) : '';
        $viewUrl = $slug !== '' ? shop_mail_shop_index_url($slug) : shop_get_public_base_url() . (isset($GLOBALS['SHOP_BASE']) ? $GLOBALS['SHOP_BASE'] : '/shop') . '/';
        $thumb = $imgAbs !== ''
            ? '<img src="' . htmlspecialchars($imgAbs) . '" alt="" width="72" height="90" style="width:72px;height:90px;object-fit:cover;border-radius:6px;border:1px solid #e2e8f0;display:block;">'
            : '<div style="width:72px;height:90px;background:#f1f5f9;border-radius:6px;border:1px solid #e2e8f0;line-height:90px;text-align:center;font-size:11px;color:#94a3b8;">No image</div>';
        $productRowsHtml .= '<tr><td style="padding:14px;border-bottom:1px solid #e8ecf0;vertical-align:top;width:84px;">' . $thumb . '</td><td style="padding:14px;border-bottom:1px solid #e8ecf0;vertical-align:top;">'
            . '<strong style="color:#1e293b;font-size:15px;">' . $title . '</strong><br>'
            . '<span style="color:#64748b;font-size:14px;">Qty: ' . $qty . ' · Line total: <strong>₹' . $line . '</strong></span><br>'
            . '<a href="' . htmlspecialchars($viewUrl) . '" style="color:#2563eb;font-size:13px;margin-top:6px;display:inline-block;">View product on IRME Shop →</a>'
            . '</td></tr>';
    }
    if ($productRowsHtml === '') {
        $productRowsHtml = '<tr><td colspan="2" style="padding:14px;color:#64748b;">No line items found for this order.</td></tr>';
    }

    $html = '
    <div style="font-family:\'Segoe UI\',Arial,sans-serif;max-width:600px;margin:0 auto;background:#ffffff;">
        <table width="100%" cellpadding="0" cellspacing="0" style="background:#1e3a5f;padding:24px 32px;">
            <tr><td><h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:600;">IRME Institute</h1><p style="margin:8px 0 0;color:#94a3b8;font-size:14px;">Complete your payment</p></td></tr>
        </table>
        <div style="padding:32px;">
            <p style="margin:0 0 16px;font-size:16px;color:#334155;line-height:1.6;">Dear ' . htmlspecialchars($order['customer_name']) . ',</p>
            <p style="margin:0 0 20px;font-size:16px;color:#475569;line-height:1.6;">We saved your order <strong>' . htmlspecialchars($order['order_number']) . '</strong>, but payment was not completed yet — <strong>no money has been charged</strong>.</p>
            <p style="margin:0 0 20px;font-size:16px;color:#475569;line-height:1.6;">Below is a summary of what you are buying. You can review the product page or open checkout again, then use <strong>Pay now</strong> for secure Razorpay payment.</p>
            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;">
                <tr><td style="padding:12px 16px;border-bottom:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Order</td><td style="padding:12px 16px;border-bottom:1px solid #e8ecf0;">' . htmlspecialchars($order['order_number']) . '</td></tr>
                <tr><td style="padding:12px 16px;border-bottom:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Amount due</td><td style="padding:12px 16px;border-bottom:1px solid #e8ecf0;font-weight:600;color:#1e3a5f;font-size:18px;">₹' . number_format($order['total'], 0) . '</td></tr>
            </table>
            <p style="margin:20px 0 8px;font-size:15px;font-weight:600;color:#334155;">Your items</p>
            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;">' . $productRowsHtml . '</table>
            <p style="margin:24px 0 12px;text-align:center;">
                <a href="' . htmlspecialchars($checkoutUrl) . '" style="display:inline-block;background:#ffffff;color:#1e3a5f !important;padding:12px 22px;border-radius:8px;text-decoration:none;font-weight:600;font-size:15px;border:2px solid #1e3a5f;margin:4px;">View checkout / cart</a>
            </p>
            <p style="margin:12px 0 8px;text-align:center;">
                <a href="' . htmlspecialchars($resumeUrl) . '" style="display:inline-block;background:#1e3a5f;color:#ffffff !important;padding:14px 28px;border-radius:8px;text-decoration:none;font-weight:600;font-size:16px;margin:4px;">Pay now – secure checkout</a>
            </p>
            <p style="margin:16px 0 0;font-size:13px;color:#64748b;line-height:1.5;">Payment link (copy if needed):<br><span style="word-break:break-all;color:#3b82f6;">' . htmlspecialchars($resumeUrl) . '</span></p>
        </div>
        <table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;padding:24px 32px;border-top:1px solid #e2e8f0;">
            <tr><td><p style="margin:0;font-size:14px;color:#64748b;">Questions? Contact us at <a href="mailto:info@irme.in">info@irme.in</a> or WhatsApp <strong>' . htmlspecialchars(irme_whatsapp_display(), ENT_QUOTES, 'UTF-8') . '</strong>.</p></td></tr>
        </table>
    </div>';
    // Customer-only: admin gets shop_send_admin_pending_payment (different template, no BCC).
    return shop_send_mail($order['customer_email'], $order['customer_name'], 'Complete payment – Order ' . $order['order_number'], $html, null);
}

/**
 * Send customer dispatched email with courier/tracking details (when admin marks order dispatched).
 */
function shop_send_customer_dispatched($conn, $orderId, $courierService, $trackingId, $dispatchDate, $remark = '') {
    if (!$conn || !function_exists('shop_send_mail')) return false;
    $orderId = (int)$orderId;
    $order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT o.* FROM shop_orders o WHERE o.id=$orderId"));
    if (!$order || empty($order['customer_email'])) return false;

    $items = [];
    $r = mysqli_query($conn, "SELECT * FROM shop_order_items WHERE order_id=$orderId");
    if ($r) {
        while ($row = mysqli_fetch_assoc($r)) {
            $items[] = $row['product_title'] . ' x ' . $row['quantity'] . ' - ₹' . number_format($row['total'], 0);
        }
    }
    $dispatchDateFmt = date('d M Y', strtotime($dispatchDate));
    $remarkRow = !empty($remark) ? '<tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Remark</td><td style="padding:12px 16px;border:1px solid #e8ecf0;">' . htmlspecialchars($remark) . '</td></tr>' : '';
    $html = '
    <div style="font-family:\'Segoe UI\',Arial,sans-serif;max-width:600px;margin:0 auto;background:#ffffff;">
        <table width="100%" cellpadding="0" cellspacing="0" style="background:#28a745;padding:24px 32px;">
            <tr><td><h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:600;">IRME Institute</h1><p style="margin:8px 0 0;color:#bbf7d0;font-size:14px;">Order Dispatched</p></td></tr>
        </table>
        <div style="padding:32px;">
            <p style="margin:0 0 24px;font-size:16px;color:#334155;line-height:1.6;">Dear ' . htmlspecialchars($order['customer_name']) . ',</p>
            <p style="margin:0 0 24px;font-size:16px;color:#475569;line-height:1.6;">Great news! Your order has been dispatched and is on its way to you.</p>
            <div style="margin:24px 0;padding:20px;background:#dcfce7;border-radius:8px;border-left:4px solid #28a745;">
                <p style="margin:0 0 8px;font-size:14px;font-weight:600;color:#166534;">Dispatch Details</p>
                <p style="margin:0;font-size:15px;color:#15803d;line-height:1.6;"><strong>Courier:</strong> ' . htmlspecialchars($courierService) . '<br><strong>Tracking ID:</strong> ' . htmlspecialchars($trackingId) . '<br><strong>Dispatch Date:</strong> ' . $dispatchDateFmt . '</p>
            </div>
            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:24px 0;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;">
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;width:140px;">Order No.</td><td style="padding:12px 16px;border:1px solid #e8ecf0;font-weight:600;color:#1e3a5f;">' . htmlspecialchars($order['order_number']) . '</td></tr>
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Items</td><td style="padding:12px 16px;border:1px solid #e8ecf0;">' . implode('<br>', $items) . '</td></tr>
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Courier Service</td><td style="padding:12px 16px;border:1px solid #e8ecf0;">' . htmlspecialchars($courierService) . '</td></tr>
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Tracking ID</td><td style="padding:12px 16px;border:1px solid #e8ecf0;">' . htmlspecialchars($trackingId) . '</td></tr>
                <tr><td style="padding:12px 16px;border:1px solid #e8ecf0;background:#f8fafc;font-weight:600;color:#334155;">Dispatch Date</td><td style="padding:12px 16px;border:1px solid #e8ecf0;">' . $dispatchDateFmt . '</td></tr>
                ' . $remarkRow . '
            </table>
            <p style="margin:24px 0 0;font-size:15px;color:#64748b;">Track your shipment using the tracking ID above. Thank you for choosing IRME Institute!</p>
        </div>
        <table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;padding:24px 32px;border-top:1px solid #e2e8f0;">
            <tr><td><p style="margin:0;font-size:14px;color:#64748b;">Best regards,<br><strong style="color:#1e3a5f;">IRME Institute</strong><br><a href="mailto:info@irme.in" style="color:#3b82f6;">info@irme.in</a></p></td></tr>
        </table>
    </div>';
    return shop_send_mail($order['customer_email'], $order['customer_name'], 'Your Order ' . $order['order_number'] . ' Has Been Dispatched', $html);
}
