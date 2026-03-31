<?php
/**
 * Post-payment thank-you — loads data from DB via session id (no PII in URL).
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/includes/membership_constants.php';
require_once __DIR__ . '/includes/membership_benefits_helpers.php';

if (!isset($BASE_URL)) {
    $BASE_URL = $isLocal ? '/irme.in' : '';
}

// Allow brief refresh: promote success id to a short-lived snapshot (30 min).
$mid = (int) ($_SESSION['membership_success_id'] ?? 0);
if ($mid > 0) {
    $_SESSION['membership_success_snapshot'] = $mid;
    $_SESSION['membership_success_ts'] = time();
    unset($_SESSION['membership_success_id']);
} else {
    $snap = (int) ($_SESSION['membership_success_snapshot'] ?? 0);
    $ts = (int) ($_SESSION['membership_success_ts'] ?? 0);
    if ($snap > 0 && (time() - $ts) <= 1800) {
        $mid = $snap;
    }
}

if (!$conn || $mid <= 0) {
    header('Location: apply.php');
    exit;
}

$m = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE id=$mid LIMIT 1"));
if (!$m || ($m['payment_status'] ?? '') !== 'paid') {
    header('Location: apply.php');
    exit;
}

$pageTitle = 'Membership confirmed | IRME';
$pageDescription = 'Your IRME annual membership is active.';
$pageKeywords = 'IRME membership confirmed';

$verifyPage = MEMBERSHIP_BASE_URL . '/verify.php';
$feeLabel = ($m['fee_type'] ?? '') === 'discounted' ? 'Discounted (verified CMS ED book buyer)' : 'Regular';
$pay = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM membership_payments WHERE id=" . (int) ($m['last_payment_id'] ?? 0) . " LIMIT 1"));
$amtPaid = $pay ? number_format((float) $pay['amount'], 2) : number_format((float) $m['amount_payable'], 2);
$benefitRows = $conn ? membership_benefits_fetch_for_context($conn, 'success', (string) ($m['fee_type'] ?? '')) : [];

include dirname(__DIR__) . '/include/head.php';
include dirname(__DIR__) . '/include/header.php';
?>

<nav aria-label="breadcrumb" class="bg-light py-2">
  <div class="container">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="<?= htmlspecialchars($BASE_URL ?: '') ?>/index.php">Home</a></li>
      <li class="breadcrumb-item active">Membership confirmed</li>
    </ol>
  </div>
</nav>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-8">
      <div class="alert alert-success">
        <h1 class="h4">Thank you — your membership is active</h1>
        <p class="mb-0">We have recorded your payment and activated your annual membership. A confirmation has been sent to your email.</p>
      </div>

      <div class="card shadow-sm mb-4">
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-4">Member name</dt>
            <dd class="col-sm-8"><?= htmlspecialchars($m['full_name']) ?></dd>
            <dt class="col-sm-4">Membership number</dt>
            <dd class="col-sm-8"><code style="font-size:1.1rem"><?= htmlspecialchars($m['membership_no']) ?></code></dd>
            <dt class="col-sm-4">Amount paid</dt>
            <dd class="col-sm-8">₹<?= htmlspecialchars($amtPaid) ?> <span class="text-muted">(<?= htmlspecialchars($feeLabel) ?>)</span></dd>
            <dt class="col-sm-4">Valid from</dt>
            <dd class="col-sm-8"><?= $m['valid_from'] ? htmlspecialchars(date('d M Y', strtotime($m['valid_from']))) : '—' ?></dd>
            <dt class="col-sm-4">Valid until</dt>
            <dd class="col-sm-8"><?= $m['valid_until'] ? htmlspecialchars(date('d M Y', strtotime($m['valid_until']))) : '—' ?></dd>
          </dl>
        </div>
      </div>

      <p>
        <strong>Verify anytime:</strong>
        <a href="<?= htmlspecialchars($verifyPage) ?>"><?= htmlspecialchars($verifyPage) ?></a>
      </p>

      <?php
      $sectionHeading = 'Your member benefits at a glance';
      include __DIR__ . '/partials/benefits_section.php';
      ?>

      <div class="border rounded p-3 bg-light small text-muted mb-4">
        <p class="mb-2"><strong>What’s next</strong></p>
        <ul class="mb-0 pl-3">
          <li>Check your email for your confirmation — it includes membership details and your certificate as an attachment (PDF when available on the server).</li>
          <li>Watch your email for <strong>professional bulletins</strong> (medicine awareness, seasonal health information, council notices, practice support — informational only).</li>
          <li>Browse public teasers: <a href="<?= htmlspecialchars(MEMBERSHIP_BASE_URL) ?>/updates.php">Member updates (public)</a> ·
            full library (members): <a href="<?= htmlspecialchars(MEMBERSHIP_BASE_URL) ?>/member-access.php">Member access</a> (membership number + email).</li>
          <li>Membership is an association and professional record with IRME; it supports updates and community access — not statutory licensure or scope of practice.</li>
          <li>For support, email <a href="mailto:<?= htmlspecialchars(MEMBERSHIP_SUPPORT_EMAIL) ?>"><?= htmlspecialchars(MEMBERSHIP_SUPPORT_EMAIL) ?></a>.</li>
        </ul>
      </div>

      <a href="<?= htmlspecialchars($BASE_URL ?: '') ?>/index.php" class="btn btn-primary">Back to home</a>
      <a href="<?= htmlspecialchars(MEMBERSHIP_BASE_URL) ?>/apply.php" class="btn btn-outline-secondary ml-2">Another application</a>
    </div>
  </div>
</div>

<?php include dirname(__DIR__) . '/include/footer.php'; ?>
