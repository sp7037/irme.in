<?php
/**
 * Renewal entry — identify member (number + email), show eligibility and fee, proceed to Razorpay on same row.
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/includes/membership_csrf.php';
require_once __DIR__ . '/includes/membership_number.php';
require_once __DIR__ . '/includes/renewal_helpers.php';
require_once __DIR__ . '/includes/membership_benefits_helpers.php';
require_once __DIR__ . '/includes/membership_session_hardening.php';

membership_session_on_renew_landing();

if (!isset($BASE_URL)) {
    $BASE_URL = $isLocal ? '/irme.in' : '';
}

$pageTitle = 'Renew membership | IRME';
$error = '';
$member = null;
$elig = null;

if (isset($_GET['clear'])) {
    unset($_SESSION['membership_renew_mid'], $_SESSION['membership_renew_payment_id'], $_SESSION['membership_renew_rz_order_id']);
    header('Location: renew.php');
    exit;
}

if ($conn && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lookup'])) {
    if (!membership_csrf_validate($_POST['csrf_token'] ?? '', false)) {
        $error = 'Security check failed. Refresh the page.';
    } else {
        $rawNo = (string) ($_POST['membership_no'] ?? '');
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $norm = membership_normalize_number_input($rawNo);
        if ($norm === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid membership number and email.';
        } else {
            $stmt = mysqli_prepare($conn, 'SELECT * FROM memberships WHERE membership_no = ? AND LOWER(TRIM(email)) = ? LIMIT 1');
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ss', $norm, $email);
                mysqli_stmt_execute($stmt);
                $q = mysqli_stmt_get_result($stmt);
                $member = $q ? mysqli_fetch_assoc($q) : null;
                mysqli_stmt_close($stmt);
            }
            if (!$member) {
                $error = 'No record matches these details.';
            } else {
                $elig = membership_renewal_eligibility($conn, $member);
                if (!$elig['eligible']) {
                    $error = $elig['reason'];
                    $member = null;
                } elseif (membership_has_pending_gateway_payment($conn, (int) $member['id'])) {
                    $error = 'A payment is already pending for this membership. Complete or cancel it from your payment link, or contact support.';
                    $member = null;
                    $elig = null;
                } else {
                    $_SESSION['membership_renew_mid'] = (int) $member['id'];
                    membership_csrf_validate($_POST['csrf_token'] ?? '', true);
                }
            }
        }
    }
}

$csrf = membership_csrf_token();
$benefitRowsRenew = $conn ? membership_benefits_fetch_for_context($conn, 'renew') : [];
$storedId = (int) ($_SESSION['membership_renew_mid'] ?? 0);
if ($storedId > 0 && !$member && $conn) {
    $member = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE id=$storedId LIMIT 1"));
    if ($member) {
        $elig = membership_renewal_eligibility($conn, $member);
        if (!$elig['eligible'] || membership_has_pending_gateway_payment($conn, $storedId)) {
            unset($_SESSION['membership_renew_mid']);
            $member = null;
            $elig = null;
        }
    }
}

include dirname(__DIR__) . '/include/head.php';
include dirname(__DIR__) . '/include/header.php';
?>

<nav aria-label="breadcrumb" class="bg-light py-2">
  <div class="container">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="<?= htmlspecialchars($BASE_URL ?: '') ?>/index.php">Home</a></li>
      <li class="breadcrumb-item active">Renew</li>
    </ol>
  </div>
</nav>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-8">
      <h1 class="h3 mb-3">Renew annual membership</h1>
      <p class="text-muted small mb-4">
        Renewal extends your <strong>same membership number</strong> and record with IRME. It does not replace statutory registration or licensure.
        Fee for this renewal: <strong>₹<?= number_format(membership_fee_renewal_inr($conn), 0) ?></strong> per year (institute tariff).
      </p>

      <?php if (!$member && !empty($benefitRowsRenew)):
          $benefitRows = $benefitRowsRenew;
          $sectionHeading = 'Stay connected after renewal';
          include __DIR__ . '/partials/benefits_section.php';
      endif; ?>

      <?php if ($error): ?><div class="alert alert-warning"><?= htmlspecialchars($error) ?></div><?php endif; ?>

      <?php if (!$conn): ?>
        <div class="alert alert-danger">Service unavailable.</div>
      <?php elseif (!$member): ?>
      <form method="post" class="card card-body shadow-sm">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="lookup" value="1">
        <div class="form-group">
          <label>Membership number</label>
          <input type="text" name="membership_no" class="form-control" required placeholder="IRME-CMS-…">
        </div>
        <div class="form-group">
          <label>Email on file</label>
          <input type="email" name="email" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary">Check renewal</button>
      </form>
      <?php else: ?>
      <div class="card shadow-sm mb-4">
        <div class="card-body">
          <p><strong><?= htmlspecialchars($member['full_name']) ?></strong> · <code><?= htmlspecialchars($member['membership_no']) ?></code></p>
          <p class="small mb-1">Current valid until: <?= $member['valid_until'] ? htmlspecialchars(date('d M Y', strtotime($member['valid_until']))) : '—' ?></p>
          <p class="small text-muted mb-3"><?= htmlspecialchars($elig['reason'] ?? '') ?></p>
          <p class="mb-3"><strong>Amount due:</strong> ₹<?= number_format($elig['fee'] ?? membership_fee_renewal_inr($conn), 0) ?></p>
          <form method="post" action="renew-create-order.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
            <button type="submit" class="btn btn-success btn-lg">Proceed to secure payment</button>
          </form>
          <p class="small mt-3 mb-0"><a href="renew.php?clear=1">Use a different membership</a></p>
          <?php if (!empty($benefitRowsRenew)):
              $benefitRows = $benefitRowsRenew;
              $sectionHeading = 'Member value you keep';
              include __DIR__ . '/partials/benefits_section.php';
          endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include dirname(__DIR__) . '/include/footer.php'; ?>
