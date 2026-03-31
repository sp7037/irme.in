<?php
/**
 * Razorpay verify for renewal payments only (does not use membership_checkout_id).
 */
require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/razorpay-php/Razorpay.php';
require_once __DIR__ . '/includes/renewal_helpers.php';
require_once __DIR__ . '/includes/send_membership_emails.php';

use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;

$paymentId = trim((string) ($_POST['razorpay_payment_id'] ?? ''));
$signature = trim((string) ($_POST['razorpay_signature'] ?? ''));
$postMid = (int) ($_POST['membership_id'] ?? 0);
$postPayId = (int) ($_POST['membership_payment_row_id'] ?? 0);
$postOrderId = trim((string) ($_POST['razorpay_order_id'] ?? ''));
$sessionMid = (int) ($_SESSION['membership_renew_mid'] ?? 0);
$sessionPayId = (int) ($_SESSION['membership_renew_payment_id'] ?? 0);
$sessionOrderId = trim((string) ($_SESSION['membership_renew_rz_order_id'] ?? ''));

if ($postMid > 0 && $postPayId > 0 && $postOrderId !== '') {
    $mid = $postMid;
    $payId = $postPayId;
    $rzOrderId = $postOrderId;
} else {
    $mid = $sessionMid;
    $payId = $sessionPayId;
    $rzOrderId = $sessionOrderId;
}

if (!$conn || $mid <= 0 || $payId <= 0 || $rzOrderId === '' || $paymentId === '' || $signature === '') {
    unset($_SESSION['membership_renew_payment_id'], $_SESSION['membership_renew_rz_order_id'], $_SESSION['membership_rzp_modal_membership_id']);
    header('Location: renew.php');
    exit;
}

$_SESSION['membership_renew_mid'] = $mid;
$_SESSION['membership_renew_payment_id'] = $payId;
$_SESSION['membership_renew_rz_order_id'] = $rzOrderId;

$payRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM membership_payments WHERE id=$payId AND membership_id=$mid LIMIT 1"));
if (!$payRow || ($payRow['razorpay_order_id'] ?? '') !== $rzOrderId) {
    $_SESSION['membership_payment_failed_id'] = $mid;
    unset($_SESSION['membership_renew_payment_id'], $_SESSION['membership_renew_rz_order_id'], $_SESSION['membership_rzp_modal_membership_id']);
    header('Location: failed.php?reason=session');
    exit;
}

if (($payRow['payment_status'] ?? '') === 'paid') {
    unset($_SESSION['membership_renew_payment_id'], $_SESSION['membership_renew_rz_order_id'], $_SESSION['membership_renew_mid'], $_SESSION['membership_rzp_modal_membership_id']);
    $_SESSION['membership_renew_success_id'] = $mid;
    header('Location: renew-success.php');
    exit;
}

try {
    $api = new Api($keyId, $keySecret);
    $api->utility->verifyPaymentSignature([
        'razorpay_order_id' => $rzOrderId,
        'razorpay_payment_id' => $paymentId,
        'razorpay_signature' => $signature,
    ]);
} catch (SignatureVerificationError $e) {
    mysqli_query(
        $conn,
        "UPDATE membership_payments SET payment_status='failed', razorpay_payment_id='" . mysqli_real_escape_string($conn, $paymentId) . "',
         raw_response_json='" . mysqli_real_escape_string($conn, json_encode(['error' => $e->getMessage()])) . "', updated_at=NOW() WHERE id=$payId"
    );
    $_SESSION['membership_payment_failed_id'] = $mid;
    unset($_SESSION['membership_renew_payment_id'], $_SESSION['membership_renew_rz_order_id'], $_SESSION['membership_rzp_modal_membership_id']);
    header('Location: failed.php?reason=verify');
    exit;
} catch (Throwable $e) {
    error_log('renew-verify: ' . $e->getMessage());
    $_SESSION['membership_payment_failed_id'] = $mid;
    header('Location: failed.php?reason=system');
    exit;
}

$raw = json_encode(['renewal' => true, 'verified_at' => date('Y-m-d H:i:s')], JSON_UNESCAPED_UNICODE);
$updated = membership_complete_renewal_payment($conn, $mid, $payId, $paymentId, $signature, $raw);

unset($_SESSION['membership_renew_payment_id'], $_SESSION['membership_renew_rz_order_id'], $_SESSION['membership_renew_mid'], $_SESSION['membership_rzp_modal_membership_id']);

if ($updated) {
    $m2 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE id=$mid LIMIT 1"));
    $p2 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM membership_payments WHERE id=$payId LIMIT 1"));
    if ($m2 && $p2) {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
        $scheme = $https ? 'https' : 'http';
        $host = preg_replace('/:\d+$/', '', strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost')));
        $verifyUrl = $scheme . '://' . $host . MEMBERSHIP_BASE_URL . '/verify.php';
        try {
            membership_mail_renewal_success($m2, $p2, $verifyUrl);
        } catch (Throwable $e) {
            error_log('renewal email: ' . $e->getMessage());
        }
    }
}

$_SESSION['membership_renew_success_id'] = $mid;
header('Location: renew-success.php');
exit;
