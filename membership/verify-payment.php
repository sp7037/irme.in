<?php
/**
 * Razorpay signature verification + activate membership (mirrors shop/verify-payment.php).
 * Idempotent: repeated posts / refresh after success do not double-activate.
 */
require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/razorpay-php/Razorpay.php';
require_once __DIR__ . '/includes/membership_dates.php';
require_once __DIR__ . '/includes/membership_number.php';
require_once __DIR__ . '/includes/send_membership_emails.php';
require_once __DIR__ . '/includes/certificate_helpers.php';

use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;

$paymentId = trim((string) ($_POST['razorpay_payment_id'] ?? ''));
$signature = trim((string) ($_POST['razorpay_signature'] ?? ''));
$postMid = (int) ($_POST['membership_id'] ?? 0);
$postOrderId = trim((string) ($_POST['razorpay_order_id'] ?? ''));
$sessionMid = (int) ($_SESSION['membership_checkout_id'] ?? 0);
$sessionOrderId = trim((string) ($_SESSION['membership_rz_order_id'] ?? ''));

// Prefer POST (from checkout page) so verification works when session cookie is missing
// (resume link in email, new device, private window, some in-app browsers).
if ($postMid > 0 && $postOrderId !== '') {
    $membershipId = $postMid;
    $rzOrderId = $postOrderId;
} else {
    $membershipId = $sessionMid;
    $rzOrderId = $sessionOrderId;
}

if (!$conn || $membershipId <= 0 || $paymentId === '' || $signature === '') {
    header('Location: apply.php?err=invalid');
    exit;
}

// Order id may be missing on old cached checkout pages; resolve from Razorpay using payment id.
if ($rzOrderId === '') {
    try {
        $apiOrderResolve = new Api($keyId, $keySecret);
        $rzPayObj = $apiOrderResolve->payment->fetch($paymentId);
        if (is_array($rzPayObj)) {
            $rzOrderId = trim((string) ($rzPayObj['order_id'] ?? ''));
        } else {
            $rzOrderId = trim((string) ($rzPayObj->order_id ?? ''));
        }
    } catch (Throwable $e) {
        error_log('membership verify-payment resolve order_id: ' . $e->getMessage());
    }
}

if ($rzOrderId === '') {
    header('Location: apply.php?err=invalid');
    exit;
}

$_SESSION['membership_checkout_id'] = $membershipId;
$_SESSION['membership_rz_order_id'] = $rzOrderId;

$m = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE id=$membershipId LIMIT 1"));
if (!$m) {
    unset($_SESSION['membership_checkout_id'], $_SESSION['membership_rz_order_id'], $_SESSION['membership_rzp_modal_membership_id']);
    header('Location: apply.php?err=invalid');
    exit;
}

// --- Idempotency: already paid → show success from DB ---
if (($m['payment_status'] ?? '') === 'paid') {
    $_SESSION['membership_success_id'] = $membershipId;
    unset($_SESSION['membership_checkout_id'], $_SESSION['membership_rz_order_id'], $_SESSION['membership_rzp_modal_membership_id']);
    header('Location: success.php');
    exit;
}

$payRow = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT * FROM membership_payments WHERE membership_id=$membershipId AND razorpay_order_id='" . mysqli_real_escape_string($conn, $rzOrderId) . "' LIMIT 1"
));

// DB row may reference a newer Razorpay order (user reopened complete-payment) while payment
// completed for an older order — reconcile using gateway truth.
if (!$payRow) {
    try {
        $apiRecon = new Api($keyId, $keySecret);
        $rzPayFetch = $apiRecon->payment->fetch($paymentId);
        $gatewayOrderId = '';
        if (is_array($rzPayFetch)) {
            $gatewayOrderId = trim((string) ($rzPayFetch['order_id'] ?? ''));
        } else {
            $gatewayOrderId = trim((string) ($rzPayFetch->order_id ?? ''));
        }
        if ($gatewayOrderId !== '') {
            $payRow = mysqli_fetch_assoc(mysqli_query(
                $conn,
                "SELECT * FROM membership_payments WHERE membership_id=$membershipId AND razorpay_order_id='" . mysqli_real_escape_string($conn, $gatewayOrderId) . "' LIMIT 1"
            ));
            if ($payRow) {
                $rzOrderId = $gatewayOrderId;
                $_SESSION['membership_rz_order_id'] = $rzOrderId;
            } else {
                $latestPending = mysqli_fetch_assoc(mysqli_query(
                    $conn,
                    "SELECT * FROM membership_payments WHERE membership_id=$membershipId AND payment_status <> 'paid' ORDER BY id DESC LIMIT 1"
                ));
                if ($latestPending) {
                    try {
                        $apiRecon->utility->verifyPaymentSignature([
                            'razorpay_order_id' => $gatewayOrderId,
                            'razorpay_payment_id' => $paymentId,
                            'razorpay_signature' => $signature,
                        ]);
                        $lid = (int) $latestPending['id'];
                        $goEsc = mysqli_real_escape_string($conn, $gatewayOrderId);
                        mysqli_query(
                            $conn,
                            "UPDATE membership_payments SET razorpay_order_id='$goEsc', payment_status='pending', updated_at=NOW() WHERE id=$lid"
                        );
                        $payRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM membership_payments WHERE id=$lid LIMIT 1"));
                        $rzOrderId = $gatewayOrderId;
                        $_SESSION['membership_rz_order_id'] = $rzOrderId;
                    } catch (SignatureVerificationError $e) {
                        // leave payRow null
                    }
                }
            }
        }
    } catch (Throwable $e) {
        error_log('membership verify-payment reconcile: ' . $e->getMessage());
    }
}

if (!$payRow) {
    $_SESSION['membership_payment_failed_id'] = $membershipId;
    header('Location: failed.php?reason=session');
    exit;
}

if (($payRow['payment_status'] ?? '') === 'paid') {
    $_SESSION['membership_success_id'] = $membershipId;
    unset($_SESSION['membership_checkout_id'], $_SESSION['membership_rz_order_id'], $_SESSION['membership_rzp_modal_membership_id']);
    header('Location: success.php');
    exit;
}

$success = false;
try {
    $api = new Api($keyId, $keySecret);
    $api->utility->verifyPaymentSignature([
        'razorpay_order_id' => $rzOrderId,
        'razorpay_payment_id' => $paymentId,
        'razorpay_signature' => $signature,
    ]);
    $success = true;
} catch (SignatureVerificationError $e) {
    // Mark this gateway attempt failed; leave memberships.payment_status pending so applicant can resume payment.
    $pidEsc = mysqli_real_escape_string($conn, $paymentId);
    mysqli_query(
        $conn,
        "UPDATE membership_payments SET payment_status='failed', razorpay_payment_id='$pidEsc',
         raw_response_json='" . mysqli_real_escape_string($conn, json_encode(['error' => $e->getMessage()])) . "', updated_at=NOW()
         WHERE id=" . (int) $payRow['id']
    );
    $_SESSION['membership_payment_failed_id'] = $membershipId;
    unset($_SESSION['membership_checkout_id'], $_SESSION['membership_rz_order_id'], $_SESSION['membership_rzp_modal_membership_id']);
    header('Location: failed.php?reason=verify');
    exit;
} catch (Throwable $e) {
    error_log('membership verify-payment: ' . $e->getMessage());
    if ($membershipId > 0) {
        $_SESSION['membership_payment_failed_id'] = $membershipId;
    }
    header('Location: failed.php?reason=system');
    exit;
}

if ($success) {
    $now = date('Y-m-d H:i:s');
    $valid = membership_compute_validity_from_anchor($now);
    $raw = json_encode([
        'post' => ['razorpay_payment_id' => $paymentId, 'razorpay_signature' => '***'],
        'verified_at' => $now,
    ], JSON_UNESCAPED_UNICODE);

    $pidEsc = mysqli_real_escape_string($conn, $paymentId);
    $sigEsc = mysqli_real_escape_string($conn, $signature);
    $rawEsc = mysqli_real_escape_string($conn, $raw);
    $payId = (int) $payRow['id'];

    mysqli_query(
        $conn,
        "UPDATE membership_payments SET
            razorpay_payment_id='$pidEsc',
            razorpay_signature='$sigEsc',
            payment_status='paid',
            paid_at='$now',
            raw_response_json='$rawEsc',
            updated_at=NOW()
         WHERE id=$payId AND payment_status <> 'paid'"
    );

    // Another parallel request may have already marked paid — skip duplicate emails / membership update.
    if (mysqli_affected_rows($conn) === 0) {
        $_SESSION['membership_success_id'] = $membershipId;
        unset($_SESSION['membership_checkout_id'], $_SESSION['membership_rz_order_id'], $_SESSION['membership_rzp_modal_membership_id']);
        header('Location: success.php');
        exit;
    }

    // Assign membership number if missing (should already exist from preliminary row).
    $mno = $m['membership_no'];
    if ($mno === '') {
        $mno = membership_allocate_unique_number($conn) ?: '';
    }
    $mnoEsc = mysqli_real_escape_string($conn, $mno);
    $vf = mysqli_real_escape_string($conn, $valid['valid_from']);
    $vu = mysqli_real_escape_string($conn, $valid['valid_until']);
    $rd = mysqli_real_escape_string($conn, $valid['renewal_due']);

    mysqli_query(
        $conn,
        "UPDATE memberships SET
            membership_no='$mnoEsc',
            payment_status='paid',
            application_status='approved',
            membership_status='active',
            issued_at=COALESCE(issued_at, '$now'),
            valid_from='$vf',
            valid_until='$vu',
            renewal_due_date='$rd',
            last_payment_id=$payId,
            updated_at=NOW()
         WHERE id=$membershipId AND payment_status <> 'paid'"
    );

    membership_certificate_assign_if_empty($conn, $membershipId);

    $m2 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE id=$membershipId LIMIT 1"));
    $p2 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM membership_payments WHERE id=$payId LIMIT 1"));

    if ($m2 && $p2 && ($m2['payment_status'] ?? '') === 'paid') {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
        $scheme = $https ? 'https' : 'http';
        $host = preg_replace('/:\d+$/', '', strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost')));
        $verifyUrl = $scheme . '://' . $host . MEMBERSHIP_BASE_URL . '/verify.php';

        try {
            membership_mail_admin_success($m2, $p2);
            membership_mail_applicant_success($m2, $p2, $verifyUrl, $conn);
        } catch (Throwable $e) {
            error_log('membership email: ' . $e->getMessage());
        }
    }

    $_SESSION['membership_success_id'] = $membershipId;
    unset($_SESSION['membership_checkout_id'], $_SESSION['membership_rz_order_id'], $_SESSION['membership_rzp_modal_membership_id']);
}

header('Location: success.php');
exit;
