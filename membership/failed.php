<?php
/**
 * Payment failed, cancelled, or verification error — safe retry guidance.
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/includes/membership_constants.php';
require_once __DIR__ . '/includes/send_membership_emails.php';
require_once __DIR__ . '/includes/membership_resume.php';

if (!isset($BASE_URL)) {
    $BASE_URL = $isLocal ? '/irme.in' : '';
}

$reason = $_GET['reason'] ?? '';
$msg = 'Your payment was not completed.';
if ($reason === 'verify') {
    $msg = 'Payment verification did not succeed. If money was debited, it is usually reversed automatically; contact us with your bank reference if needed.';
} elseif ($reason === 'gateway') {
    $msg = 'The payment gateway reported a failure or cancellation. You can try again with the same application if you still have the payment window open, or start a new application.';
} elseif ($reason === 'session') {
    $msg = 'Your session expired or did not match our records. Please submit the application again to generate a fresh payment link.';
} elseif ($reason === 'system') {
    $msg = 'A temporary error occurred. Please try again in a few minutes.';
}

$reasonLabels = [
    'verify' => 'Payment verification did not succeed.',
    'gateway' => 'The payment was cancelled or declined by the gateway.',
    'session' => 'Your session did not match our payment record.',
    'system' => 'A temporary system error occurred.',
];
$reasonLabel = $reasonLabels[$reason] ?? 'Payment was not completed.';

$failMid = (int) ($_SESSION['membership_payment_failed_id'] ?? 0);
if ($failMid > 0) {
    unset($_SESSION['membership_payment_failed_id']);
}
if ($failMid <= 0 && $reason === 'gateway') {
    $failMid = (int) ($_SESSION['membership_rzp_modal_membership_id'] ?? 0);
    if ($failMid <= 0) {
        $failMid = (int) ($_SESSION['membership_checkout_id'] ?? 0);
    }
}
unset($_SESSION['membership_rzp_modal_membership_id']);

if (!isset($_SESSION['membership_incomplete_mail_sent']) || !is_array($_SESSION['membership_incomplete_mail_sent'])) {
    $_SESSION['membership_incomplete_mail_sent'] = [];
}

if ($conn && $failMid > 0 && empty($_SESSION['membership_incomplete_mail_sent'][$failMid])) {
    $mf = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE id=" . (int) $failMid . " LIMIT 1"));
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = preg_replace('/:\d+$/', '', strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost')));
    $verifyUrl = $scheme . '://' . $host . MEMBERSHIP_BASE_URL . '/verify.php';
    $renewUrl = $scheme . '://' . $host . MEMBERSHIP_BASE_URL . '/renew.php';

    if ($mf && (($mf['payment_status'] ?? '') !== 'paid')) {
        $_SESSION['membership_incomplete_mail_sent'][$failMid] = 1;
        $resumeUrl = membership_resume_url($failMid, (string) ($mf['membership_no'] ?? ''));
        try {
            membership_mail_applicant_payment_incomplete($mf, $resumeUrl, $verifyUrl, $reasonLabel);
        } catch (Throwable $e) {
            error_log('membership incomplete email: ' . $e->getMessage());
        }
    } elseif ($mf && ($mf['payment_status'] ?? '') === 'paid' && in_array($reason, ['gateway', 'verify', 'system', 'session'], true)) {
        $_SESSION['membership_incomplete_mail_sent'][$failMid] = 1;
        try {
            membership_mail_member_renewal_payment_incomplete($mf, $renewUrl, $verifyUrl, $reasonLabel);
        } catch (Throwable $e) {
            error_log('membership renewal incomplete email: ' . $e->getMessage());
        }
    }
}

$pageTitle = 'Payment not completed | IRME Membership';
$pageDescription = 'Membership payment was not completed.';
include dirname(__DIR__) . '/include/head.php';
include dirname(__DIR__) . '/include/header.php';
?>

<nav aria-label="breadcrumb" class="bg-light py-2">
  <div class="container">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="<?= htmlspecialchars($BASE_URL ?: '') ?>/index.php">Home</a></li>
      <li class="breadcrumb-item active">Membership payment</li>
    </ol>
  </div>
</nav>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-7">
      <div class="alert alert-warning">
        <h1 class="h4">Payment not completed</h1>
        <p class="mb-0"><?= htmlspecialchars($msg) ?></p>
      </div>
      <p>If you already submitted details, check your email — we may have sent a link to <strong>complete payment</strong> securely. You can also try again below.</p>
      <a href="<?= htmlspecialchars(MEMBERSHIP_BASE_URL) ?>/apply.php" class="btn btn-primary">Try again</a>
      <a href="mailto:<?= htmlspecialchars(MEMBERSHIP_SUPPORT_EMAIL) ?>" class="btn btn-outline-secondary ml-2">Contact support</a>
    </div>
  </div>
</div>

<?php include dirname(__DIR__) . '/include/footer.php'; ?>
