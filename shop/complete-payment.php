<?php
/**
 * Resume Razorpay checkout for a pending order (signed link from email).
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/mail_config.php';
require_once __DIR__ . '/includes/order_resume.php';
require_once dirname(__DIR__) . '/razorpay-php/Razorpay.php';

use Razorpay\Api\Api;

$orderId = (int) ($_GET['order'] ?? 0);
$token = trim((string) ($_GET['token'] ?? ''));

if ($orderId <= 0 || $token === '') {
    header('Location: checkout.php?product=cms-ed-book&err=invalid');
    exit;
}

$order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_orders WHERE id=$orderId"));
if (!$order || ($order['status'] ?? '') !== 'pending') {
    if ($order && ($order['status'] ?? '') === 'paid') {
        header('Location: thank-you.php?order=' . $orderId);
        exit;
    }
    header('Location: checkout.php?product=cms-ed-book&err=invalid');
    exit;
}

if (!shop_verify_order_resume_token($orderId, (string) $order['order_number'], $token)) {
    header('Location: checkout.php?product=cms-ed-book&err=invalid');
    exit;
}

$item = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_order_items WHERE order_id=$orderId LIMIT 1"));
if (!$item) {
    header('Location: checkout.php?product=cms-ed-book&err=invalid');
    exit;
}

$total = (float) $order['total'];
$amountPaise = (int) round($total * 100);
$name = $order['customer_name'];
$email = $order['customer_email'];
$phone = $order['customer_phone'] ?? '';

try {
    $api = new Api($keyId, $keySecret);
    $rzOrder = $api->order->create([
        'amount' => $amountPaise,
        'currency' => 'INR',
        'receipt' => $order['order_number'] . '-R',
        'notes' => ['order_id' => $orderId],
    ]);
} catch (Exception $e) {
    error_log('complete-payment Razorpay: ' . $e->getMessage());
    $_SESSION['shop_payment_error'] = $e->getMessage();
    header('Location: checkout.php?product=cms-ed-book&err=payment');
    exit;
}

mysqli_query($conn, "UPDATE shop_orders SET razorpay_order_id='" . mysqli_real_escape_string($conn, $rzOrder->id) . "' WHERE id=$orderId");

$_SESSION['shop_order_id'] = $orderId;
$_SESSION['shop_rz_order_id'] = $rzOrder->id;

$productTitle = $item['product_title'] ?? 'IRME Shop';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Complete payment - IRME</title>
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
            amount: <?= (int) $amountPaise ?>,
            currency: "INR",
            name: "IRME Institute",
            description: <?= json_encode($productTitle) ?>,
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
                document.getElementById('msg').innerHTML = 'Payment script not loaded. <a href="<?= htmlspecialchars($SHOP_BASE, ENT_QUOTES) ?>/checkout.php?product=cms-ed-book">Retry</a>';
                return;
            }
            try {
                var rzp = new Razorpay(options);
                rzp.on('payment.failed', function () {
                    notifyPaymentDropout();
                    window.location.href = '<?= htmlspecialchars($SHOP_BASE, ENT_QUOTES) ?>/checkout.php?product=cms-ed-book&err=payment_failed';
                });
                rzp.open();
                document.getElementById('msg').textContent = 'Complete payment in the popup window.';
            } catch (e) {
                document.getElementById('msg').innerHTML = 'Error: ' + (e.message || 'Could not open payment') + '. <a href="<?= htmlspecialchars($SHOP_BASE, ENT_QUOTES) ?>/checkout.php?product=cms-ed-book">Back</a>';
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
