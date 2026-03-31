<?php
/**
 * Phase 4 — Lightweight member portal: membership number + email → session → published updates
 * allowed by access_level for this member. No passwords; same privacy model as certificate gate.
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/includes/membership_number.php';
require_once __DIR__ . '/includes/membership_updates_helpers.php';
require_once __DIR__ . '/includes/membership_gate_csrf.php';
require_once __DIR__ . '/includes/membership_rights.php';

if (!isset($BASE_URL)) {
    $BASE_URL = $isLocal ? '/irme.in' : '';
}

define('MEMBERSHIP_PORTAL_TTL', 3600);

$pageTitle = 'Member access — updates | IRME';
$error = '';
$member = null;
$slug = trim((string) ($_GET['slug'] ?? ''));
$updates = [];
$single = null;

if (!empty($_GET['logout'])) {
    unset($_SESSION['membership_portal_mid'], $_SESSION['membership_portal_exp']);
    header('Location: member-access.php');
    exit;
}

$portalMid = (int) ($_SESSION['membership_portal_mid'] ?? 0);
$portalExp = (int) ($_SESSION['membership_portal_exp'] ?? 0);
if ($portalMid > 0 && time() > $portalExp) {
    unset($_SESSION['membership_portal_mid'], $_SESSION['membership_portal_exp']);
    $portalMid = 0;
}

if ($conn && $portalMid > 0) {
    $member = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE id=$portalMid LIMIT 1"));
    if (!$member) {
        unset($_SESSION['membership_portal_mid'], $_SESSION['membership_portal_exp']);
        $portalMid = 0;
    } elseif (membership_rights_suspended($member)) {
        unset($_SESSION['membership_portal_mid'], $_SESSION['membership_portal_exp']);
        $portalMid = 0;
        $member = null;
        $error = 'This membership has been suspended. Member updates are not available. Contact IRME if you need help.';
    }
}

if ($conn && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['portal_login'])) {
    if (!membership_gate_csrf_validate($_POST['csrf_token'] ?? '', false)) {
        $error = 'Security check failed. Refresh the page and try again.';
    } else {
    $rawNo = (string) ($_POST['membership_no'] ?? '');
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $norm = membership_normalize_number_input($rawNo);
    if ($norm === '' || strlen($norm) < 12 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter your membership number and the email on your application.';
    } else {
        $stmt = mysqli_prepare($conn, 'SELECT * FROM memberships WHERE membership_no = ? AND LOWER(TRIM(email)) = ? LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ss', $norm, $email);
            mysqli_stmt_execute($stmt);
            $q = mysqli_stmt_get_result($stmt);
            $row = $q ? mysqli_fetch_assoc($q) : null;
            mysqli_stmt_close($stmt);
            if (!$row) {
                $error = 'No matching record. Check your details or use the verify page.';
            } elseif (membership_rights_suspended($row)) {
                $error = 'This membership has been suspended. Contact IRME for assistance.';
            } else {
                $_SESSION['membership_portal_mid'] = (int) $row['id'];
                $_SESSION['membership_portal_exp'] = time() + (int) MEMBERSHIP_PORTAL_TTL;
                $member = $row;
                $retSlug = trim((string) ($_POST['return_slug'] ?? ''));
                header('Location: member-access.php' . ($retSlug !== '' ? '?slug=' . rawurlencode($retSlug) : ''));
                exit;
            }
        } else {
            $error = 'Service temporarily unavailable.';
        }
    }
    }
}

$gateCsrf = membership_gate_csrf_token();

if ($member) {
    if ($slug !== '') {
        $single = membership_update_get_published_by_slug($conn, $slug, $member);
        if (!$single) {
            $error = 'This update was not found or is not available for your membership.';
        }
    } else {
        $updates = membership_updates_fetch_for_member_portal($conn, $member, 60);
    }
}

include dirname(__DIR__) . '/include/head.php';
include dirname(__DIR__) . '/include/header.php';
?>

<nav aria-label="breadcrumb" class="bg-light py-2">
  <div class="container">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="<?= htmlspecialchars($BASE_URL ?: '') ?>/index.php">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= htmlspecialchars(MEMBERSHIP_BASE_URL) ?>/updates.php">Updates</a></li>
      <li class="breadcrumb-item active">Member access</li>
    </ol>
  </div>
</nav>

<div class="container py-5">
  <h1 class="h3 mb-3">Member updates</h1>
  <p class="text-muted small mb-4">
    Sign in with your <strong>membership number</strong> and <strong>email on file</strong> to read professional bulletins matched to your record.
    Content is <strong>informational</strong> (education, council notices, awareness) — not individualized clinical advice.
  </p>

  <?php if ($error): ?><div class="alert alert-warning"><?= htmlspecialchars($error) ?></div><?php endif; ?>

  <?php if (!$conn): ?>
    <div class="alert alert-danger">Service unavailable.</div>
  <?php elseif (!$member): ?>
    <form method="post" class="card card-body shadow-sm" style="max-width:480px">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($gateCsrf) ?>">
      <input type="hidden" name="portal_login" value="1">
      <input type="hidden" name="return_slug" value="<?= htmlspecialchars($slug) ?>">
      <div class="form-group">
        <label>Membership number</label>
        <input type="text" name="membership_no" class="form-control" required autocomplete="off">
      </div>
      <div class="form-group">
        <label>Email on file</label>
        <input type="email" name="email" class="form-control" required autocomplete="email">
      </div>
      <button type="submit" class="btn btn-primary">Continue</button>
    </form>
  <?php else: ?>
    <p class="small mb-3">
      Signed in as <strong><?= htmlspecialchars($member['full_name']) ?></strong> ·
      <a href="member-access.php?logout=1">Sign out</a>
    </p>
    <?php if ($single): ?>
      <p class="mb-2"><a href="member-access.php">← All updates</a></p>
      <article class="card shadow-sm mb-4">
        <div class="card-body">
          <span class="badge badge-secondary"><?= htmlspecialchars(str_replace('_', ' ', $single['category'])) ?></span>
          <h2 class="h4 mt-2"><?= htmlspecialchars($single['title']) ?></h2>
          <?php if (!empty($single['published_at'])): ?>
            <p class="small text-muted"><?= htmlspecialchars(date('d M Y', strtotime($single['published_at']))) ?></p>
          <?php endif; ?>
          <div class="membership-update-body"><?= membership_sanitize_public_html((string) ($single['content_html'] ?? '')) ?></div>
        </div>
      </article>
    <?php elseif (empty($updates)): ?>
      <p class="text-muted">No published updates are available for your membership category yet.</p>
    <?php else: ?>
      <ul class="list-group shadow-sm">
        <?php foreach ($updates as $u): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center flex-wrap">
            <div>
              <span class="badge badge-light border"><?= htmlspecialchars(str_replace('_', ' ', $u['category'])) ?></span>
              <a href="member-access.php?slug=<?= htmlspecialchars(rawurlencode($u['slug'])) ?>" class="d-block font-weight-bold mt-1"><?= htmlspecialchars($u['title']) ?></a>
              <?php if (!empty($u['summary'])): ?>
                <small class="text-muted d-block"><?= htmlspecialchars(membership_plain_teaser($u['summary'], 200)) ?></small>
              <?php endif; ?>
            </div>
            <small class="text-muted"><?= $u['published_at'] ? htmlspecialchars(date('d M Y', strtotime($u['published_at']))) : '' ?></small>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  <?php endif; ?>
</div>

<?php include dirname(__DIR__) . '/include/footer.php'; ?>
