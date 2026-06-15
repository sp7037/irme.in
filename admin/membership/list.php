<?php
/**
 * Admin: list memberships with filters (active / pending / expired / unpaid / all).
 * Phase 1 — read-heavy; status updates happen on detail page.
 */
session_start();
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header('location:../index.php');
    exit;
}
$admin_username = $_SESSION['username'] ?? 'Admin';
$activeMenu = 'membership';

include __DIR__ . '/../include/config.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_stale_dupes.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_rights.php';
require_once __DIR__ . '/includes/admin_membership_csrf.php';
require_once dirname(__DIR__, 2) . '/membership/includes/send_membership_emails.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_legacy_email.php';

$admin_base = $isLocal ? '/irme.in/admin' : '/admin';
$listCsrf = admin_membership_csrf_token();

$siteBase = $isLocal ? '/irme.in' : '';
$exportRequested = (($_GET['export'] ?? '') === 'excel' || ($_GET['do_export'] ?? '') === '1');
$exportDebug = (($_GET['export_debug'] ?? '') === '1');
$exportDebugInfo = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend_membership_confirmation'])) {
    if (!admin_membership_csrf_validate($_POST['csrf_token'] ?? null)) {
        header('Location: list.php?err=' . rawurlencode('Invalid security token. Refresh and try again.'));
        exit;
    }
    $rid = (int) ($_POST['membership_id'] ?? 0);
    if ($rid <= 0 || !$conn) {
        header('Location: list.php?err=' . rawurlencode('Invalid request.'));
        exit;
    }
    $rm = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE id=$rid LIMIT 1"));
    $lastPid = (int) ($rm['last_payment_id'] ?? 0);
    if (
        !$rm
        || ($rm['payment_status'] ?? '') !== 'paid'
        || ($rm['application_status'] ?? '') !== 'approved'
        || (($rm['certificate_issue_mode'] ?? 'instant') === 'on_renewal')
        || $lastPid <= 0
    ) {
        header('Location: list.php?err=' . rawurlencode('Only paid, approved members can receive this email.'));
        exit;
    }
    $rp = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM membership_payments WHERE id=$lastPid LIMIT 1"));
    if (!$rp || ($rp['payment_status'] ?? '') !== 'paid') {
        header('Location: list.php?err=' . rawurlencode('No paid payment row linked to this member.'));
        exit;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = preg_replace('/:\d+$/', '', strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost')));
    $verifyUrl = $scheme . '://' . $host . $siteBase . '/membership/verify.php';
    try {
        $ok = membership_send_paid_confirmation_to_applicant($conn, $rm, $rp, $verifyUrl);
        if ($ok) {
            header('Location: list.php?msg=' . rawurlencode('Confirmation email sent to ' . ($rm['email'] ?? '') . '.'));
        } else {
            $detail = function_exists('membership_mail_last_error') ? membership_mail_last_error() : '';
            $hint = ' Also check: public_html/logs/shop_mail.log, public_html/logs/membership_mail.log, and PHP error_log for lines starting [irme_shop_mail] or [irme_membership_mail]. Folder must be logs (plural).';
            header('Location: list.php?err=' . rawurlencode(($detail !== '' ? $detail : 'Email could not be sent.') . $hint));
        }
    } catch (Throwable $e) {
        error_log('admin resend membership email: ' . $e->getMessage());
        header('Location: list.php?err=' . rawurlencode('Email error: ' . $e->getMessage()));
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_pending_payment_reminder'])) {
    if (!admin_membership_csrf_validate($_POST['csrf_token'] ?? null)) {
        header('Location: list.php?err=' . rawurlencode('Invalid security token. Refresh and try again.'));
        exit;
    }
    $rid = (int) ($_POST['membership_id'] ?? 0);
    if ($rid <= 0 || !$conn) {
        header('Location: list.php?err=' . rawurlencode('Invalid request.'));
        exit;
    }
    $rm = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE id=$rid LIMIT 1"));
    if (!$rm || !function_exists('membership_admin_payment_reminder_eligible') || !membership_admin_payment_reminder_eligible($rm)) {
        header('Location: list.php?err=' . rawurlencode('This member is not eligible for a payment reminder (already paid, cancelled, or rejected).'));
        exit;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = preg_replace('/:\d+$/', '', strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost')));
    $verifyUrl = $scheme . '://' . $host . $siteBase . '/membership/verify.php';
    try {
        $ok = membership_send_pending_payment_reminder_email($conn, $rm, $verifyUrl);
        if ($ok) {
            header('Location: list.php?msg=' . rawurlencode('Payment reminder sent to ' . ($rm['email'] ?? '') . ' (link + application summary).'));
        } else {
            header('Location: list.php?err=' . rawurlencode('Could not send payment reminder. Check member email on file and SMTP logs.'));
        }
    } catch (Throwable $e) {
        error_log('admin payment reminder: ' . $e->getMessage());
        header('Location: list.php?err=' . rawurlencode('Email error: ' . $e->getMessage()));
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['export_excel'])) {
    if (!admin_membership_csrf_validate($_POST['csrf_token'] ?? null)) {
        header('Location: list.php?err=' . rawurlencode('Invalid security token. Refresh and try again.'));
        exit;
    }
    $exportRequested = true;
    $exportDebug = !empty($_POST['export_debug']);
}

$filter = $_POST['filter'] ?? $_GET['filter'] ?? 'all';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;
$where = '1=1';
if ($filter === 'annual') {
    $where = "COALESCE(NULLIF(TRIM(m.membership_plan), ''), 'annual') = 'annual'";
} elseif ($filter === 'legacy_5_year') {
    $where = "m.membership_plan = 'legacy_5_year'";
} elseif ($filter === 'renewal_due') {
    $where = "m.renewal_due_date IS NOT NULL AND m.renewal_due_date <= CURDATE() AND m.membership_status <> 'cancelled'";
} elseif ($filter === 'bulletin_opt_in') {
    $where = "COALESCE(m.bulletin_opt_in, 1) = 1";
} elseif ($filter === 'active') {
    $where = "m.membership_status='active' AND m.payment_status='paid' AND m.application_status='approved' AND (m.valid_until IS NULL OR m.valid_until >= CURDATE())";
} elseif ($filter === 'pending') {
    $where = "(m.application_status IN ('draft','submitted','under_review')) OR m.membership_status='pending'";
} elseif ($filter === 'pending_application') {
    $where = "m.application_status IN ('draft','submitted','under_review') AND m.membership_status <> 'cancelled'";
} elseif ($filter === 'pending_payment') {
    // Matches dashboard pending_pay count (NULL / empty-safe).
    $where = "m.payment_status IN ('unpaid','pending','failed','authorized')
        AND COALESCE(NULLIF(TRIM(m.membership_status),''),'pending') <> 'cancelled'
        AND COALESCE(NULLIF(TRIM(m.application_status),''),'draft') <> 'rejected'";
} elseif ($filter === 'stale_pending') {
    $where = membership_sql_stale_pending_fragment('m');
} elseif ($filter === 'duplicate_suspicion') {
    $where = membership_sql_duplicate_suspicion_fragment('m');
} elseif ($filter === 'book_buyers') {
    $where = "m.fee_type='discounted' AND m.payment_status='paid'";
} elseif ($filter === 'cert_yes') {
    $where = "m.certificate_path IS NOT NULL AND TRIM(m.certificate_path) <> ''";
} elseif ($filter === 'expired') {
    $where = "m.valid_until IS NOT NULL AND m.valid_until < CURDATE()";
} elseif ($filter === 'expiring_soon') {
    // Paid, approved, still in term, 0–30 days left on valid_until
    $where = "m.payment_status='paid' AND m.application_status='approved' AND m.membership_status IN ('active','pending')
        AND m.valid_until IS NOT NULL AND m.valid_until >= CURDATE() AND DATEDIFF(m.valid_until, CURDATE()) BETWEEN 0 AND 30";
} elseif ($filter === 'renewed') {
    $where = 'EXISTS (SELECT 1 FROM membership_renewals r WHERE r.membership_id = m.id)';
} elseif ($filter === 'unpaid') {
    $where = "m.payment_status IN ('unpaid','pending','failed')";
} elseif ($filter === 'cancelled') {
    $where = "m.membership_status='cancelled'";
} elseif ($filter === 'suspended') {
    $where = membership_db_has_rights_suspended_column($conn)
        ? "COALESCE(m.rights_suspended,0)=1 AND m.membership_status <> 'cancelled'"
        : '1=0';
}

$searchQ = trim((string) ($_GET['q'] ?? $_POST['q'] ?? ''));
$searchSql = '';
if ($searchQ !== '' && $conn) {
    $likeBody = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $searchQ);
    $likeEsc = mysqli_real_escape_string($conn, '%' . $likeBody . '%');
    $searchSql = " AND (
        m.full_name LIKE '$likeEsc'
        OR m.membership_no LIKE '$likeEsc'
        OR m.email LIKE '$likeEsc'
        OR m.mobile LIKE '$likeEsc'
        OR COALESCE(m.course_name,'') LIKE '$likeEsc'
        OR COALESCE(m.council_name,'') LIKE '$likeEsc'
        OR COALESCE(m.institute_name,'') LIKE '$likeEsc'
        OR COALESCE(m.state,'') LIKE '$likeEsc'
        OR COALESCE(m.district,'') LIKE '$likeEsc'
        OR COALESCE(m.pin_code,'') LIKE '$likeEsc'
    )";
    if (ctype_digit($searchQ)) {
        $sid = (int) $searchQ;
        if ($sid > 0) {
            $searchSql = " AND (
                m.id = $sid
                OR m.full_name LIKE '$likeEsc'
                OR m.membership_no LIKE '$likeEsc'
                OR m.email LIKE '$likeEsc'
                OR m.mobile LIKE '$likeEsc'
                OR COALESCE(m.course_name,'') LIKE '$likeEsc'
                OR COALESCE(m.council_name,'') LIKE '$likeEsc'
                OR COALESCE(m.institute_name,'') LIKE '$likeEsc'
                OR COALESCE(m.state,'') LIKE '$likeEsc'
                OR COALESCE(m.district,'') LIKE '$likeEsc'
                OR COALESCE(m.pin_code,'') LIKE '$likeEsc'
            )";
        }
    }
}

$qParam = $searchQ !== '' ? '&q=' . rawurlencode($searchQ) : '';

$members = [];
$dbError = '';
$totalRows = 0;
$totalPages = 1;
if ($conn) {
    $check = mysqli_query($conn, "SHOW TABLES LIKE 'memberships'");
    if ($check && mysqli_num_rows($check) > 0) {
        $countSql = "SELECT COUNT(*) AS c FROM memberships m WHERE $where" . $searchSql;
        $countRs = mysqli_query($conn, $countSql);
        if ($countRs) {
            $countRow = mysqli_fetch_assoc($countRs);
            $totalRows = (int) ($countRow['c'] ?? 0);
        }
        $totalPages = max(1, (int) ceil($totalRows / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $dupSel = membership_sql_dup_suspect_select('m');
        $rsSel = membership_db_has_rights_suspended_column($conn) ? 'COALESCE(m.rights_suspended,0)' : '0';
        if ($exportRequested) {
            $exportDebugInfo[] = 'Export requested';
            $exportSql = "SELECT m.*, 
                    DATEDIFF(m.valid_until, CURDATE()) AS days_until_expiry,
                    (SELECT COUNT(*) FROM membership_renewals r WHERE r.membership_id = m.id) AS renewal_count,
                    $dupSel AS dup_suspect,
                    $rsSel AS rights_suspended_export
                    FROM memberships m WHERE $where" . $searchSql . ' ORDER BY m.id DESC';
            $exportDebugInfo[] = 'Export SQL prepared';
            $er = mysqli_query($conn, $exportSql);
            if ($er) {
                $exportDebugInfo[] = 'Export query executed';
                $hsFile = '';
                $hsLine = 0;
                if (headers_sent($hsFile, $hsLine)) {
                    $dbError = 'Export failed: headers already sent at ' . $hsFile . ':' . $hsLine;
                    $exportDebugInfo[] = $dbError;
                } else {
                    while (ob_get_level() > 0) {
                        @ob_end_clean();
                    }
                    @set_time_limit(0);
                    header('Content-Description: File Transfer');
                    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
                    header('Content-Disposition: attachment; filename="memberships_export_' . date('Ymd_His') . '.xls"');
                    header('Pragma: public');
                    header('Cache-Control: max-age=0, no-cache, must-revalidate, proxy-revalidate');
                    header('Expires: 0');
                    $out = fopen('php://output', 'w');
                    // Excel UTF-8 BOM so Hindi/UTF8 text stays readable.
                    fwrite($out, "\xEF\xBB\xBF");
                    $headerWritten = false;
                    $rowsWritten = 0;
                    while ($row = mysqli_fetch_assoc($er)) {
                        if (!$headerWritten) {
                            fputcsv($out, array_keys($row));
                            $headerWritten = true;
                        }
                        fputcsv($out, $row);
                        $rowsWritten++;
                    }
                    if (!$headerWritten) {
                        fputcsv($out, ['message']);
                        fputcsv($out, ['No records for selected filter']);
                    }
                    fclose($out);
                    if ($exportDebug) {
                        error_log('membership export debug: rows=' . $rowsWritten . ', filter=' . $filter);
                    }
                    exit;
                }
            } else {
                $dbError = 'Export query failed: ' . mysqli_error($conn);
                $exportDebugInfo[] = $dbError;
            }
        }

        $sql = "SELECT m.id, m.membership_no, m.full_name, m.email, m.mobile, m.applicant_type, m.membership_plan, m.valid_from, m.valid_until, m.renewal_due_date, m.membership_status, m.application_status, m.payment_status, m.valid_until, m.linked_order_id, m.created_at,
                COALESCE(m.certificate_issue_mode, 'instant') AS certificate_issue_mode, COALESCE(m.bulletin_opt_in, 1) AS bulletin_opt_in,
                m.certificate_path, m.fee_type, $rsSel AS rights_suspended,
                DATEDIFF(m.valid_until, CURDATE()) AS days_until_expiry,
                (SELECT COUNT(*) FROM membership_renewals r WHERE r.membership_id = m.id) AS renewal_count,
                $dupSel
                FROM memberships m WHERE $where" . $searchSql . " ORDER BY m.id DESC LIMIT $offset, $perPage";
        $r = mysqli_query($conn, $sql);
        if ($r) {
            while ($row = mysqli_fetch_assoc($r)) {
                $members[] = $row;
            }
        } else {
            $dbError = 'Query failed: ' . mysqli_error($conn);
        }
    } else {
        $dbError = 'Membership tables not found. Run membership/sql/install_membership_schema.sql on the database.';
    }
} else {
    $dbError = 'No database connection.';
}

$currentDateTime = date('l, F j, Y - g:i A');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Memberships - IRME Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="<?= $admin_base ?>/assets/admin.css">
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
                        <h5>Annual membership</h5>
                        <p>CMS ED &amp; council activities • Phase 5 admin</p>
                    </div>
                </div>
                <div class="d-flex align-items-center" style="gap:12px;">
                    <span class="datetime-display"><i class="fas fa-clock"></i> <?= htmlspecialchars($currentDateTime) ?></span>
                    <a href="dashboard.php" class="btn btn-outline-primary btn-sm">Membership summary</a>
                    <a href="broadcasts.php" class="btn btn-outline-secondary btn-sm">Broadcasts</a>
                    <a href="cleanup-stale.php" class="btn btn-outline-secondary btn-sm">Stale cleanup</a>
                    <a href="<?= $admin_base ?>/dashboard.php" class="btn btn-outline-secondary btn-sm">Site dashboard</a>
                </div>
            </div>
        </div>
    </header>

    <main class="dashboard-content">
        <div class="container-fluid">
            <?php if (!empty($_GET['msg'])): ?>
                <div class="alert alert-success alert-dismissible"><?= htmlspecialchars($_GET['msg']) ?>
                    <button type="button" class="close" data-dismiss="alert">&times;</button></div>
            <?php endif; ?>
            <?php if (!empty($_GET['err'])): ?>
                <div class="alert alert-danger alert-dismissible"><?= htmlspecialchars($_GET['err']) ?>
                    <button type="button" class="close" data-dismiss="alert">&times;</button></div>
            <?php endif; ?>

            <?php if ($dbError): ?>
                <div class="alert alert-warning"><?= htmlspecialchars($dbError) ?></div>
            <?php endif; ?>

            <div class="mb-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between mb-2" style="gap:12px;">
                    <h4 class="mb-0">Members</h4>
                    <div class="d-flex align-items-center" style="gap:6px;">
                        <form method="post" action="list.php" class="m-0">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($listCsrf) ?>">
                            <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
                            <?php if ($searchQ !== ''): ?>
                            <input type="hidden" name="q" value="<?= htmlspecialchars($searchQ) ?>">
                            <?php endif; ?>
                            <input type="hidden" name="export_debug" value="<?= $exportDebug ? '1' : '0' ?>">
                            <button type="submit" name="export_excel" value="1" class="btn btn-sm btn-outline-success">
                                <i class="fas fa-file-excel"></i> Export Excel (all fields)
                            </button>
                        </form>
                        <a href="?do_export=1&filter=<?= urlencode($filter) ?><?= $qParam ?>" class="btn btn-sm btn-outline-secondary" title="Direct export URL fallback">URL</a>
                        <a href="?filter=<?= urlencode($filter) ?>&export_debug=<?= $exportDebug ? '0' : '1' ?><?= $qParam ?>" class="btn btn-sm btn-outline-dark" title="Toggle export debug"><?= $exportDebug ? 'Debug ON' : 'Debug OFF' ?></a>
                    </div>
                </div>
                <?php if ($exportDebug): ?>
                    <div class="alert alert-secondary small mb-2">
                        <strong>Export debug mode:</strong>
                        <div>filter=<?= htmlspecialchars($filter) ?>, requested=<?= $exportRequested ? 'yes' : 'no' ?></div>
                        <?php foreach ($exportDebugInfo as $di): ?>
                            <div>- <?= htmlspecialchars($di) ?></div>
                        <?php endforeach; ?>
                        <div>If download still reloads, check if any output is emitted before headers (BOM/whitespace in included files).</div>
                    </div>
                <?php endif; ?>
                <div class="d-flex flex-wrap mb-1" style="gap:6px;">
                    <a href="?filter=all<?= $qParam ?>" class="btn btn-sm btn-<?= $filter === 'all' ? 'primary' : 'outline-secondary' ?>">All</a>
                    <a href="?filter=annual<?= $qParam ?>" class="btn btn-sm btn-<?= $filter === 'annual' ? 'primary' : 'outline-secondary' ?>">Annual members</a>
                    <a href="?filter=legacy_5_year<?= $qParam ?>" class="btn btn-sm btn-<?= $filter === 'legacy_5_year' ? 'dark' : 'outline-secondary' ?>">Legacy 5-year</a>
                    <a href="?filter=active<?= $qParam ?>" class="btn btn-sm btn-<?= $filter === 'active' ? 'success' : 'outline-secondary' ?>">Active</a>
                    <a href="?filter=renewal_due<?= $qParam ?>" class="btn btn-sm btn-<?= $filter === 'renewal_due' ? 'warning' : 'outline-secondary' ?>">Renewal due</a>
                    <a href="?filter=pending<?= $qParam ?>" class="btn btn-sm btn-<?= $filter === 'pending' ? 'warning' : 'outline-secondary' ?>">Pending (broad)</a>
                    <a href="?filter=pending_application<?= $qParam ?>" class="btn btn-sm btn-<?= $filter === 'pending_application' ? 'warning' : 'outline-secondary' ?>">Pending app</a>
                    <a href="?filter=pending_payment<?= $qParam ?>" class="btn btn-sm btn-<?= $filter === 'pending_payment' ? 'warning' : 'outline-secondary' ?>">Pending pay</a>
                    <a href="?filter=stale_pending<?= $qParam ?>" class="btn btn-sm btn-<?= $filter === 'stale_pending' ? 'dark' : 'outline-secondary' ?>">Stale unpaid</a>
                    <a href="?filter=duplicate_suspicion<?= $qParam ?>" class="btn btn-sm btn-<?= $filter === 'duplicate_suspicion' ? 'danger' : 'outline-secondary' ?>">Dup suspect</a>
                    <a href="?filter=book_buyers<?= $qParam ?>" class="btn btn-sm btn-<?= $filter === 'book_buyers' ? 'success' : 'outline-secondary' ?>">Book buyers</a>
                    <a href="?filter=cert_yes<?= $qParam ?>" class="btn btn-sm btn-<?= $filter === 'cert_yes' ? 'info' : 'outline-secondary' ?>">Cert on file</a>
                </div>
                <div class="d-flex flex-wrap mb-2" style="gap:6px;">
                    <a href="?filter=expiring_soon<?= $qParam ?>" class="btn btn-sm btn-<?= $filter === 'expiring_soon' ? 'warning' : 'outline-secondary' ?>">Expiring 30d</a>
                    <a href="?filter=expired<?= $qParam ?>" class="btn btn-sm btn-<?= $filter === 'expired' ? 'secondary' : 'outline-secondary' ?>">Expired</a>
                    <a href="?filter=bulletin_opt_in<?= $qParam ?>" class="btn btn-sm btn-<?= $filter === 'bulletin_opt_in' ? 'info' : 'outline-secondary' ?>">Bulletin opted-in</a>
                    <a href="?filter=renewed<?= $qParam ?>" class="btn btn-sm btn-<?= $filter === 'renewed' ? 'info' : 'outline-secondary' ?>">Renewed</a>
                    <a href="?filter=unpaid<?= $qParam ?>" class="btn btn-sm btn-<?= $filter === 'unpaid' ? 'danger' : 'outline-secondary' ?>">Unpaid</a>
                    <a href="?filter=cancelled<?= $qParam ?>" class="btn btn-sm btn-<?= $filter === 'cancelled' ? 'dark' : 'outline-secondary' ?>">Cancelled</a>
                    <a href="?filter=suspended<?= $qParam ?>" class="btn btn-sm btn-<?= $filter === 'suspended' ? 'danger' : 'outline-secondary' ?>">Suspended</a>
                </div>
                <form method="get" action="list.php" class="form-inline flex-wrap align-items-center mb-0" style="gap:8px;">
                    <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
                    <label class="sr-only" for="membership-list-q">Search</label>
                    <input type="search" id="membership-list-q" name="q" class="form-control form-control-sm" style="min-width: 220px; max-width: 100%;" placeholder="Name, membership no., email, mobile, ID…" value="<?= htmlspecialchars($searchQ) ?>" autocomplete="off">
                    <button type="submit" class="btn btn-sm btn-primary">Search</button>
                    <?php if ($searchQ !== ''): ?>
                    <a href="?filter=<?= urlencode($filter) ?>" class="btn btn-sm btn-outline-secondary">Clear search</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Membership no.</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Mobile</th>
                                    <th>Applicant</th>
                                    <th>Plan</th>
                                    <th>Valid from</th>
                                    <th>Valid until</th>
                                    <th>Renewal due</th>
                                    <th>Status</th>
                                    <th>Cert mode</th>
                                    <th>Renewals</th>
                                    <th>Dup?</th>
                                    <th>Order link</th>
                                    <th>Susp</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($members)): ?>
                                <tr><td colspan="17" class="text-center text-muted py-4">No records.</td></tr>
                            <?php else: ?>
                                <?php foreach ($members as $m): ?>
                                <tr>
                                    <td><?= (int) $m['id'] ?></td>
                                    <td><code><?= htmlspecialchars($m['membership_no']) ?></code></td>
                                    <td><?= htmlspecialchars($m['full_name']) ?></td>
                                    <td><small><?= htmlspecialchars($m['email']) ?></small></td>
                                    <td><small><?= htmlspecialchars($m['mobile']) ?></small></td>
                                    <td><small><?= htmlspecialchars($m['applicant_type'] ?? '—') ?></small></td>
                                    <td>
                                        <?php
                                        $plan = (string) ($m['membership_plan'] ?? 'annual');
                                        $isLegacy = ($plan === 'legacy_5_year');
                                        ?>
                                        <span class="badge badge-<?= $isLegacy ? 'dark' : 'primary' ?>">
                                            <?= $isLegacy ? 'Legacy 5-Year Member' : 'Annual Member' ?>
                                        </span>
                                        <?php if ((string) ($m['certificate_issue_mode'] ?? 'instant') === 'on_renewal'): ?>
                                            <span class="badge badge-warning">Certificate on Renewal</span>
                                        <?php endif; ?>
                                        <?php if (!empty($m['bulletin_opt_in'])): ?>
                                            <span class="badge badge-info">Bulletin Enabled</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= !empty($m['valid_from']) ? htmlspecialchars(date('d M Y', strtotime($m['valid_from']))) : '—' ?></td>
                                    <td><?= $m['valid_until'] ? htmlspecialchars(date('d M Y', strtotime($m['valid_until']))) : '—' ?></td>
                                    <td><?= $m['renewal_due_date'] ? htmlspecialchars(date('d M Y', strtotime($m['renewal_due_date']))) : '—' ?></td>
                                    <td><small><?= htmlspecialchars($m['membership_status']) ?></small></td>
                                    <td><small><?= htmlspecialchars((string) ($m['certificate_issue_mode'] ?? 'instant')) ?></small></td>
                                    <td><?= (int) ($m['renewal_count'] ?? 0) ?></td>
                                    <td><?= !empty($m['dup_suspect']) ? '<span class="badge badge-warning">!</span>' : '—' ?></td>
                                    <td><?= $m['linked_order_id'] ? (int) $m['linked_order_id'] : '—' ?></td>
                                    <td><?= !empty($m['rights_suspended']) ? '<span class="badge badge-danger">Y</span>' : '—' ?></td>
                                    <td class="align-top" style="min-width: 11rem;">
                                        <div class="d-flex flex-wrap align-items-center" style="gap: 4px;">
                                        <a class="btn btn-sm btn-primary py-0" href="detail.php?id=<?= (int) $m['id'] ?>" title="Full record, payments, logs">Detail</a>
                                        <a class="btn btn-sm btn-outline-secondary py-0" href="edit.php?id=<?= (int) $m['id'] ?>">Edit</a>
                                        <?php if (function_exists('membership_admin_payment_reminder_eligible') && membership_admin_payment_reminder_eligible($m)): ?>
                                        <form method="post" action="list.php" class="d-inline" onsubmit="return confirm('Send payment reminder email (application summary, benefits, secure pay link) to this applicant?');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($listCsrf) ?>">
                                            <input type="hidden" name="membership_id" value="<?= (int) $m['id'] ?>">
                                            <button type="submit" name="send_pending_payment_reminder" value="1" class="btn btn-sm btn-outline-warning py-0" title="Resend payment link + details">Pay link</button>
                                        </form>
                                        <?php endif; ?>
                                        <?php if (($m['payment_status'] ?? '') === 'paid' && ($m['application_status'] ?? '') === 'approved' && (($m['certificate_issue_mode'] ?? 'instant') !== 'on_renewal')): ?>
                                        <form method="post" action="list.php" class="d-inline" onsubmit="return confirm('Send membership confirmation email with certificate attachment to this member?');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($listCsrf) ?>">
                                            <input type="hidden" name="membership_id" value="<?= (int) $m['id'] ?>">
                                            <button type="submit" name="resend_membership_confirmation" value="1" class="btn btn-sm btn-outline-info py-0" title="Resend confirmation + certificate">Email</button>
                                        </form>
                                        <?php endif; ?>
                                        <?php if ($isLegacy && function_exists('membership_legacy_admin_send_eligible') && membership_legacy_admin_send_eligible($m)): ?>
                                        <a class="btn btn-sm btn-outline-dark py-0" href="detail.php?id=<?= (int) $m['id'] ?>&legacy_modal=1#legacy-email" title="Legacy-specific email with certificate + ID (opens detail)">Legacy mail</a>
                                        <?php endif; ?>
                                        <?php if (!empty($m['rights_suspended'])): ?>
                                        <form method="post" action="detail.php?id=<?= (int) $m['id'] ?>#member-suspend" class="d-inline" onsubmit="return confirm('Unsuspend this member?');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($listCsrf) ?>">
                                            <button type="submit" name="unsuspend_rights" value="1" class="btn btn-sm btn-success py-0">Unsuspend</button>
                                        </form>
                                        <?php else: ?>
                                        <form method="post" action="detail.php?id=<?= (int) $m['id'] ?>#member-suspend" class="d-inline" onsubmit="return confirm('Suspend this member?');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($listCsrf) ?>">
                                            <button type="submit" name="suspend_rights" value="1" class="btn btn-sm btn-warning py-0">Suspend</button>
                                        </form>
                                        <?php endif; ?>
                                        <a class="btn btn-sm btn-outline-danger py-0" href="detail.php?id=<?= (int) $m['id'] ?>#danger-delete" title="OTP required">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php if ($totalPages > 1): ?>
                <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap" style="gap:8px;">
                    <small class="text-muted">
                        Showing page <?= (int) $page ?> of <?= (int) $totalPages ?> · <?= (int) $totalRows ?> total records
                    </small>
                    <nav aria-label="Membership pagination">
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="?filter=<?= urlencode($filter) ?>&page=<?= max(1, $page - 1) ?><?= $qParam ?>">Previous</a>
                            </li>
                            <?php
                            $start = max(1, $page - 2);
                            $end = min($totalPages, $page + 2);
                            for ($p = $start; $p <= $end; $p++):
                            ?>
                                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?filter=<?= urlencode($filter) ?>&page=<?= $p ?><?= $qParam ?>"><?= $p ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="?filter=<?= urlencode($filter) ?>&page=<?= min($totalPages, $page + 1) ?><?= $qParam ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.bundle.min.js"></script>
<script src="<?= $admin_base ?>/assets/admin.js"></script>
</body>
</html>
