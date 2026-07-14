<?php
/**
 * Verify Razorpay payment for student registration fee (₹199).
 */
require __DIR__ . '/include/config.php';
require_once __DIR__ . '/include/student_application.php';
require_once __DIR__ . '/include/student_payment_resume.php';
require_once __DIR__ . '/razorpay-php/Razorpay.php';

use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;

irme_student_application_ensure_schema($conn);

$studentId = (int) ($_POST['student_id'] ?? $_SESSION['student_reg_pay_id'] ?? 0);
$token = trim((string) ($_POST['token'] ?? ''));
$paymentId = trim((string) ($_POST['razorpay_payment_id'] ?? ''));
$signature = trim((string) ($_POST['razorpay_signature'] ?? ''));
$rzOrderId = trim((string) ($_POST['razorpay_order_id'] ?? $_SESSION['student_reg_rz_order_id'] ?? ''));

if (!$conn || $studentId < 1 || $paymentId === '' || $signature === '' || $rzOrderId === '') {
    header('Location: students.php?err=invalid_pay');
    exit;
}

$res = mysqli_query($conn, "
  SELECT s.*, c.coursename AS course_name
  FROM students s
  LEFT JOIN course c ON c.id = s.courseid
  WHERE s.id = {$studentId}
  LIMIT 1
");
$student = $res ? mysqli_fetch_assoc($res) : null;

if (!$student || ($token !== '' && !irme_student_pay_verify_token($studentId, (string) $student['email'], $token))) {
    header('Location: students.php?err=invalid_pay');
    exit;
}

if (($student['registration_fee_status'] ?? '') === 'paid') {
    $t = $token !== '' ? $token : irme_student_pay_token($studentId, (string) $student['email']);
    header('Location: registration-payment-success.php?id=' . $studentId . '&token=' . rawurlencode($t));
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
    irme_student_mark_reg_fee_failed($conn, $rzOrderId);
    $t = $token !== '' ? $token : irme_student_pay_token($studentId, (string) $student['email']);
    header('Location: registration-payment-failed.php?id=' . $studentId . '&token=' . rawurlencode($t));
    exit;
} catch (\Throwable $e) {
    error_log('[verify-registration-payment] ' . $e->getMessage());
    $t = $token !== '' ? $token : irme_student_pay_token($studentId, (string) $student['email']);
    header('Location: registration-payment-failed.php?id=' . $studentId . '&token=' . rawurlencode($t) . '&pending=1');
    exit;
}

irme_student_mark_reg_fee_paid($conn, $studentId, $paymentId, $rzOrderId);
irme_send_registration_fee_paid_email(
    (string) $student['email'],
    (string) $student['name'],
    (string) ($student['course_name'] ?? 'your course'),
    $paymentId
);

unset($_SESSION['student_reg_pay_id'], $_SESSION['student_reg_rz_order_id']);

$t = $token !== '' ? $token : irme_student_pay_token($studentId, (string) $student['email']);
header('Location: registration-payment-success.php?id=' . $studentId . '&token=' . rawurlencode($t));
exit;
