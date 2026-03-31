<?php
/**
 * Post-renewal thank-you (session id; short snapshot for refresh).
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/includes/membership_constants.php';

if (!isset($BASE_URL)) {
    $BASE_URL = $isLocal ? '/irme.in' : '';
}

$mid = (int) ($_SESSION['membership_renew_success_id'] ?? 0);
if ($mid > 0) {
    $_SESSION['membership_renew_snap_id'] = $mid;
    $_SESSION['membership_renew_snap_ts'] = time();
    unset($_SESSION['membership_renew_success_id']);
} else {
    $snap = (int) ($_SESSION['membership_renew_snap_id'] ?? 0);
    $ts = (int) ($_SESSION['membership_renew_snap_ts'] ?? 0);
    if ($snap > 0 && (time() - $ts) <= 1800) {
        $mid = $snap;
    }
}

if (!$conn || $mid <= 0) {
    header('Location: renew.php');
    exit;
}

$m = mysqli_fetch_assoc(mysqli_query($conn, "SELECT membership_no, full_name, valid_from, valid_until FROM memberships WHERE id=$mid LIMIT 1"));
if (!$m) {
    header('Location: renew.php');
    exit;
}

$pageTitle = 'Renewal confirmed | IRME';
include dirname(__DIR__) . '/include/head.php';
include dirname(__DIR__) . '/include/header.php';
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-7">
      <div class="alert alert-success">
        <h1 class="h4">Renewal successful</h1>
        <p class="mb-0">Thank you. Your membership validity has been extended.</p>
      </div>
      <ul class="list-group mb-4">
        <li class="list-group-item"><strong>Name:</strong> <?= htmlspecialchars($m['full_name']) ?></li>
        <li class="list-group-item"><strong>Membership no.:</strong> <code><?= htmlspecialchars($m['membership_no']) ?></code></li>
        <li class="list-group-item"><strong>Valid from:</strong> <?= $m['valid_from'] ? htmlspecialchars(date('d M Y', strtotime($m['valid_from']))) : '—' ?></li>
        <li class="list-group-item"><strong>Valid until:</strong> <?= $m['valid_until'] ? htmlspecialchars(date('d M Y', strtotime($m['valid_until']))) : '—' ?></li>
      </ul>
      <a href="<?= htmlspecialchars(MEMBERSHIP_BASE_URL) ?>/verify.php" class="btn btn-primary">Verify on public page</a>
      <p class="small text-muted mt-3 mb-0">
        Your updated certificate is attached to the renewal confirmation email when sent.
        <a href="<?= htmlspecialchars(MEMBERSHIP_BASE_URL) ?>/member-access.php">Member access</a> (bulletins) ·
        <a href="<?= htmlspecialchars(MEMBERSHIP_BASE_URL) ?>/updates.php">Public update teasers</a>
      </p>
    </div>
  </div>
</div>

<?php include dirname(__DIR__) . '/include/footer.php'; ?>
