<?php
/**
 * Create order — Razorpay (Pay Now) or Cash on Delivery
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/shop_settings.php';

if (!$conn) {
    $_SESSION['shop_payment_error'] = 'Database connection failed. Please try again in a few minutes.';
    header('Location: checkout.php?product=cms-ed-book&err=db');
    exit;
}

shop_ensure_settings_schema($conn);

$razorpayPath = dirname(__DIR__) . '/razorpay-php/Razorpay.php';
if (!is_file($razorpayPath)) {
    error_log('create-order: Razorpay SDK missing at ' . $razorpayPath);
    $_SESSION['shop_payment_error'] = 'Payment system is not configured on the server. Please contact support.';
    header('Location: checkout.php?product=cms-ed-book&err=payment');
    exit;
}
require_once $razorpayPath;

use Razorpay\Api\Api;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$productSlug = trim($_POST['product_slug'] ?? 'cms-ed-book');
$productId = (int)($_POST['product_id'] ?? 0);
$subtotal = floatval($_POST['subtotal'] ?? 0);
$discountAmount = floatval($_POST['discount_amount'] ?? 0);
$couponCode = trim($_POST['coupon_code'] ?? '');
$paymentMethod = strtolower(trim($_POST['payment_method'] ?? 'razorpay'));
if (!in_array($paymentMethod, ['razorpay', 'cod'], true)) {
    $paymentMethod = 'razorpay';
}

$checkoutSettings = shop_get_checkout_settings($conn);
if ($paymentMethod === 'cod' && !$checkoutSettings['cod_enabled']) {
    header('Location: checkout.php?product=' . urlencode($productSlug) . '&err=invalid');
    exit;
}

$name = trim($_POST['customer_name'] ?? '');
$email = trim($_POST['customer_email'] ?? '');
$phone = trim($_POST['customer_phone'] ?? '');
$pincode = preg_replace('/[^0-9]/', '', $_POST['shipping_pincode'] ?? '');
$state = trim($_POST['shipping_state'] ?? '');
$city = trim($_POST['shipping_city'] ?? '');
$address = trim($_POST['shipping_address'] ?? '');

$shippingCharge = ($paymentMethod === 'cod') ? $checkoutSettings['cod_shipping_charge'] : 0;
$total = max(0, $subtotal - $discountAmount) + $shippingCharge;

if (!$productId || $total <= 0 || !$name || !$email || strlen($pincode) !== 6 || !$state || !$city || !$address) {
    header('Location: checkout.php?product=' . urlencode($productSlug) . '&err=invalid');
    exit;
}

if ($paymentMethod === 'cod') {
    $phoneDigits = preg_replace('/\D/', '', $phone);
    if (strlen($phoneDigits) < 10) {
        $_SESSION['shop_payment_error'] = 'A valid 10-digit phone number is required for Cash on Delivery.';
        header('Location: checkout.php?product=' . urlencode($productSlug) . '&err=payment');
        exit;
    }
}

$product = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_products WHERE id=$productId AND is_active=1"));
if (!$product) {
    header('Location: index.php');
    exit;
}

$orderNumber = 'IRME-' . strtoupper(substr(uniqid(), -6));

$nameEsc = mysqli_real_escape_string($conn, $name);
$emailEsc = mysqli_real_escape_string($conn, $email);
$phoneEsc = mysqli_real_escape_string($conn, $phone);
$addrEsc = mysqli_real_escape_string($conn, $address);
$stateEsc = mysqli_real_escape_string($conn, $state);
$cityEsc = mysqli_real_escape_string($conn, $city);
$pinEsc = mysqli_real_escape_string($conn, $pincode);
$couponEsc = mysqli_real_escape_string($conn, $couponCode);
$payMethodEsc = mysqli_real_escape_string($conn, $paymentMethod);
$gatewayEsc = mysqli_real_escape_string($conn, $paymentMethod === 'cod' ? 'cod' : 'razorpay');
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$initialStatus = $paymentMethod === 'cod' ? 'paid' : 'pending';

$hasPaymentMethod = function_exists('shop_column_exists') && shop_column_exists($conn, 'shop_orders', 'payment_method');
$hasShippingCharge = function_exists('shop_column_exists') && shop_column_exists($conn, 'shop_orders', 'shipping_charge');
$hasGateway = function_exists('shop_column_exists') && shop_column_exists($conn, 'shop_orders', 'gateway');

if ($hasPaymentMethod && $hasShippingCharge && $hasGateway) {
    $insertSql = "INSERT INTO shop_orders (order_number, customer_name, customer_email, customer_phone, shipping_address, shipping_pincode, shipping_city, shipping_state, subtotal, discount_amount, coupon_code, shipping_charge, total, payment_method, gateway, status, ip_address) VALUES (
        '$orderNumber', '$nameEsc', '$emailEsc', '$phoneEsc', '$addrEsc', '$pinEsc', '$cityEsc', '$stateEsc',
        $subtotal, $discountAmount, " . ($couponEsc ? "'$couponEsc'" : "NULL") . ", $shippingCharge, $total, '$payMethodEsc', '$gatewayEsc', '$initialStatus', '$ip'
    )";
} else {
    $gatewaySql = $hasGateway ? ", gateway" : '';
    $gatewayVal = $hasGateway ? ", '$gatewayEsc'" : '';
    $insertSql = "INSERT INTO shop_orders (order_number, customer_name, customer_email, customer_phone, shipping_address, shipping_pincode, shipping_city, shipping_state, subtotal, discount_amount, coupon_code, total, status, ip_address{$gatewaySql}) VALUES (
        '$orderNumber', '$nameEsc', '$emailEsc', '$phoneEsc', '$addrEsc', '$pinEsc', '$cityEsc', '$stateEsc',
        $subtotal, $discountAmount, " . ($couponEsc ? "'$couponEsc'" : "NULL") . ", $total, '$initialStatus', '$ip'{$gatewayVal}
    )";
}

$insertOk = mysqli_query($conn, $insertSql);
$orderId = $insertOk ? (int) mysqli_insert_id($conn) : 0;

if (!$orderId) {
    error_log('create-order INSERT failed: ' . mysqli_error($conn) . ' | SQL: ' . $insertSql);
    header('Location: checkout.php?product=' . urlencode($productSlug) . '&err=db');
    exit;
}

mysqli_query($conn, "INSERT INTO shop_order_items (order_id, product_id, product_title, quantity, price, total) VALUES ($orderId, $productId, '" . mysqli_real_escape_string($conn, $product['title']) . "', 1, $subtotal, $subtotal)");

// —— Cash on Delivery: confirm immediately ——
if ($paymentMethod === 'cod') {
    $now = date('Y-m-d H:i:s');
    if (function_exists('shop_column_exists') && shop_column_exists($conn, 'shop_orders', 'paid_at')) {
        mysqli_query($conn, "UPDATE shop_orders SET paid_at='$now' WHERE id=$orderId");
    }
    if (!empty($couponCode)) {
        mysqli_query($conn, "UPDATE shop_coupons SET used_count = used_count + 1 WHERE UPPER(code) = UPPER('" . mysqli_real_escape_string($conn, $couponCode) . "')");
    }
    $mailConfigPath = __DIR__ . '/includes/mail_config.php';
    if (file_exists($mailConfigPath)) {
        require_once $mailConfigPath;
    }
    if (is_file(__DIR__ . '/includes/mailer.php')) {
        require_once __DIR__ . '/includes/mailer.php';
    }
    if (is_file(__DIR__ . '/includes/send_order_email.php')) {
        require_once __DIR__ . '/includes/send_order_email.php';
    }
    if (is_file(__DIR__ . '/includes/send_admin_order_email.php')) {
        require_once __DIR__ . '/includes/send_admin_order_email.php';
    }
    if (function_exists('shop_send_admin_new_order') && function_exists('shop_send_order_confirmation')) {
        try {
            shop_send_admin_new_order($conn, $orderId);
            shop_send_order_confirmation($conn, $orderId, 'COD');
        } catch (Exception $e) {
            error_log('COD order emails: ' . $e->getMessage());
        }
    }
    header('Location: thank-you.php?order=' . $orderId . '&cod=1');
    exit;
}

// —— Razorpay online payment ——
$amountPaise = (int)round($total * 100);

try {
    $api = new Api($keyId, $keySecret);
    $rzOrder = $api->order->create([
        'amount' => $amountPaise,
        'currency' => 'INR',
        'receipt' => $orderNumber,
        'notes' => ['order_id' => $orderId]
    ]);
} catch (Exception $e) {
    $errMsg = $e->getMessage();
    error_log('Razorpay order create: ' . $errMsg);
    $_SESSION['shop_payment_error'] = $errMsg;
    header('Location: checkout.php?product=' . urlencode($productSlug) . '&err=payment');
    exit;
}

$_SESSION['shop_order_id'] = $orderId;
$_SESSION['shop_rz_order_id'] = $rzOrder->id;

mysqli_query($conn, "UPDATE shop_orders SET razorpay_order_id='" . mysqli_real_escape_string($conn, $rzOrder->id) . "' WHERE id=$orderId");

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Secure Payment - IRME</title>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>
<body style="margin:0;font-family:sans-serif;background:#f5f5f5;">
    <div id="msg" style="text-align:center;padding:40px;">Loading payment...</div>
    <script>
    (function() {
        var paymentSucceeded = false;
        var orderId = <?= (int) $orderId ?>;
        var dropoutUrl = <?= json_encode($SHOP_BASE . '/notify-payment-dropout.php') ?>;

        function notifyPaymentDropout() {
            if (paymentSucceeded) return;
            try {
                var fd = new FormData();
                fd.append('order_id', String(orderId));
                fetch(dropoutUrl, { method: 'POST', body: fd, credentials: 'same-origin', keepalive: true });
            } catch (e) {}
        }

        var options = {
            key: <?= json_encode($keyId) ?>,
            amount: <?= (int)$amountPaise ?>,
            currency: "INR",
            name: "IRME Institute",
            description: <?= json_encode($product['title']) ?>,
            order_id: <?= json_encode($rzOrder->id) ?>,
            handler: function (response) {
                paymentSucceeded = true;
                document.getElementById('msg').textContent = 'Processing...';
                var form = document.createElement('form');
                form.method = 'POST';
                form.action = 'verify-payment.php';
                var inp = document.createElement('input');
                inp.type = 'hidden'; inp.name = 'razorpay_payment_id'; inp.value = response.razorpay_payment_id;
                form.appendChild(inp);
                inp = document.createElement('input');
                inp.type = 'hidden'; inp.name = 'razorpay_signature'; inp.value = response.razorpay_signature;
                form.appendChild(inp);
                document.body.appendChild(form);
                form.submit();
            },
            modal: {
                ondismiss: function () {
                    notifyPaymentDropout();
                }
            },
            prefill: {
                name: <?= json_encode($name) ?>,
                email: <?= json_encode($email) ?>,
                contact: <?= json_encode($phone) ?>
            },
            theme: { color: "#1e3a5f" }
        };

        function openRazorpay() {
            if (typeof Razorpay === 'undefined') {
                document.getElementById('msg').innerHTML = 'Payment script not loaded. <a href="checkout.php?product=<?= urlencode($productSlug) ?>">Retry</a>';
                return;
            }
            try {
                var rzp = new Razorpay(options);
                rzp.on('payment.failed', function () {
                    notifyPaymentDropout();
                    window.location.href = 'checkout.php?product=<?= urlencode($productSlug) ?>&err=payment_failed';
                });
                rzp.open();
                document.getElementById('msg').textContent = 'Complete payment in the popup window.';
            } catch (e) {
                document.getElementById('msg').innerHTML = 'Error: ' + (e.message || 'Could not open payment') + '. <a href="checkout.php?product=<?= urlencode($productSlug) ?>">Back to Checkout</a>';
            }
        }

        if (typeof Razorpay !== 'undefined') {
            openRazorpay();
        } else {
            window.addEventListener('load', function() {
                setTimeout(openRazorpay, 100);
            });
        }
    })();
    </script>
</body>
</html>
