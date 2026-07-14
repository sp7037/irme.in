<?php
require __DIR__ . '/include/config.php';
require_once __DIR__ . '/include/student_application.php';
require_once __DIR__ . '/include/student_payment_resume.php';

$studentId = (int) ($_GET['id'] ?? 0);
$token = trim((string) ($_GET['token'] ?? ''));
$payUrl = '';
$student = null;

if ($studentId > 0 && $conn) {
    $res = mysqli_query($conn, "SELECT name, email FROM students WHERE id = {$studentId} LIMIT 1");
    $student = $res ? mysqli_fetch_assoc($res) : null;
    if ($student && irme_student_pay_verify_token($studentId, (string) $student['email'], $token)) {
        $payUrl = irme_student_registration_pay_url($studentId, (string) $student['email']);
    }
}
$pageTitle = 'Payment Failed | IRME';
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
                <h2 style="color:#dc3545;"><i class="fa fa-times-circle"></i> Payment Not Completed</h2>
                <p class="irme-reg-sub">Your application is saved, but the registration fee of <strong>₹<?= (int) IRME_STUDENT_REG_FEE_INR ?></strong> was not paid.</p>
                <?php if ($payUrl !== ''): ?>
                <p>Please try again to complete your registration:</p>
                <a href="<?= htmlspecialchars($payUrl) ?>" class="irme-reg-submit" style="display:inline-block;text-decoration:none;">Pay ₹<?= (int) IRME_STUDENT_REG_FEE_INR ?> Now</a>
                <?php else: ?>
                <p>Check your email for the payment link or <a href="students.php">submit the form again</a>.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php include __DIR__ . '/include/footer.php'; ?>
<?php include __DIR__ . '/include/foot.php'; ?>
