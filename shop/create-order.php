<?php
/**
 * Create Razorpay order and redirect to payment
 */
require_once __DIR__ . '/config.php';
require_once dirname(__DIR__) . '/razorpay-php/Razorpay.php';

use Razorpay\Api\Api;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$productId = (int)($_POST['product_id'] ?? 0);
$subtotal = floatval($_POST['subtotal'] ?? 0);
$discountAmount = floatval($_POST['discount_amount'] ?? 0);
$total = floatval($_POST['total'] ?? 0);
$couponCode = trim($_POST['coupon_code'] ?? '');

$name = trim($_POST['customer_name'] ?? '');
$email = trim($_POST['customer_email'] ?? '');
$phone = trim($_POST['customer_phone'] ?? '');
$pincode = preg_replace('/[^0-9]/', '', $_POST['shipping_pincode'] ?? '');
$state = trim($_POST['shipping_state'] ?? '');
$city = trim($_POST['shipping_city'] ?? '');
$address = trim($_POST['shipping_address'] ?? '');

if (!$productId || $total <= 0 || !$name || !$email || strlen($pincode) !== 6 || !$state || !$city || !$address) {
    header('Location: checkout.php?product=cms-ed-book&err=invalid');
    exit;
}

$product = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_products WHERE id=$productId AND is_active=1"));
if (!$product) {
    header('Location: index.php');
    exit;
}

// Generate order number (format: IRME-XXXXXX)
$orderNumber = 'IRME-' . strtoupper(substr(uniqid(), -6));

// Save order (pending)
$nameEsc = mysqli_real_escape_string($conn, $name);
$emailEsc = mysqli_real_escape_string($conn, $email);
$phoneEsc = mysqli_real_escape_string($conn, $phone);
$addrEsc = mysqli_real_escape_string($conn, $address);
$stateEsc = mysqli_real_escape_string($conn, $state);
$cityEsc = mysqli_real_escape_string($conn, $city);
$pinEsc = mysqli_real_escape_string($conn, $pincode);
$couponEsc = mysqli_real_escape_string($conn, $couponCode);
$ip = $_SERVER['REMOTE_ADDR'] ?? '';

mysqli_query($conn, "INSERT INTO shop_orders (order_number, customer_name, customer_email, customer_phone, shipping_address, shipping_pincode, shipping_city, shipping_state, subtotal, discount_amount, coupon_code, total, status, ip_address) VALUES (
    '$orderNumber', '$nameEsc', '$emailEsc', '$phoneEsc', '$addrEsc', '$pinEsc', '$cityEsc', '$stateEsc',
    $subtotal, $discountAmount, " . ($couponEsc ? "'$couponEsc'" : "NULL") . ", $total, 'pending', '$ip'
)");
$orderId = mysqli_insert_id($conn);

if (!$orderId) {
    header('Location: checkout.php?product=cms-ed-book&err=db');
    exit;
}

mysqli_query($conn, "INSERT INTO shop_order_items (order_id, product_id, product_title, quantity, price, total) VALUES ($orderId, $productId, '" . mysqli_real_escape_string($conn, $product['title']) . "', 1, $subtotal, $subtotal)");

// Razorpay - amount in paise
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
    header('Location: checkout.php?product=cms-ed-book&err=payment');
    exit;
}

$_SESSION['shop_order_id'] = $orderId;
$_SESSION['shop_rz_order_id'] = $rzOrder->id;

mysqli_query($conn, "UPDATE shop_orders SET razorpay_order_id='" . mysqli_real_escape_string($conn, $rzOrder->id) . "' WHERE id=$orderId");

// Pending/dropout emails are sent only when user closes Razorpay or payment fails (see notify-payment-dropout.php).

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
                document.getElementById('msg').innerHTML = 'Payment script not loaded. <a href="checkout.php?product=cms-ed-book">Retry</a>';
                return;
            }
            try {
                var rzp = new Razorpay(options);
                rzp.on('payment.failed', function () {
                    notifyPaymentDropout();
                    window.location.href = 'checkout.php?product=cms-ed-book&err=payment_failed';
                });
                rzp.open();
                document.getElementById('msg').textContent = 'Complete payment in the popup window.';
            } catch (e) {
                document.getElementById('msg').innerHTML = 'Error: ' + (e.message || 'Could not open payment') + '. <a href="checkout.php?product=cms-ed-book">Back to Checkout</a>';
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
