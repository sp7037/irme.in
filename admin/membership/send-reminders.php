<?php
/**
 * Phase 3 — Manual / batch renewal reminder run (admin only).
 * Sends emails via shop mailer; logs to membership_notifications_log. Supports dry-run.
 */
session_start();
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header('location:../index.php');
    exit;
}
$admin_username = $_SESSION['username'] ?? 'Admin';
$activeMenu = 'membership';

include __DIR__ . '/../include/config.php';
require_once __DIR__ . '/includes/admin_membership_csrf.php';
require_once dirname(__DIR__, 2) . '/membership/includes/reminder_helpers.php';

if (!isset($BASE_URL)) {
    $BASE_URL = $isLocal ? '/irme.in' : '';
}

$admin_base = $isLocal ? '/irme.in/admin' : '/admin';
// Absolute links for email clients (scheme + host + local path prefix e.g. /irme.in).
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
$scheme = $https ? 'https' : 'http';
$host = preg_replace('/:\d+$/', '', strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost')));
$origin = $scheme . '://' . $host . ($BASE_URL ?? '');
$renewUrl = $origin . '/membership/renew.php';
$verifyUrl = $origin . '/membership/verify.php';

$result = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['run_reminders'])) {
    if (!admin_membership_csrf_validate($_POST['csrf_token'] ?? '')) {
        $error = 'Security check failed. Refresh the page and try again.';
    } elseif (!$conn) {
        $error = 'Database not available.';
    } else {
        $chk = mysqli_query($conn, "SHOW TABLES LIKE 'membership_notifications_log'");
        if (!$chk || mysqli_num_rows($chk) === 0) {
            $error = 'membership_notifications_log table missing. Run membership SQL install.';
        } else {
            $dry = !empty($_POST['dry_run']);
            $result = membership_run_reminder_batch($conn, !$dry, $renewUrl, $verifyUrl);
        }
    }
}

$adminCsrf = admin_membership_csrf_token();
$currentDateTime = date('l, F j, Y - g:i A');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Membership reminders - IRME Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($admin_base) ?>/assets/admin.css">
</head>
<body>
<?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>

<div class="main-content">
    <header class="header-section">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center">
                <div class="admin-profile">
                    <div class="admin-avatar"><?= strtoupper(substr($admin_username, 0, 1)) ?></div>
                    <div class="admin-info">
                        <h5>Membership reminders</h5>
                        <p class="small text-muted mb-0">Phase 3 · expiry notices (email)</p>
                    </div>
                </div>
                <a href="list.php" class="btn btn-outline-secondary btn-sm">← Members list</a>
            </div>
        </div>
    </header>

    <main class="dashboard-content">
        <div class="container-fluid">
            <p class="text-muted small">
                Selects members whose <code>valid_until</code> is exactly 30, 15, or 7 days away (paid + approved + in-term),
                and recently expired (within <?= (int) MEMBERSHIP_REMINDER_EXPIRED_WITHIN_DAYS ?> days). Skips duplicates using
                <code>membership_notifications_log</code> and a <?= (int) MEMBERSHIP_REMINDER_COOLDOWN_DAYS ?>-day cooldown per template.
            </p>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($result !== null): ?>
                <div class="alert alert-<?= $result['failed'] > 0 ? 'warning' : 'success' ?>">
                    <strong>Batch complete.</strong>
                    Jobs scanned: <?= (int) $result['jobs'] ?> ·
                    Sent: <?= (int) $result['sent'] ?> ·
                    Skipped (cooldown / duplicate): <?= (int) $result['skipped'] ?> ·
                    Failed: <?= (int) $result['failed'] ?>
                </div>
                <?php if (!empty($result['messages'])): ?>
                    <div class="card mb-3"><div class="card-header">Dry-run log</div>
                    <div class="card-body small"><pre class="mb-0" style="white-space:pre-wrap;max-height:320px;overflow:auto;"><?php
                        foreach ($result['messages'] as $line) {
                            echo htmlspecialchars($line) . "\n";
                        }
                    ?></pre></div></div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="card">
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($adminCsrf) ?>">
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="dry_run" value="1" id="dry" checked>
                            <label class="form-check-label" for="dry">Dry run only (list actions, do not send email or write log)</label>
                        </div>
                        <button type="submit" name="run_reminders" value="1" class="btn btn-primary">Run reminder batch</button>
                    </form>
                </div>
            </div>
        </div>
    </main>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.bundle.min.js"></script>
<script src="<?= htmlspecialchars($admin_base) ?>/assets/admin.js"></script>
</body>
</html>
