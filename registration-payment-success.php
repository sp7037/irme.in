<?php
require __DIR__ . '/include/config.php';
require_once __DIR__ . '/include/student_application.php';
require_once __DIR__ . '/include/student_payment_resume.php';

$studentId = (int) ($_GET['id'] ?? 0);
$token = trim((string) ($_GET['token'] ?? ''));
$student = null;
if ($studentId > 0 && $conn) {
    $res = mysqli_query($conn, "SELECT name, email, registration_fee_status FROM students WHERE id = {$studentId} LIMIT 1");
    $student = $res ? mysqli_fetch_assoc($res) : null;
}
$valid = $student && irme_student_pay_verify_token($studentId, (string) $student['email'], $token);
$pageTitle = 'Payment Successful | IRME';
require_once __DIR__ . '/include/seo_helpers.php';
require_once __DIR__ . '/include/head_assets.php';
if (!isset($BASE_URL) || $BASE_URL === '') {
    $BASE_URL = seo_base_path();
}
$extraHeadTags = '<link rel="stylesheet" href="' . htmlspecialchars($BASE_URL . '/assets/css/student-registration.css?v=' . IRME_CSS_VER, ENT_QUOTES) . '">';
?>
<?php include __DIR__ . '/include/head.php'; ?>
<?php include __DIR__ . '/include/header.php'; ?>
<section class="pt-90 pb-120 gray-bg">
    <div class="container">
        <div class="irme-reg-wrap">
            <div class="irme-reg-card text-center">
                <?php if ($valid && ($student['registration_fee_status'] ?? '') === 'paid'): ?>
                <h2 style="color:#198754;"><i class="fa fa-check-circle"></i> Payment Successful</h2>
                <p class="irme-reg-sub">Thank you, <strong><?= htmlspecialchars($student['name']) ?></strong>!</p>
                <p>Your registration fee of <strong>₹<?= (int) IRME_STUDENT_REG_FEE_INR ?></strong> has been received.</p>
                <p>Your application is now under review by our admissions team. You will receive an email with your registration number after verification.</p>
                <?php else: ?>
                <h2>Payment status</h2>
                <p class="irme-reg-alert error">We could not confirm your payment. If amount was deducted, contact <?= htmlspecialchars(IRME_STUDENT_CONTACT_EMAIL) ?> with your payment reference.</p>
                <?php endif; ?>
                <a href="<?= htmlspecialchars($BASE_URL ?: '/') ?>" class="irme-reg-submit" style="display:inline-block;text-decoration:none;margin-top:12px;">Back to Home</a>
            </div>
        </div>
    </div>
</section>
<?php include __DIR__ . '/include/footer.php'; ?>
<?php include __DIR__ . '/include/foot.php'; ?>
