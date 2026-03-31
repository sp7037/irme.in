<?php
/**
 * Create Razorpay order for renewal (new membership_payments row on existing membership).
 * Separate session keys from new-application checkout.
 */
require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/razorpay-php/Razorpay.php';
require_once __DIR__ . '/includes/membership_csrf.php';
require_once __DIR__ . '/includes/renewal_helpers.php';

use Razorpay\Api\Api;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: renew.php');
    exit;
}

if (!membership_csrf_validate($_POST['csrf_token'] ?? '', false)) {
    header('Location: renew.php');
    exit;
}

$mid = (int) ($_SESSION['membership_renew_mid'] ?? 0);
if (!$conn || $mid <= 0) {
    header('Location: renew.php');
    exit;
}

$m = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE id=$mid LIMIT 1"));
if (!$m) {
    unset($_SESSION['membership_renew_mid']);
    header('Location: renew.php');
    exit;
}

$elig = membership_renewal_eligibility($conn, $m);
if (!$elig['eligible'] || membership_has_pending_gateway_payment($conn, $mid)) {
    header('Location: renew.php');
    exit;
}

$amount = (float) $elig['fee'];
$amountPaise = (int) round($amount * 100);
$receipt = 'MR-' . preg_replace('/[^A-Za-z0-9_-]/', '', $m['membership_no']);

try {
    $api = new Api($keyId, $keySecret);
    $rzOrder = $api->order->create([
        'amount' => $amountPaise,
        'currency' => 'INR',
        'receipt' => substr($receipt, 0, 40),
        'notes' => ['membership_id' => $mid, 'type' => 'membership_renewal'],
    ]);
} catch (Exception $e) {
    error_log('membership renewal Razorpay: ' . $e->getMessage());
    header('Location: renew.php');
    exit;
}

$rzId = mysqli_real_escape_string($conn, $rzOrder->id);
$amtEsc = mysqli_real_escape_string($conn, number_format($amount, 2, '.', ''));

mysqli_query(
    $conn,
    "INSERT INTO membership_payments (membership_id, razorpay_order_id, amount, currency, payment_status)
     VALUES ($mid, '$rzId', '$amtEsc', 'INR', 'pending')"
);
$paymentRowId = (int) mysqli_insert_id($conn);
if ($paymentRowId <= 0) {
    header('Location: renew.php');
    exit;
}

mysqli_query($conn, "UPDATE memberships SET last_payment_id=$paymentRowId, updated_at=NOW() WHERE id=$mid");

$_SESSION['membership_renew_payment_id'] = $paymentRowId;
$_SESSION['membership_renew_rz_order_id'] = $rzOrder->id;
$_SESSION['membership_rzp_modal_membership_id'] = $mid;
membership_csrf_validate($_POST['csrf_token'] ?? '', true);

$name = $m['full_name'];
$email = $m['email'];
$mobile = $m['mobile'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Renewal payment | IRME</title>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>
<body style="margin:0;font-family:system-ui,sans-serif;background:#f5f5f5;">
    <div style="max-width:520px;margin:40px auto;padding:24px;background:#fff;border-radius:8px;">
        <h1 style="font-size:1.25rem;">Membership renewal</h1>
        <p style="font-size:26px;font-weight:700;color:#1e3a5f;">₹<?= htmlspecialchars(number_format($amount, 0)) ?></p>
        <p id="msg" style="text-align:center;padding:12px;color:#666;">Opening secure payment…</p>
    </div>
    <script>
    (function() {
        var paymentSucceeded = false;
        var membershipId = <?= (int) $mid ?>;
        var dropoutUrl = <?= json_encode(MEMBERSHIP_BASE_URL . '/notify-payment-dropout.php') ?>;

        function notifyDropout() {
            if (paymentSucceeded) return;
            try {
                var fd = new FormData();
                fd.append('membership_id', String(membershipId));
                fetch(dropoutUrl, { method: 'POST', body: fd, credentials: 'same-origin', keepalive: true });
            } catch (e) {}
        }

        var rzOrderId = <?= json_encode($rzOrder->id) ?>;
        var paymentRowId = <?= (int) $paymentRowId ?>;
        var options = {
            key: <?= json_encode($keyId) ?>,
            amount: <?= (int) $amountPaise ?>,
            currency: "INR",
            name: "IRME Institute",
            description: <?= json_encode('Membership renewal — ' . $m['membership_no']) ?>,
            order_id: rzOrderId,
            handler: function (response) {
                paymentSucceeded = true;
                document.getElementById('msg').textContent = 'Processing…';
                var form = document.createElement('form');
                form.method = 'POST';
                form.action = 'renew-verify-payment.php';
                var inp = document.createElement('input');
                inp.type = 'hidden'; inp.name = 'razorpay_payment_id'; inp.value = response.razorpay_payment_id;
                form.appendChild(inp);
                inp = document.createElement('input');
                inp.type = 'hidden'; inp.name = 'razorpay_signature'; inp.value = response.razorpay_signature;
                form.appendChild(inp);
                inp = document.createElement('input');
                inp.type = 'hidden'; inp.name = 'membership_id'; inp.value = String(membershipId);
                form.appendChild(inp);
                inp = document.createElement('input');
                inp.type = 'hidden'; inp.name = 'membership_payment_row_id'; inp.value = String(paymentRowId);
                form.appendChild(inp);
                inp = document.createElement('input');
                inp.type = 'hidden'; inp.name = 'razorpay_order_id'; inp.value = response.razorpay_order_id || rzOrderId;
                form.appendChild(inp);
                document.body.appendChild(form);
                form.submit();
            },
            modal: { ondismiss: function () { notifyDropout(); } },
            prefill: { name: <?= json_encode($name) ?>, email: <?= json_encode($email) ?>, contact: <?= json_encode($mobile) ?> },
            theme: { color: "#1e3a5f" }
        };
        function openRazorpay() {
            if (typeof Razorpay === 'undefined') {
                document.getElementById('msg').innerHTML = 'Script error. <a href="renew.php">Back</a>';
                return;
            }
            var rzp = new Razorpay(options);
            rzp.on('payment.failed', function () {
                notifyDropout();
                window.location.href = 'failed.php?reason=gateway';
            });
            rzp.open();
        }
        if (typeof Razorpay !== 'undefined') openRazorpay();
        else window.addEventListener('load', function() { setTimeout(openRazorpay, 100); });
    })();
    </script>
</body>
</html>
