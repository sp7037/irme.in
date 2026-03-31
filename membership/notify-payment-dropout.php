<?php
/**
 * When the user closes Razorpay without paying (ondismiss + keepalive fetch).
 * New applications (unpaid): "complete payment" email with resume link.
 * Renewals (already paid): "complete renewal" email with renew page link.
 * Once per browser session per membership id; optional admin heads-up.
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/includes/send_membership_emails.php';
require_once __DIR__ . '/includes/membership_resume.php';

header('Content-Type: text/plain; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'Method not allowed';
    exit;
}

$mid = (int) ($_POST['membership_id'] ?? 0);
if ($mid <= 0 || !$conn) {
    echo 'OK';
    exit;
}

$m = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE id=$mid LIMIT 1"));
if (!$m) {
    echo 'OK';
    exit;
}

$skey = 'mem_dropout_' . $mid;
if (!empty($_SESSION[$skey])) {
    echo 'OK';
    exit;
}
$_SESSION[$skey] = 1;

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
$scheme = $https ? 'https' : 'http';
$host = preg_replace('/:\d+$/', '', strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost')));
$verifyUrl = $scheme . '://' . $host . MEMBERSHIP_BASE_URL . '/verify.php';
$renewUrl = $scheme . '://' . $host . MEMBERSHIP_BASE_URL . '/renew.php';

if (($m['payment_status'] ?? '') === 'paid') {
    try {
        membership_mail_member_renewal_payment_incomplete(
            $m,
            $renewUrl,
            $verifyUrl,
            'The payment window was closed before completion.'
        );
    } catch (Throwable $e) {
        error_log('membership dropout renewal email: ' . $e->getMessage());
    }
} else {
    $resumeUrl = membership_resume_url($mid, (string) ($m['membership_no'] ?? ''));
    try {
        membership_mail_applicant_payment_incomplete(
            $m,
            $resumeUrl,
            $verifyUrl,
            'The payment window was closed before completion.'
        );
    } catch (Throwable $e) {
        error_log('membership dropout applicant email: ' . $e->getMessage());
    }
}

@membership_mail_admin_dropout($mid, (string) $m['membership_no'], (string) $m['email'], (string) $m['full_name']);

echo 'OK';
exit;
