<?php
/**
 * Resume Razorpay checkout for a pending membership (signed link — mirrors shop/complete-payment.php).
 */
require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/razorpay-php/Razorpay.php';
require_once __DIR__ . '/includes/membership_resume.php';

use Razorpay\Api\Api;

$membershipId = (int) ($_GET['id'] ?? 0);
$token = trim((string) ($_GET['token'] ?? ''));

if ($membershipId <= 0 || $token === '' || !$conn) {
    header('Location: apply.php?err=invalid');
    exit;
}

$m = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE id=$membershipId LIMIT 1"));
if (!$m || !membership_resume_verify($membershipId, (string) $m['membership_no'], $token)) {
    header('Location: apply.php?err=invalid');
    exit;
}

if (($m['payment_status'] ?? '') === 'paid') {
    $_SESSION['membership_success_id'] = $membershipId;
    header('Location: success.php');
    exit;
}

$payRow = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT * FROM membership_payments WHERE membership_id=$membershipId ORDER BY id DESC LIMIT 1"
));
if (!$payRow) {
    header('Location: apply.php?err=invalid');
    exit;
}

$amount = (float) $m['amount_payable'];
$amountPaise = (int) round($amount * 100);
$membershipNo = $m['membership_no'];
$fullName = $m['full_name'];
$email = $m['email'];
$mobile = $m['mobile'];

try {
    $api = new Api($keyId, $keySecret);
    $rzOrder = $api->order->create([
        'amount' => $amountPaise,
        'currency' => 'INR',
        'receipt' => substr('M-R-' . $membershipNo, 0, 40),
        'notes' => ['membership_id' => $membershipId, 'type' => 'membership_resume'],
    ]);
} catch (Exception $e) {
    error_log('membership complete-payment Razorpay: ' . $e->getMessage());
    header('Location: apply.php?err=payment');
    exit;
}

$rzId = mysqli_real_escape_string($conn, $rzOrder->id);
$payId = (int) $payRow['id'];
mysqli_query(
    $conn,
    "UPDATE membership_payments SET razorpay_order_id='$rzId', payment_status='pending', updated_at=NOW() WHERE id=$payId"
);

$_SESSION['membership_checkout_id'] = $membershipId;
$_SESSION['membership_rzp_modal_membership_id'] = $membershipId;
$_SESSION['membership_rz_order_id'] = $rzOrder->id;

$feeNote = ($m['fee_type'] ?? '') === 'discounted' ? 'Discounted fee' : 'Standard fee';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Complete membership payment | IRME</title>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>
<body style="margin:0;font-family:system-ui,sans-serif;background:#f5f5f5;">
    <div style="max-width:520px;margin:40px auto;padding:24px;background:#fff;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.08);">
        <h1 style="font-size:1.25rem;">Complete payment</h1>
        <p style="font-size:28px;font-weight:700;color:#1e3a5f;">₹<?= htmlspecialchars(number_format($amount, 0)) ?></p>
        <p style="font-size:13px;color:#666;"><?= htmlspecialchars($feeNote) ?> · <?= htmlspecialchars($membershipNo) ?></p>
        <p id="msg" style="text-align:center;padding:12px;font-size:14px;color:#666;">Opening secure payment…</p>
    </div>
    <script>
    (function() {
        var paymentSucceeded = false;
        var membershipId = <?= (int) $membershipId ?>;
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
        var options = {
            key: <?= json_encode($keyId) ?>,
            amount: <?= (int) $amountPaise ?>,
            currency: "INR",
            name: "IRME Institute",
            description: <?= json_encode('Annual membership — ' . $membershipNo) ?>,
            order_id: rzOrderId,
            handler: function (response) {
                paymentSucceeded = true;
                document.getElementById('msg').textContent = 'Processing…';
                var form = document.createElement('form');
                form.method = 'POST';
                form.action = 'verify-payment.php';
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
                inp.type = 'hidden'; inp.name = 'razorpay_order_id'; inp.value = response.razorpay_order_id || rzOrderId;
                form.appendChild(inp);
                document.body.appendChild(form);
                form.submit();
            },
            modal: { ondismiss: function () { notifyDropout(); } },
            prefill: {
                name: <?= json_encode($fullName) ?>,
                email: <?= json_encode($email) ?>,
                contact: <?= json_encode($mobile) ?>
            },
            theme: { color: "#1e3a5f" }
        };

        function openRazorpay() {
            if (typeof Razorpay === 'undefined') {
                document.getElementById('msg').innerHTML = 'Script not loaded. <a href="apply.php">Back</a>';
                return;
            }
            try {
                var rzp = new Razorpay(options);
                rzp.on('payment.failed', function () {
                    notifyDropout();
                    window.location.href = 'failed.php?reason=gateway';
                });
                rzp.open();
                document.getElementById('msg').textContent = 'Complete payment in the secure window.';
            } catch (e) {
                document.getElementById('msg').innerHTML = 'Could not open payment. <a href="apply.php">Back</a>';
            }
        }

        if (typeof Razorpay !== 'undefined') {
            openRazorpay();
        } else {
            window.addEventListener('load', function() { setTimeout(openRazorpay, 100); });
        }
    })();
    </script>
</body>
</html>
