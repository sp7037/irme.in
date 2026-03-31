<?php
/**
 * Validate application, create preliminary membership + membership_payments row, open Razorpay (mirrors shop/create-order.php).
 * Fee is always recomputed server-side via membership_resolve_fee_and_link().
 */
require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/razorpay-php/Razorpay.php';
require_once __DIR__ . '/includes/membership_csrf.php';
require_once __DIR__ . '/includes/membership_fee_config_helpers.php';
require_once __DIR__ . '/includes/membership_coupon_helpers.php';
require_once __DIR__ . '/includes/membership_number.php';
require_once __DIR__ . '/includes/membership_application_helpers.php';

use Razorpay\Api\Api;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: apply.php');
    exit;
}

if (!$conn) {
    header('Location: apply.php?err=db');
    exit;
}

$tbl = mysqli_query($conn, "SHOW TABLES LIKE 'memberships'");
if (!$tbl || mysqli_num_rows($tbl) === 0) {
    header('Location: apply.php?err=table');
    exit;
}

$token = $_POST['csrf_token'] ?? '';
if (!membership_csrf_validate($token, false)) {
    header('Location: apply.php?err=csrf');
    exit;
}

// --- Collect & sanitise fields ---
$fullName = trim((string) ($_POST['full_name'] ?? ''));
$fatherName = trim((string) ($_POST['father_name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$mobile = trim((string) ($_POST['mobile'] ?? ''));
// Address fields: same names as shop checkout (shipping_*) for PIN autofill consistency; legacy names accepted.
$address = trim((string) ($_POST['shipping_address'] ?? $_POST['address'] ?? ''));
$state = trim((string) ($_POST['shipping_state'] ?? $_POST['state'] ?? ''));
$district = trim((string) ($_POST['shipping_city'] ?? $_POST['district'] ?? ''));
$pinRaw = preg_replace('/\D/', '', (string) ($_POST['shipping_pincode'] ?? $_POST['pin_code'] ?? ''));
$courseName = trim((string) ($_POST['course_name'] ?? '')) ?: MEMBERSHIP_DEFAULT_COURSE;
$instituteName = trim((string) ($_POST['institute_name'] ?? '')) ?: MEMBERSHIP_DEFAULT_INSTITUTE;
$councilName = trim((string) ($_POST['council_name'] ?? '')) ?: MEMBERSHIP_DEFAULT_COUNCIL;
$formApplicant = trim((string) ($_POST['applicant_type'] ?? 'student'));
$bookOrderRef = trim((string) ($_POST['book_order_ref'] ?? ''));
$couponCodeInput = trim((string) ($_POST['coupon_code'] ?? ''));
$userRemarks = trim((string) ($_POST['remarks'] ?? ''));

$checks = [
    'decl_info_correct', 'decl_terms', 'decl_council', 'decl_informational', 'decl_updates',
];
foreach ($checks as $c) {
    if (empty($_POST[$c])) {
        header('Location: apply.php?err=invalid');
        exit;
    }
}

// Align with shop/create-order.php: require 6-digit PIN, state, city (district), and street — no empty autofill.
if ($fullName === '' || $email === '' || $mobile === '' || $address === '' || $state === '' || $district === '' || strlen($pinRaw) !== 6) {
    header('Location: apply.php?err=invalid');
    exit;
}

if (!membership_is_valid_pin($pinRaw)) {
    header('Location: apply.php?err=invalid');
    exit;
}

if (!membership_is_valid_email($email)) {
    header('Location: apply.php?err=invalid');
    exit;
}

$digitsMob = membership_normalize_mobile_digits($mobile);
if (strlen($digitsMob) < 10) {
    header('Location: apply.php?err=invalid');
    exit;
}

if (!in_array($formApplicant, ['student', 'practitioner', 'other'], true)) {
    $formApplicant = 'other';
}

if (membership_has_overlapping_active_paid($conn, $email, $mobile)) {
    header('Location: apply.php?err=duplicate');
    exit;
}

// --- Fee + linked shop order (server-side only) ---
$resolved = membership_resolve_fee_and_link($conn, $email, $mobile, $bookOrderRef);
$feeType = $resolved['fee_type'];
$amount = $resolved['amount'];
$linkedOrderId = $resolved['linked_order_id'];
$couponAppliedCode = '';
$couponDiscountApplied = 0.0;

// Coupon applies only to regular fee, never to discounted book-buyer fee.
if ($couponCodeInput !== '' && $feeType === 'regular') {
    $couponCheck = membership_coupon_validate($conn, $couponCodeInput);
    if (!$couponCheck['valid']) {
        $errKey = ($couponCheck['reason'] ?? '') === 'limit_reached' ? 'coupon_limit' : 'coupon';
        header('Location: apply.php?err=' . rawurlencode($errKey));
        exit;
    }
    if (!membership_coupon_consume_use($conn, $couponCheck['code'])) {
        header('Location: apply.php?err=coupon_limit');
        exit;
    }
    $couponAppliedCode = (string) $couponCheck['code'];
    $couponDiscountApplied = min((float) $couponCheck['discount_inr'], (float) $amount);
    $amount = max(0.0, (float) $amount - $couponDiscountApplied);
}
// Verified CMS ED book buyer → applicant_type book_buyer; else use form (student / practitioner / other).
$applicantType = ($feeType === 'discounted') ? 'book_buyer' : $formApplicant;

$membershipNo = membership_allocate_unique_number($conn);
if (!$membershipNo) {
    header('Location: apply.php?err=number');
    exit;
}

$now = date('Y-m-d H:i:s');
$termsVersion = MEMBERSHIP_TERMS_VERSION_ACTIVE;
$consentBlock = membership_build_consent_remarks_block();
$remarks = $consentBlock . ($userRemarks !== '' ? "\n\n[Applicant remarks]\n" . $userRemarks : '');
if ($couponAppliedCode !== '') {
    $remarks .= "\n\n[Coupon]\nCode: " . $couponAppliedCode . "\nFlat discount: ₹" . number_format($couponDiscountApplied, 2, '.', '');
}

$fatherSql = $fatherName === '' ? 'NULL' : "'" . mysqli_real_escape_string($conn, $fatherName) . "'";
$districtSql = $district === '' ? 'NULL' : "'" . mysqli_real_escape_string($conn, $district) . "'";
$linkedSql = $linkedOrderId ? (string) (int) $linkedOrderId : 'NULL';

$fn = mysqli_real_escape_string($conn, $fullName);
$em = mysqli_real_escape_string($conn, strtolower(trim($email)));
$mob = mysqli_real_escape_string($conn, $mobile);
$addr = mysqli_real_escape_string($conn, $address);
$st = mysqli_real_escape_string($conn, $state);
$pin = mysqli_real_escape_string($conn, $pinRaw);
$cn = mysqli_real_escape_string($conn, $courseName);
$ins = mysqli_real_escape_string($conn, $instituteName);
$cou = mysqli_real_escape_string($conn, $councilName);
$at = mysqli_real_escape_string($conn, $applicantType);
$ft = mysqli_real_escape_string($conn, $feeType);
$remEsc = mysqli_real_escape_string($conn, $remarks);
$mn = mysqli_real_escape_string($conn, $membershipNo);
$tv = mysqli_real_escape_string($conn, $termsVersion);

$sqlIns = "INSERT INTO memberships (
    membership_no, full_name, father_name, mobile, email, address, state, district, pin_code,
    course_name, institute_name, council_name, applicant_type, linked_order_id,
    fee_type, amount_payable, payment_status, application_status, membership_status,
    terms_version, terms_accepted_at, disclaimer_acknowledged, remarks
) VALUES (
    '$mn', '$fn', $fatherSql, '$mob', '$em', '$addr', '$st', $districtSql, '$pin',
    '$cn', '$ins', '$cou', '$at', $linkedSql,
    '$ft', " . number_format($amount, 2, '.', '') . ", 'unpaid', 'submitted', 'pending',
    '$tv', '$now', 1, '$remEsc'
)";

if (!mysqli_query($conn, $sqlIns)) {
    error_log('membership INSERT: ' . mysqli_error($conn));
    header('Location: apply.php?err=db');
    exit;
}

$membershipId = (int) mysqli_insert_id($conn);
if ($membershipId <= 0) {
    header('Location: apply.php?err=db');
    exit;
}

$amountPaise = (int) round($amount * 100);
$receipt = 'M-' . $membershipNo;

try {
    $api = new Api($keyId, $keySecret);
    $rzOrder = $api->order->create([
        'amount' => $amountPaise,
        'currency' => 'INR',
        'receipt' => substr($receipt, 0, 40),
        'notes' => ['membership_id' => $membershipId, 'type' => 'membership'],
    ]);
} catch (Exception $e) {
    error_log('membership Razorpay create: ' . $e->getMessage());
    header('Location: apply.php?err=payment');
    exit;
}

$rzId = mysqli_real_escape_string($conn, $rzOrder->id);
$amtEsc = mysqli_real_escape_string($conn, number_format($amount, 2, '.', ''));

mysqli_query(
    $conn,
    "INSERT INTO membership_payments (membership_id, razorpay_order_id, amount, currency, payment_status)
     VALUES ($membershipId, '$rzId', '$amtEsc', 'INR', 'pending')"
);
$paymentRowId = (int) mysqli_insert_id($conn);

if ($paymentRowId <= 0) {
    error_log('membership_payments INSERT failed: ' . mysqli_error($conn));
    header('Location: apply.php?err=db');
    exit;
}

mysqli_query($conn, "UPDATE memberships SET payment_status='pending', last_payment_id=$paymentRowId WHERE id=$membershipId");

$_SESSION['membership_checkout_id'] = $membershipId;
$_SESSION['membership_rzp_modal_membership_id'] = $membershipId;
$_SESSION['membership_rz_order_id'] = $rzOrder->id;
membership_csrf_validate($token, true);

$feeNote = $feeType === 'discounted'
    ? 'Discounted fee (verified CMS ED book purchase on record)'
    : 'Standard annual fee';
$couponNote = '';
if ($couponAppliedCode !== '') {
    $couponNote = 'Coupon applied: ' . $couponAppliedCode . ' (₹' . number_format($couponDiscountApplied, 2) . ' off regular fee)';
}
$matchNote = $resolved['matched_via'] === 'none'
    ? 'No matching book order on file for this email/mobile.'
    : ('Matched via ' . $resolved['matched_via'] . '.');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Secure payment — Membership | IRME</title>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>
<body style="margin:0;font-family:system-ui,sans-serif;background:#f5f5f5;">
    <div style="max-width:520px;margin:40px auto;padding:24px;background:#fff;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.08);">
        <h1 style="font-size:1.25rem;margin:0 0 8px;">Membership payment</h1>
        <p style="margin:0 0 16px;color:#444;font-size:14px;">Reference: <strong><?= htmlspecialchars($membershipNo) ?></strong></p>
        <p style="font-size:28px;font-weight:700;margin:0 0 8px;color:#1e3a5f;">₹<?= htmlspecialchars(number_format($amount, 0)) ?></p>
        <p style="margin:0 0 4px;font-size:13px;color:#555;"><?= htmlspecialchars($feeNote) ?></p>
        <?php if ($couponNote !== ''): ?>
            <p style="margin:0 0 4px;font-size:12px;color:#0f766e;"><?= htmlspecialchars($couponNote) ?></p>
        <?php endif; ?>
        <p style="margin:0 0 20px;font-size:12px;color:#777;"><?= htmlspecialchars($matchNote) ?></p>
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
            modal: {
                ondismiss: function () { notifyDropout(); }
            },
            prefill: {
                name: <?= json_encode($fullName) ?>,
                email: <?= json_encode($email) ?>,
                contact: <?= json_encode($mobile) ?>
            },
            theme: { color: "#1e3a5f" }
        };

        function openRazorpay() {
            if (typeof Razorpay === 'undefined') {
                document.getElementById('msg').innerHTML = 'Payment script not loaded. <a href="apply.php">Back</a>';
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
                document.getElementById('msg').innerHTML = 'Error opening payment. <a href="apply.php">Back</a>';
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
