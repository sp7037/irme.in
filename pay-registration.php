<?php
/**
 * Pay ₹199 student registration fee (Razorpay) — resume via signed link from email.
 * URL: /pay-registration.php?id=STUDENT_ID&token=SIGNED_TOKEN
 */
require __DIR__ . '/include/config.php';
require_once __DIR__ . '/include/student_application.php';
require_once __DIR__ . '/include/student_payment_resume.php';
require_once __DIR__ . '/razorpay-php/Razorpay.php';

irme_student_application_ensure_schema($conn);

require_once __DIR__ . '/include/seo_helpers.php';
require_once __DIR__ . '/include/head_assets.php';
if (!isset($BASE_URL) || $BASE_URL === '') {
    $BASE_URL = seo_base_path();
}

$studentId = (int) ($_GET['id'] ?? 0);
$token = trim((string) ($_GET['token'] ?? ''));
// Some clients decode '+' in query strings incorrectly.
$token = str_replace(' ', '+', $token);
$flash = irme_student_take_flash();
$flashMessage = $flash ? (string) ($flash['message'] ?? '') : '';
$flashType = $flash ? (string) ($flash['type'] ?? 'info') : '';

if ($studentId < 1 || $token === '' || !$conn) {
    irme_student_redirect(irme_student_public_base_url() . '/students.php?err=invalid_pay');
}

$res = mysqli_query($conn, "
  SELECT s.*, c.coursename AS course_name
  FROM students s
  LEFT JOIN course c ON c.id = s.courseid
  WHERE s.id = {$studentId}
  LIMIT 1
");
$student = $res ? mysqli_fetch_assoc($res) : null;

if (!$student || !irme_student_pay_verify_token($studentId, (string) $student['email'], $token)) {
    irme_student_redirect(irme_student_public_base_url() . '/students.php?err=invalid_pay');
}

if (($student['registration_fee_status'] ?? '') === 'paid') {
    header('Location: registration-payment-success.php?id=' . $studentId . '&token=' . rawurlencode($token));
    exit;
}

if (($student['application_status'] ?? '') !== 'pending') {
    header('Location: students.php?err=closed');
    exit;
}

$orderResult = irme_student_create_razorpay_order($conn, $studentId);
if (!$orderResult['ok']) {
    if (($orderResult['error'] ?? '') === 'already_paid') {
        header('Location: registration-payment-success.php?id=' . $studentId . '&token=' . rawurlencode($token));
        exit;
    }
    $pageTitle = 'Payment Error | IRME';
    $errMsg = 'Could not start payment. Please try again or contact ' . IRME_STUDENT_CONTACT_EMAIL . '.';
} else {
    $rzOrderId = $orderResult['order_id'];
    $amountInr = $orderResult['amount_inr'];
    $amountPaise = $orderResult['amount_paise'];
    $_SESSION['student_reg_pay_id'] = $studentId;
    $_SESSION['student_reg_rz_order_id'] = $rzOrderId;
}

$courseName = $student['course_name'] ?? 'IRME Course';
$fee = (int) IRME_STUDENT_REG_FEE_INR;
$applicationRef = (int) $studentId;

// Backup email when user opens pay link later (submit-page mail is queued on students.php).
$mailSessionKey = 'irme_reg_unpaid_mail_' . $studentId;
$isFreshSubmit = $flash && ($flash['type'] ?? '') === 'success';
if (!$isFreshSubmit && empty($_SESSION[$mailSessionKey])) {
    $_SESSION[$mailSessionKey] = 1;
    $payUrlForMail = irme_student_registration_pay_url($studentId, (string) $student['email']);
    irme_student_queue_mail(static function () use ($student, $courseName, $payUrlForMail) {
        irme_send_application_submitted_unpaid_email(
            (string) $student['email'],
            (string) $student['name'],
            $courseName,
            $payUrlForMail
        );
    });
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pay Registration Fee | IRME Institute</title>
    <link rel="stylesheet" href="<?= htmlspecialchars($BASE_URL . '/assets/css/student-registration.css?v=' . IRME_CSS_VER) ?>">
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>
<body class="gov-body" style="background:#f1f5f9;min-height:100vh;padding:24px 16px;">
    <div class="irme-reg-wrap">
        <div class="irme-reg-card" style="max-width:480px;margin:40px auto;text-align:center;">
            <?php if (!empty($errMsg)): ?>
                <div class="irme-reg-alert error"><?= htmlspecialchars($errMsg) ?></div>
                <a href="students.php" class="irme-reg-submit" style="display:inline-block;text-decoration:none;">Back to form</a>
            <?php else: ?>
                <h2>Registration Fee</h2>
                <?php if ($flashMessage !== ''): ?>
                <div class="irme-reg-alert <?= $flashType === 'success' ? 'success' : 'error' ?>" role="alert" style="text-align:left;margin-bottom:1rem;">
                    <?= htmlspecialchars($flashMessage) ?>
                </div>
                <?php endif; ?>
                <p class="irme-reg-sub">Application for <strong><?= htmlspecialchars($courseName) ?></strong></p>
                <p class="irme-reg-hint" style="margin-bottom:8px;">Application reference: <strong>#<?= $applicationRef ?></strong> (saved in our system)</p>
                <p style="font-size:2rem;font-weight:700;color:#0d6efd;margin:16px 0;">₹<?= $fee ?></p>
                <p class="irme-reg-hint mb-3">Applicant: <?= htmlspecialchars($student['name']) ?></p>
                <p id="pay-msg" class="irme-reg-hint">Click below to pay securely via Razorpay.</p>
                <button type="button" id="btn-pay-now" class="irme-reg-submit">Pay ₹<?= $fee ?> Now</button>
                <p class="irme-reg-hint mt-3"><a href="students.php">← Back to registration form</a></p>
            <?php endif; ?>
        </div>
    </div>
<?php if (empty($errMsg)): ?>
<script>
(function() {
    var paymentSucceeded = false;
    var rzOrderId = <?= json_encode($rzOrderId) ?>;
    var studentId = <?= (int) $studentId ?>;
    var token = <?= json_encode($token) ?>;

    var options = {
        key: <?= json_encode($keyId) ?>,
        amount: <?= (int) $amountPaise ?>,
        currency: 'INR',
        name: 'IRME Institute',
        description: <?= json_encode('Registration fee — ' . $courseName) ?>,
        order_id: rzOrderId,
        handler: function(response) {
            paymentSucceeded = true;
            document.getElementById('pay-msg').textContent = 'Processing payment…';
            var form = document.createElement('form');
            form.method = 'POST';
            form.action = 'verify-registration-payment.php';
            [['razorpay_payment_id', response.razorpay_payment_id],
             ['razorpay_signature', response.razorpay_signature],
             ['razorpay_order_id', response.razorpay_order_id || rzOrderId],
             ['student_id', String(studentId)],
             ['token', token]].forEach(function(pair) {
                var inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = pair[0];
                inp.value = pair[1];
                form.appendChild(inp);
            });
            document.body.appendChild(form);
            form.submit();
        },
        modal: {
            ondismiss: function() {
                if (!paymentSucceeded) {
                    document.getElementById('pay-msg').textContent = 'Payment cancelled. You can try again or use the link in your email.';
                }
            }
        },
        prefill: {
            name: <?= json_encode($student['name']) ?>,
            email: <?= json_encode($student['email']) ?>,
            contact: <?= json_encode($student['phone']) ?>
        },
        theme: { color: '#0d6efd' }
    };

    function openPay() {
        if (typeof Razorpay === 'undefined') {
            document.getElementById('pay-msg').textContent = 'Payment script failed to load. Please refresh.';
            return;
        }
        var rzp = new Razorpay(options);
        rzp.on('payment.failed', function() {
            window.location.href = 'registration-payment-failed.php?id=' + studentId + '&token=' + encodeURIComponent(token);
        });
        rzp.open();
        document.getElementById('pay-msg').textContent = 'Complete payment in the secure window.';
    }

    document.getElementById('btn-pay-now').addEventListener('click', openPay);
    if (typeof Razorpay !== 'undefined') {
        setTimeout(openPay, 400);
    } else {
        window.addEventListener('load', function() { setTimeout(openPay, 400); });
    }
})();
</script>
<?php endif; ?>
</body>
</html>
