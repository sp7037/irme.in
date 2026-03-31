<?php
/**
 * Public membership verification — privacy-safe: name, number, status, valid till only.
 * URL: /membership/verify.php (also reachable via /verify-membership.php at site root).
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/includes/membership_constants.php';
require_once __DIR__ . '/includes/membership_number.php';
require_once __DIR__ . '/includes/membership_dates.php';
if (!isset($BASE_URL)) {
    $BASE_URL = $isLocal ? '/irme.in' : '';
}

$pageTitle = 'Verify Membership | IRME';
$pageDescription = 'Verify annual IRME CMS ED membership status using your membership number.';
$pageKeywords = 'IRME membership verify, CMS ED membership, IRME certificate check';

$result = null;
$error = '';
$noticeCert = (isset($_GET['notice']) && $_GET['notice'] === 'certificate');

if ($conn && ($_SERVER['REQUEST_METHOD'] === 'POST' || !empty($_GET['no']))) {
    $raw = $_POST['membership_no'] ?? $_GET['no'] ?? '';
    $norm = membership_normalize_number_input((string) $raw);
    if ($norm === '' || strlen($norm) < 12) {
        $error = 'Please enter a valid membership number.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT * FROM memberships WHERE membership_no = ? LIMIT 1'
        );
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $norm);
            mysqli_stmt_execute($stmt);
            $q = mysqli_stmt_get_result($stmt);
            $row = $q ? mysqli_fetch_assoc($q) : null;
            mysqli_stmt_close($stmt);
            if ($row) {
                $eff = membership_public_effective_status($row);
                $result = [
                    'membership_no' => $row['membership_no'],
                    'full_name' => $row['full_name'],
                    'stored_status' => $row['membership_status'],
                    'effective_label' => $eff['effective_label'],
                    'is_active' => $eff['is_active'],
                    'valid_until' => $eff['valid_until'],
                    'valid_from' => $row['valid_from'] ?? null,
                ];
            } else {
                $error = 'No record found for this membership number.';
            }
        } else {
            $error = 'Verification is temporarily unavailable.';
        }
    }
}

include dirname(__DIR__) . '/include/head.php';
include dirname(__DIR__) . '/include/header.php';
?>

<nav aria-label="breadcrumb" class="bg-light py-2">
  <div class="container">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="<?= htmlspecialchars($BASE_URL ? $BASE_URL . '/' : '/') ?>index.php">Home</a></li>
      <li class="breadcrumb-item active" aria-current="page">Verify membership</li>
    </ol>
  </div>
</nav>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-8">
      <h1 class="h3 mb-3">Membership verification</h1>
      <?php if ($noticeCert): ?>
        <div class="alert alert-info">
          Membership certificates are no longer downloaded from this site. If you are an active member, check your email for your certificate (PDF when our server supports it), or ask IRME to resend your confirmation from the admin panel.
        </div>
      <?php endif; ?>

      <p class="text-muted small mb-4">
        Enter the membership number from your confirmation email or IRME correspondence.
        For privacy, we only show your name, status, and validity — not address or contact details.
        Not a member yet? <a href="<?= htmlspecialchars(MEMBERSHIP_BASE_URL) ?>/apply.php">Apply for annual membership</a>.
        Active members can read <a href="<?= htmlspecialchars(MEMBERSHIP_BASE_URL) ?>/updates.php">public update teasers</a> or sign in to
        <a href="<?= htmlspecialchars(MEMBERSHIP_BASE_URL) ?>/member-access.php">member access</a> (number + email) for additional bulletins.
      </p>

      <?php if ($error): ?>
        <div class="alert alert-warning"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="post" class="card card-body shadow-sm mb-4" action="">
        <div class="form-group">
          <label for="membership_no">Membership number</label>
          <input type="text" class="form-control" id="membership_no" name="membership_no"
            placeholder="e.g. IRME-CMS-2026-XXXXXXXX"
            value="<?= htmlspecialchars($_POST['membership_no'] ?? $_GET['no'] ?? '') ?>" required autocomplete="off">
        </div>
        <button type="submit" class="btn btn-primary">Verify</button>
      </form>

      <?php if ($result): ?>
        <?php
        $isSusp = ($result['effective_label'] === 'Suspended');
        $badgeClass = $result['is_active'] ? 'success' : ($isSusp ? 'danger' : (($result['effective_label'] === 'Expired') ? 'warning' : 'secondary'));
        $trustLabel = $result['is_active'] ? 'Verified — active member' : ($isSusp ? 'Record found — suspended' : (($result['effective_label'] === 'Expired') ? 'Record found — expired' : 'Record found'));
        ?>
        <div class="card mb-3 border-<?= $result['is_active'] ? 'success' : 'secondary' ?> shadow-sm">
          <div class="card-header d-flex justify-content-between align-items-center flex-wrap bg-white">
            <strong>Public verification</strong>
            <span class="badge badge-<?= htmlspecialchars($badgeClass) ?> badge-pill px-3 py-2"><?= htmlspecialchars($trustLabel) ?></span>
          </div>
          <ul class="list-group list-group-flush">
            <li class="list-group-item d-flex justify-content-between">
              <span>Name</span>
              <strong><?= htmlspecialchars($result['full_name']) ?></strong>
            </li>
            <li class="list-group-item d-flex justify-content-between">
              <span>Membership no.</span>
              <code><?= htmlspecialchars($result['membership_no']) ?></code>
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center">
              <span>Membership status</span>
              <span class="badge badge-<?= htmlspecialchars($badgeClass) ?>"><?= htmlspecialchars($result['effective_label']) ?></span>
            </li>
            <li class="list-group-item d-flex justify-content-between">
              <span>Valid from</span>
              <span><?= !empty($result['valid_from']) ? htmlspecialchars(date('d M Y', strtotime($result['valid_from']))) : '—' ?></span>
            </li>
            <li class="list-group-item d-flex justify-content-between">
              <span>Valid through</span>
              <span><?= $result['valid_until'] ? htmlspecialchars(date('d M Y', strtotime($result['valid_until']))) : '—' ?></span>
            </li>
            <li class="list-group-item small text-muted">
              <strong class="d-block text-dark mb-1">Certificate</strong>
              We do not offer public certificate download. Active members receive the certificate by email; use <a href="mailto:<?= htmlspecialchars(MEMBERSHIP_SUPPORT_EMAIL) ?>"><?= htmlspecialchars(MEMBERSHIP_SUPPORT_EMAIL) ?></a> if you need it resent.
            </li>
          </ul>
        </div>
        <p class="small text-muted">
          This page shows a limited, privacy-safe view of your <strong>council membership record</strong> — not payment or contact data.
          It does not imply statutory registration or government licensure.
          If you believe this result is wrong, contact IRME with your membership number and proof of payment.
        </p>
      <?php endif; ?>

      <?php if (!$conn): ?>
        <div class="alert alert-danger">Database connection is not available. Verification cannot run.</div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include dirname(__DIR__) . '/include/footer.php'; ?>
