<?php
/**
 * Admin: single membership — view profile, payments, linked shop order; manual approve / activate.
 * Phase 1 — no Razorpay capture here; activation sets validity from "now" (or paid_at later in Phase 2).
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
require_once dirname(__DIR__, 2) . '/membership/includes/membership_dates.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_resume.php';
require_once dirname(__DIR__, 2) . '/membership/includes/certificate_helpers.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_stale_dupes.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_constants.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_rights.php';
require_once dirname(__DIR__, 2) . '/membership/includes/send_membership_emails.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_legacy_email.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_admin_delete.php';

$admin_base = $isLocal ? '/irme.in/admin' : '/admin';
$siteBase = $isLocal ? '/irme.in' : '';
// Public path prefix for signed resume URLs (admin config does not set $BASE_URL).
if (!isset($BASE_URL)) {
    $BASE_URL = $isLocal ? '/irme.in' : '';
}

$id = (int) ($_GET['id'] ?? 0);
$error = '';
$msg = '';

if (!$conn || $id <= 0) {
    header('Location: list.php');
    exit;
}

$tbl = mysqli_query($conn, "SHOW TABLES LIKE 'memberships'");
if (!$tbl || mysqli_num_rows($tbl) === 0) {
    header('Location: list.php');
    exit;
}

// --- POST actions (admin overrides; CSRF required — Phase 5) ---
$postCsrfOk = ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_membership_csrf_validate($_POST['csrf_token'] ?? ''));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$postCsrfOk) {
    $error = 'Security check failed. Refresh the page and try again.';
}

if ($postCsrfOk) {
    $mrow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE id=$id LIMIT 1"));
    if (!$mrow) {
        header('Location: list.php');
        exit;
    }

    if (isset($_POST['archive_stale_unpaid'])) {
        if (membership_admin_mark_stale_cancelled($conn, $id, (int) ($_SESSION['aid'] ?? 0))) {
            header('Location: detail.php?id=' . $id . '&msg=' . rawurlencode('Stale unpaid record marked cancelled.'));
            exit;
        }
        $error = 'Cannot archive: record is paid, not stale enough, or already final.';
    } elseif (isset($_POST['approve_application'])) {
        $remark = trim((string) ($_POST['remarks_append'] ?? ''));
        $line = '[admin ' . date('Y-m-d H:i') . '] Approved application.' . ($remark !== '' ? ' ' . $remark : '');
        $existing = (string) ($mrow['remarks'] ?? '');
        $newRem = $existing !== '' ? $existing . "\n" . $line : $line;
        $newRemEsc = mysqli_real_escape_string($conn, $newRem);
        mysqli_query($conn, "UPDATE memberships SET application_status='approved', remarks='$newRemEsc', updated_at=NOW() WHERE id=$id");
        header('Location: detail.php?id=' . $id . '&msg=' . rawurlencode('Application marked approved.'));
        exit;
    } elseif (isset($_POST['activate_membership'])) {
        if (($mrow['membership_plan'] ?? 'annual') === 'legacy_5_year') {
            $error = 'Legacy 5-year members should keep imported validity dates. Use renewal workflow when due.';
        } else {
        $force = !empty($_POST['force_without_payment']);
        if (($mrow['payment_status'] ?? '') !== 'paid' && !$force) {
            $error = 'Payment is not marked paid. Use “Activate without payment” only for documented exceptions.';
        } else {
            $anchor = date('Y-m-d H:i:s');
            $v = membership_compute_validity_from_anchor($anchor);
            $note = $force ? ' Activated by admin without payment record (exception).' : ' Activated after payment.';
            $newRem = ($mrow['remarks'] ? $mrow['remarks'] . "\n" : '') . '[admin ' . date('Y-m-d H:i') . ']' . $note;
            $newRemEsc = mysqli_real_escape_string($conn, $newRem);
            $vf = mysqli_real_escape_string($conn, $v['valid_from']);
            $vu = mysqli_real_escape_string($conn, $v['valid_until']);
            $rd = mysqli_real_escape_string($conn, $v['renewal_due']);
            mysqli_query($conn, "UPDATE memberships SET membership_status='active', application_status='approved',
                valid_from='$vf', valid_until='$vu', renewal_due_date='$rd',
                issued_at=COALESCE(issued_at, NOW()), remarks='$newRemEsc', updated_at=NOW() WHERE id=$id");
            header('Location: detail.php?id=' . $id . '&msg=' . rawurlencode('Membership activated and validity set.'));
            exit;
        }
        }
    } elseif (isset($_POST['mark_expired'])) {
        $newRem = ($mrow['remarks'] ? $mrow['remarks'] . "\n" : '') . '[admin ' . date('Y-m-d H:i') . '] Marked expired manually.';
        mysqli_query($conn, "UPDATE memberships SET membership_status='expired', remarks='" . mysqli_real_escape_string($conn, $newRem) . "', updated_at=NOW() WHERE id=$id");
        header('Location: detail.php?id=' . $id . '&msg=' . rawurlencode('Marked as expired.'));
        exit;
    } elseif (isset($_POST['mark_cancelled'])) {
        $newRem = ($mrow['remarks'] ? $mrow['remarks'] . "\n" : '') . '[admin ' . date('Y-m-d H:i') . '] Cancelled by admin.';
        mysqli_query($conn, "UPDATE memberships SET membership_status='cancelled', remarks='" . mysqli_real_escape_string($conn, $newRem) . "', updated_at=NOW() WHERE id=$id");
        header('Location: detail.php?id=' . $id . '&msg=' . rawurlencode('Membership cancelled.'));
        exit;
    } elseif (isset($_POST['suspend_rights'])) {
        $chk = mysqli_query($conn, "SHOW COLUMNS FROM memberships LIKE 'rights_suspended'");
        if (!$chk || mysqli_num_rows($chk) === 0) {
            $error = 'Run membership/sql/membership_rights_suspended.sql to enable suspend.';
        } else {
            $newRem = ($mrow['remarks'] ? $mrow['remarks'] . "\n" : '') . '[admin ' . date('Y-m-d H:i') . '] Rights suspended (verify, portal, certificate, renewals, emails blocked).';
            mysqli_query($conn, "UPDATE memberships SET rights_suspended=1, remarks='" . mysqli_real_escape_string($conn, $newRem) . "', updated_at=NOW() WHERE id=$id");
            header('Location: detail.php?id=' . $id . '&msg=' . rawurlencode('Member rights suspended.'));
            exit;
        }
    } elseif (isset($_POST['unsuspend_rights'])) {
        $chk = mysqli_query($conn, "SHOW COLUMNS FROM memberships LIKE 'rights_suspended'");
        if (!$chk || mysqli_num_rows($chk) === 0) {
            $error = 'Column rights_suspended missing. Run membership_rights_suspended.sql.';
        } else {
            $newRem = ($mrow['remarks'] ? $mrow['remarks'] . "\n" : '') . '[admin ' . date('Y-m-d H:i') . '] Rights unsuspended.';
            mysqli_query($conn, "UPDATE memberships SET rights_suspended=0, remarks='" . mysqli_real_escape_string($conn, $newRem) . "', updated_at=NOW() WHERE id=$id");
            header('Location: detail.php?id=' . $id . '&msg=' . rawurlencode('Member rights restored.'));
            exit;
        }
    } elseif (isset($_POST['request_delete_otp'])) {
        $code = (string) random_int(100000, 999999);
        $_SESSION['membership_admin_delete_otp'] = [
            'mid' => $id,
            'hash' => password_hash($code, PASSWORD_DEFAULT),
            'exp' => time() + 900,
        ];
        if (membership_mail_admin_delete_otp($code, $mrow)) {
            header('Location: detail.php?id=' . $id . '&msg=' . rawurlencode('OTP sent to ' . membership_delete_otp_recipient_email() . '. Enter it below within 15 minutes.'));
            exit;
        }
        unset($_SESSION['membership_admin_delete_otp']);
        $error = 'Could not send OTP email. Check shop mail (SMTP) configuration.';
    } elseif (isset($_POST['confirm_permanent_delete'])) {
        $bag = $_SESSION['membership_admin_delete_otp'] ?? null;
        $otp = preg_replace('/\D/', '', (string) ($_POST['delete_otp'] ?? ''));
        if (!is_array($bag) || (int) ($bag['mid'] ?? 0) !== $id || (int) ($bag['exp'] ?? 0) < time()) {
            $error = 'OTP expired or not requested. Click “Send OTP” again.';
        } elseif ($otp === '' || strlen($otp) !== 6 || empty($bag['hash']) || !password_verify($otp, $bag['hash'])) {
            $error = 'Invalid OTP.';
        } else {
            unset($_SESSION['membership_admin_delete_otp']);
            $delErr = membership_admin_permanent_delete_member($conn, $id);
            if ($delErr !== null) {
                $error = $delErr;
            } else {
                header('Location: list.php?msg=' . rawurlencode('Membership #' . $id . ' permanently deleted.'));
                exit;
            }
        }
    } elseif (isset($_POST['save_remarks'])) {
        $r = trim((string) ($_POST['remarks'] ?? ''));
        mysqli_query($conn, "UPDATE memberships SET remarks='" . mysqli_real_escape_string($conn, $r) . "', updated_at=NOW() WHERE id=$id");
        header('Location: detail.php?id=' . $id . '&msg=' . rawurlencode('Remarks saved.'));
        exit;
    } elseif (isset($_POST['generate_certificate'])) {
        if (!membership_certificate_eligible($mrow)) {
            $error = 'Certificate file can only be generated for paid, approved members within their valid-through date (same rule as public download).';
        } else {
            $html = membership_build_certificate_html($mrow, true, false, $conn);
            $adminAid = isset($_SESSION['aid']) ? (int) $_SESSION['aid'] : null;
            $path = membership_persist_certificate_file($conn, $mrow, $html, $adminAid);
            if ($path) {
                header('Location: detail.php?id=' . $id . '&msg=' . rawurlencode('Certificate saved: ' . $path));
                exit;
            }
            $error = 'Could not write certificate file (check directory permissions on membership/uploads/certificates/).';
        }
    } elseif (isset($_POST['send_legacy_certificate_email'])) {
        $photoErr = null;
        $lf = $_FILES['legacy_member_photo'] ?? null;
        if (is_array($lf) && !empty($lf['name'])) {
            $fe = (int) ($lf['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($fe === UPLOAD_ERR_OK) {
                $photoErr = membership_save_member_photo_from_upload($id, $lf);
            } elseif ($fe !== UPLOAD_ERR_NO_FILE) {
                $photoErr = 'Photo upload failed (code ' . $fe . ').';
            }
        }
        if ($photoErr !== null) {
            $error = $photoErr;
        } elseif (!membership_legacy_admin_send_eligible($mrow)) {
            $error = 'Legacy certificate email is only for paid, approved legacy (imported) members with a valid email and unsuspended rights.';
        } else {
            $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
            $scheme = $https ? 'https' : 'http';
            $host = preg_replace('/:\d+$/', '', strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost')));
            $verifyUrl = $scheme . '://' . $host . $siteBase . '/membership/verify.php';
            $persist = !empty($_POST['legacy_persist_dates']);
            $vfIn = (string) ($_POST['legacy_valid_from'] ?? '');
            $vuIn = (string) ($_POST['legacy_valid_until'] ?? '');
            $rdIn = (string) ($_POST['legacy_renewal_due'] ?? '');
            $paymentCapture = [
                'amount' => (string) ($_POST['legacy_pay_amount'] ?? ''),
                'received_on' => (string) ($_POST['legacy_pay_date'] ?? ''),
                'method' => (string) ($_POST['legacy_pay_method'] ?? 'cash'),
                'utr' => (string) ($_POST['legacy_pay_utr'] ?? ''),
            ];
            $res = membership_legacy_admin_send_certificate_email(
                $conn,
                $mrow,
                $verifyUrl,
                $vfIn,
                $vuIn,
                $rdIn,
                $persist,
                $paymentCapture,
                (int) ($_SESSION['aid'] ?? 0)
            );
            if (!empty($res['ok'])) {
                header('Location: detail.php?id=' . $id . '&msg=' . rawurlencode('Legacy membership email (details + certificate + ID card) sent to ' . ($mrow['email'] ?? '') . '.'));
                exit;
            }
            $error = (string) ($res['error'] ?? 'Could not send legacy membership email.');
        }
    }
}

$adminCsrf = admin_membership_csrf_token();
$csrfHtml = '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($adminCsrf) . '">';

if (!empty($_GET['msg'])) {
    $msg = (string) $_GET['msg'];
}

$m = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE id=$id LIMIT 1"));
if (!$m) {
    header('Location: list.php');
    exit;
}

$payments = [];
$pt = mysqli_query($conn, "SELECT * FROM membership_payments WHERE membership_id=$id ORDER BY id DESC");
if ($pt) {
    while ($p = mysqli_fetch_assoc($pt)) {
        $payments[] = $p;
    }
}

$linkedOrder = null;
if (!empty($m['linked_order_id'])) {
    $oid = (int) $m['linked_order_id'];
    $linkedOrder = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_orders WHERE id=$oid LIMIT 1"));
}

$eff = membership_public_effective_status($m);
$currentDateTime = date('l, F j, Y - g:i A');
$membershipPlan = (string) ($m['membership_plan'] ?? 'annual');
$isLegacyMember = ($membershipPlan === 'legacy_5_year');

$legacyEmailEligible = false;
$legacyFormFrom = '';
$legacyFormUntil = '';
$legacyFormRenewal = '';
$legacyResolvedPay = null;
$legacyHasPaidPaymentRow = false;
$legacyPayAmountDefault = '';
$legacyPayDateDefault = date('Y-m-d');
$legacyHasPhotoForIdCard = false;
if ($isLegacyMember) {
    $legacyEmailEligible = membership_legacy_admin_send_eligible($m);
    $legacyFormFrom = !empty($m['valid_from']) ? date('Y-m-d', strtotime((string) $m['valid_from'])) : '';
    $legacyFormUntil = !empty($m['valid_until']) ? date('Y-m-d', strtotime((string) $m['valid_until'])) : '';
    $legacyFormRenewal = !empty($m['renewal_due_date']) ? date('Y-m-d', strtotime((string) $m['renewal_due_date'])) : '';
    $legacyResolvedPay = membership_legacy_resolve_paid_payment($conn, $m);
    $legacyHasPaidPaymentRow = $legacyResolvedPay !== null;
    if (!empty($m['amount_payable']) && (float) $m['amount_payable'] > 0) {
        $legacyPayAmountDefault = number_format((float) $m['amount_payable'], 2, '.', '');
    }
    if ($conn && function_exists('membership_member_photo_data_uri')) {
        $legacyHasPhotoForIdCard = membership_member_photo_data_uri($conn, $m) !== null;
    }
}

$paidPayment = null;
foreach ($payments as $p) {
    if (($p['payment_status'] ?? '') === 'paid') {
        $paidPayment = $p;
        break;
    }
}
$paidPaymentOfflineMeta = null;
if ($paidPayment && strncmp((string) ($paidPayment['razorpay_order_id'] ?? ''), 'OFFLINE-', 8) === 0) {
    $decoded = json_decode((string) ($paidPayment['raw_response_json'] ?? ''), true);
    $paidPaymentOfflineMeta = is_array($decoded) ? $decoded : [];
}

$resumeUrl = '';
if (($m['payment_status'] ?? '') !== 'paid') {
    $resumeUrl = membership_resume_url((int) $m['id'], (string) $m['membership_no']);
}

$daysUntilExpiry = null;
$expiryAdminLabel = '—';
if (!empty($m['valid_until'])) {
    $daysUntilExpiry = (int) floor((strtotime($m['valid_until'] . ' 23:59:59') - strtotime(date('Y-m-d'))) / 86400);
    if ($daysUntilExpiry < 0) {
        $expiryAdminLabel = 'Expired (' . abs($daysUntilExpiry) . ' days ago)';
    } elseif ($daysUntilExpiry === 0) {
        $expiryAdminLabel = 'Expires today';
    } elseif ($daysUntilExpiry <= 30) {
        $expiryAdminLabel = 'Expiring soon (' . $daysUntilExpiry . ' days left)';
    } else {
        $expiryAdminLabel = 'Active (' . $daysUntilExpiry . ' days left)';
    }
}

$certEligibleNow = membership_certificate_eligible($m);
$certOnFile = !empty($m['certificate_path']);

$membershipRawDumpFlags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE;
if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
    $membershipRawDumpFlags |= JSON_INVALID_UTF8_SUBSTITUTE;
}
$membershipRawDump = json_encode($m, $membershipRawDumpFlags);
if ($membershipRawDump === false) {
    $membershipRawDump = print_r($m, true);
}

$renewals = [];
$rt = mysqli_query($conn, "SELECT * FROM membership_renewals WHERE membership_id=$id ORDER BY id DESC");
if ($rt) {
    while ($rw = mysqli_fetch_assoc($rt)) {
        $renewals[] = $rw;
    }
}

$notifLog = [];
$nt = mysqli_query($conn, "SELECT * FROM membership_notifications_log WHERE membership_id=$id ORDER BY id DESC LIMIT 40");
if ($nt) {
    while ($rw = mysqli_fetch_assoc($nt)) {
        $notifLog[] = $rw;
    }
}

$certLog = [];
$ct = mysqli_query($conn, "SELECT * FROM membership_certificate_log WHERE membership_id=$id ORDER BY id DESC LIMIT 25");
if ($ct) {
    while ($rw = mysqli_fetch_assoc($ct)) {
        $certLog[] = $rw;
    }
}

$dupAnalysis = membership_duplicate_analysis($conn, $m);
$isStaleUnpaid = membership_row_is_stale_unpaid_pending($m);

$lastAnyNotif = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MAX(sent_at) AS t FROM membership_notifications_log WHERE membership_id=$id AND status='sent'"));
$lastRenewalN = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MAX(sent_at) AS t FROM membership_notifications_log WHERE membership_id=$id AND status='sent' AND template_key LIKE 'renewal%'"));
$lastBulletinN = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MAX(sent_at) AS t FROM membership_notifications_log WHERE membership_id=$id AND status='sent' AND (template_key LIKE 'member_update_delivery:%' OR template_key LIKE 'custom_broadcast:%')"));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Membership #<?= (int) $m['id'] ?> - IRME Admin</title>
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
                        <h5><?= htmlspecialchars($m['full_name']) ?></h5>
                        <p><code><?= htmlspecialchars($m['membership_no']) ?></code></p>
                    </div>
                </div>
                <div class="text-right">
                    <a href="edit.php?id=<?= (int) $id ?>" class="btn btn-sm btn-primary mr-1">Edit record</a>
                    <a href="list.php" class="btn btn-outline-secondary btn-sm">← Back to list</a>
                </div>
            </div>
        </div>
    </header>

    <main class="dashboard-content">
        <div class="container-fluid">
            <?php if ($msg): ?><div class="alert alert-success alert-dismissible"><?= htmlspecialchars($msg) ?><button type="button" class="close" data-dismiss="alert">&times;</button></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

            <?php
            $hasRsCol = mysqli_query($conn, "SHOW COLUMNS FROM memberships LIKE 'rights_suspended'");
            $hasRightsSuspendedCol = $hasRsCol && mysqli_num_rows($hasRsCol) > 0;
            if ($hasRightsSuspendedCol && membership_rights_suspended($m)): ?>
                <div class="alert alert-danger py-2"><strong>Rights suspended.</strong> Public verify shows “Suspended”; certificate, member portal, renewal, bulletins and expiry reminders are blocked until you unsuspend.</div>
            <?php endif; ?>

            <?php if (!empty($dupAnalysis['warnings'])): ?>
            <div class="alert alert-warning">
                <strong>Possible duplicate / overlap</strong>
                <ul class="mb-0 small"><?php foreach ($dupAnalysis['warnings'] as $w): ?><li><?= htmlspecialchars($w) ?></li><?php endforeach; ?></ul>
                <?php if (!empty($dupAnalysis['related_ids'])): ?>
                    <p class="small mb-0 mt-2">Open related: <?php foreach ($dupAnalysis['related_ids'] as $rid): ?>
                        <a href="detail.php?id=<?= (int) $rid ?>">#<?= (int) $rid ?></a>
                    <?php endforeach; ?></p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if ($isStaleUnpaid): ?>
            <div class="alert alert-secondary d-flex justify-content-between align-items-center flex-wrap">
                <span class="small"><strong>Stale unpaid:</strong> older than <?= (int) membership_stale_pending_days() ?> days, never paid — safe to cancel for housekeeping.</span>
                <form method="post" class="m-0 mt-2 mt-md-0" onsubmit="return confirm('Mark this stale record as cancelled?');">
                    <?= $csrfHtml ?>
                    <button type="submit" name="archive_stale_unpaid" value="1" class="btn btn-sm btn-outline-dark">Archive (cancel)</button>
                </form>
            </div>
            <?php endif; ?>

            <?php if ($daysUntilExpiry !== null && $daysUntilExpiry >= 0 && $daysUntilExpiry <= 30 && ($m['payment_status'] ?? '') === 'paid'): ?>
            <div class="alert alert-info py-2 small mb-3"><strong>Expiring soon:</strong> <?= (int) $daysUntilExpiry ?> day(s) left on validity.</div>
            <?php endif; ?>
            <?php if ($isLegacyMember): ?>
            <div class="alert alert-secondary py-2 small mb-3">
                <strong>Legacy import record:</strong> Imported from historical students data. By default, certificate issue may be deferred until renewal — use <strong>Legacy email (certificate + ID)</strong> below when you need to email the member the same PDF bundle as annual members.
            </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-lg-7">
                    <div class="card mb-3">
                        <div class="card-header">Profile</div>
                        <div class="card-body">
                            <dl class="row mb-0 small">
                                <dt class="col-sm-4">Database ID</dt><dd class="col-sm-8"><code><?= (int) $m['id'] ?></code></dd>
                                <dt class="col-sm-4">Membership no.</dt><dd class="col-sm-8"><code><?= htmlspecialchars($m['membership_no'] ?? '') ?></code></dd>
                                <dt class="col-sm-4">Full name</dt><dd class="col-sm-8"><?= htmlspecialchars($m['full_name'] ?? '') ?></dd>
                                <dt class="col-sm-4">Father's name</dt><dd class="col-sm-8"><?= htmlspecialchars(trim((string) ($m['father_name'] ?? ''))) !== '' ? htmlspecialchars($m['father_name']) : '—' ?></dd>
                                <dt class="col-sm-4">Email</dt><dd class="col-sm-8"><?= htmlspecialchars($m['email']) ?></dd>
                                <dt class="col-sm-4">Mobile</dt><dd class="col-sm-8"><?= htmlspecialchars($m['mobile']) ?></dd>
                                <dt class="col-sm-4">Address</dt><dd class="col-sm-8"><?= nl2br(htmlspecialchars($m['address'])) ?></dd>
                                <dt class="col-sm-4">State / District</dt><dd class="col-sm-8"><?= htmlspecialchars($m['state']) ?> / <?= htmlspecialchars($m['district'] ?? '') ?></dd>
                                <dt class="col-sm-4">PIN</dt><dd class="col-sm-8"><?= htmlspecialchars($m['pin_code']) ?></dd>
                                <dt class="col-sm-4">Course</dt><dd class="col-sm-8"><?= htmlspecialchars($m['course_name']) ?></dd>
                                <dt class="col-sm-4">Institute</dt><dd class="col-sm-8"><?= htmlspecialchars($m['institute_name']) ?></dd>
                                <dt class="col-sm-4">Council</dt><dd class="col-sm-8"><?= htmlspecialchars($m['council_name']) ?></dd>
                                <dt class="col-sm-4">Applicant type</dt><dd class="col-sm-8"><?= htmlspecialchars($m['applicant_type']) ?></dd>
                                <dt class="col-sm-4">Membership plan</dt>
                                <dd class="col-sm-8">
                                    <?php if ($isLegacyMember): ?>
                                        <span class="badge badge-dark">Legacy 5-Year Member</span>
                                    <?php else: ?>
                                        <span class="badge badge-primary">Annual Member</span>
                                    <?php endif; ?>
                                </dd>
                                <dt class="col-sm-4">Certificate issue mode</dt>
                                <dd class="col-sm-8">
                                    <?= htmlspecialchars((string) ($m['certificate_issue_mode'] ?? 'instant')) ?>
                                    <?php if (($m['certificate_issue_mode'] ?? 'instant') === 'on_renewal'): ?>
                                        <span class="badge badge-warning ml-1">Certificate on Renewal</span>
                                    <?php endif; ?>
                                </dd>
                                <dt class="col-sm-4">Bulletin opt-in</dt>
                                <dd class="col-sm-8"><?= !empty($m['bulletin_opt_in']) ? '<span class="badge badge-info">Bulletin Enabled</span>' : '<span class="badge badge-light">Disabled</span>' ?></dd>
                                <dt class="col-sm-4">Legacy source</dt>
                                <dd class="col-sm-8"><?= htmlspecialchars((string) ($m['legacy_source'] ?? '—')) ?></dd>
                                <dt class="col-sm-4">Legacy student id</dt>
                                <dd class="col-sm-8"><?= !empty($m['legacy_student_id']) ? (int) $m['legacy_student_id'] : '—' ?></dd>
                                <dt class="col-sm-4">Fee category</dt>
                                <dd class="col-sm-8">
                                    <?php if (($m['fee_type'] ?? '') === 'discounted'): ?>
                                        <span class="badge badge-success">Discounted (verified CMS ED book buyer)</span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Regular</span>
                                    <?php endif; ?>
                                    · Amount on record: ₹<?= number_format((float) $m['amount_payable'], 2) ?>
                                </dd>
                                <dt class="col-sm-4">Public verify preview</dt><dd class="col-sm-8"><strong><?= htmlspecialchars($eff['effective_label']) ?></strong> <?= $eff['is_active'] ? '(active)' : '' ?></dd>
                                <dt class="col-sm-4">Expiry (admin)</dt>
                                <dd class="col-sm-8"><?= htmlspecialchars($expiryAdminLabel) ?></dd>
                                <dt class="col-sm-4">Certificate</dt>
                                <dd class="col-sm-8">
                                    <?php if ($certOnFile): ?>
                                        <span class="badge badge-success">On file</span>
                                        <small class="text-muted d-block"><?= htmlspecialchars($m['certificate_path']) ?></small>
                                    <?php else: ?>
                                        <span class="badge badge-light">Not persisted</span>
                                        <?php if (($m['certificate_issue_mode'] ?? 'instant') === 'on_renewal'): ?>
                                            <small class="text-muted d-block">No certificate is issued during legacy import period. It will be issued after renewal payment.</small>
                                        <?php else: ?>
                                            <small class="text-muted d-block">Certificate is emailed when paid; on-disk file is optional.</small>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <?php if ($certEligibleNow): ?>
                                        <span class="badge badge-info mt-1">Eligible for download</span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary mt-1">Not eligible</span>
                                    <?php endif; ?>
                                </dd>
                                <dt class="col-sm-4">Linked shop order id</dt>
                                <dd class="col-sm-8"><?= !empty($m['linked_order_id']) ? (int) $m['linked_order_id'] : '—' ?> <span class="text-muted">(book-buyer evidence)</span></dd>
                                <dt class="col-sm-4">Last payment row id</dt>
                                <dd class="col-sm-8"><?= !empty($m['last_payment_id']) ? (int) $m['last_payment_id'] : '—' ?> <span class="text-muted">(membership_payments.id)</span></dd>
                                <dt class="col-sm-4">Issued at</dt>
                                <dd class="col-sm-8"><?= !empty($m['issued_at']) ? htmlspecialchars($m['issued_at']) : '—' ?></dd>
                                <dt class="col-sm-4">Valid from / until</dt>
                                <dd class="col-sm-8"><?= !empty($m['valid_from']) ? htmlspecialchars($m['valid_from']) : '—' ?> → <?= !empty($m['valid_until']) ? htmlspecialchars($m['valid_until']) : '—' ?></dd>
                                <dt class="col-sm-4">Renewal due (DB)</dt>
                                <dd class="col-sm-8"><?= !empty($m['renewal_due_date']) ? htmlspecialchars($m['renewal_due_date']) : '—' ?></dd>
                                <dt class="col-sm-4">Record created</dt>
                                <dd class="col-sm-8"><?= !empty($m['created_at']) ? htmlspecialchars($m['created_at']) : '—' ?></dd>
                                <dt class="col-sm-4">Last updated</dt>
                                <dd class="col-sm-8"><?= !empty($m['updated_at']) ? htmlspecialchars($m['updated_at']) : '—' ?></dd>
                                <?php if ($hasRightsSuspendedCol): ?>
                                <dt class="col-sm-4">Rights suspended</dt>
                                <dd class="col-sm-8"><?= !empty($m['rights_suspended']) ? '<span class="badge badge-danger">Yes</span>' : '<span class="badge badge-light">No</span>' ?></dd>
                                <?php endif; ?>
                            </dl>
                            <details class="mt-3 border rounded p-2 bg-light">
                                <summary class="small font-weight-bold text-muted" style="cursor:pointer;">Complete raw record (all database columns)</summary>
                                <pre class="small mb-0 mt-2 p-2 bg-white border rounded" style="max-height: 28rem; overflow: auto; white-space: pre-wrap; word-break: break-word;"><?= htmlspecialchars($membershipRawDump) ?></pre>
                            </details>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">Declarations &amp; consent (application form)</div>
                        <div class="card-body small">
                            <dl class="row mb-0">
                                <dt class="col-sm-4">Terms version</dt>
                                <dd class="col-sm-8"><?= htmlspecialchars($m['terms_version'] ?? '—') ?></dd>
                                <dt class="col-sm-4">Terms accepted at</dt>
                                <dd class="col-sm-8"><?= $m['terms_accepted_at'] ? htmlspecialchars($m['terms_accepted_at']) : '—' ?></dd>
                                <dt class="col-sm-4">Disclaimer / informational ack.</dt>
                                <dd class="col-sm-8"><?= !empty($m['disclaimer_acknowledged']) ? 'Yes (tick recorded at application)' : 'No' ?></dd>
                                <dt class="col-sm-4">Full declaration log</dt>
                                <dd class="col-sm-8"><pre class="small bg-light p-2 mb-0" style="white-space:pre-wrap;max-height:220px;overflow:auto;"><?= htmlspecialchars($m['remarks'] ?? '') ?></pre></dd>
                            </dl>
                        </div>
                    </div>

                    <div class="card mb-3 border-primary">
                        <div class="card-header bg-light"><strong>Workflow</strong> — application, payment, membership</div>
                        <div class="card-body">
                            <p class="mb-1"><strong>Application:</strong> <?= htmlspecialchars($m['application_status']) ?></p>
                            <p class="mb-1"><strong>Payment:</strong> <?= htmlspecialchars($m['payment_status']) ?></p>
                            <p class="mb-3"><strong>Membership:</strong> <?= htmlspecialchars($m['membership_status']) ?></p>
                            <p class="small text-muted mb-2">Valid from <?= $m['valid_from'] ? htmlspecialchars($m['valid_from']) : '—' ?> until <?= $m['valid_until'] ? htmlspecialchars($m['valid_until']) : '—' ?></p>

                            <form method="post" class="d-inline">
                                <?= $csrfHtml ?>
                                <button type="submit" name="approve_application" value="1" class="btn btn-sm btn-outline-primary mb-2">Approve application</button>
                            </form>
                            <form method="post" class="mb-2" onsubmit="return confirm('Activate membership and set 12-month validity from now?');">
                                <?= $csrfHtml ?>
                                <button type="submit" name="activate_membership" value="1" class="btn btn-sm btn-success" <?= $isLegacyMember ? 'disabled title="Legacy plan keeps imported dates"' : '' ?>>Activate / set validity</button>
                                <label class="ml-2 small"><input type="checkbox" name="force_without_payment" value="1"> Activate without payment (exception)</label>
                            </form>
                            <form method="post" class="d-inline" onsubmit="return confirm('Mark as expired?');">
                                <?= $csrfHtml ?>
                                <button type="submit" name="mark_expired" value="1" class="btn btn-sm btn-outline-secondary">Mark expired</button>
                            </form>
                            <form method="post" class="d-inline" onsubmit="return confirm('Cancel this membership?');">
                                <?= $csrfHtml ?>
                                <button type="submit" name="mark_cancelled" value="1" class="btn btn-sm btn-outline-danger">Cancel</button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <?php if ($resumeUrl !== ''): ?>
                    <div class="card mb-3 border-info">
                        <div class="card-header">Resume payment (share with applicant)</div>
                        <div class="card-body small">
                            <p class="mb-2">Pending gateway — signed link to reopen Razorpay:</p>
                            <input type="text" class="form-control form-control-sm mb-2" readonly value="<?= htmlspecialchars($resumeUrl) ?>">
                            <p class="text-muted mb-0">Link is signed; do not expose publicly on websites.</p>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="card mb-3">
                        <div class="card-header">Activity &amp; delivery snapshot</div>
                        <div class="card-body small">
                            <dl class="row mb-0">
                                <dt class="col-6">Record created</dt>
                                <dd class="col-6"><?= $m['created_at'] ? htmlspecialchars($m['created_at']) : '—' ?></dd>
                                <dt class="col-6">First paid at</dt>
                                <dd class="col-6"><?= $paidPayment && !empty($paidPayment['paid_at']) ? htmlspecialchars($paidPayment['paid_at']) : '—' ?></dd>
                                <dt class="col-6">Renewals count</dt>
                                <dd class="col-6"><?= count($renewals) ?></dd>
                                <dt class="col-6">Last cert file action</dt>
                                <dd class="col-6"><?= !empty($certLog[0]['created_at']) ? htmlspecialchars($certLog[0]['created_at']) : '—' ?></dd>
                                <dt class="col-6">Last any email log</dt>
                                <dd class="col-6"><?= !empty($lastAnyNotif['t']) ? htmlspecialchars($lastAnyNotif['t']) : '—' ?></dd>
                                <dt class="col-6">Last renewal reminder</dt>
                                <dd class="col-6"><?= !empty($lastRenewalN['t']) ? htmlspecialchars($lastRenewalN['t']) : '—' ?></dd>
                                <dt class="col-6">Last bulletin email</dt>
                                <dd class="col-6"><?= !empty($lastBulletinN['t']) ? htmlspecialchars($lastBulletinN['t']) : '—' ?></dd>
                            </dl>
                            <p class="mb-0 mt-2"><a href="broadcasts.php" class="small">Recent broadcast batches →</a></p>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">Digital certificate (admin)</div>
                        <div class="card-body small">
                            <p class="mb-2">Generates HTML under <code>membership/uploads/certificates/</code> and updates <code>certificate_path</code>. Same compliant wording as public download.</p>
                            <form method="post" onsubmit="return confirm('Generate or regenerate certificate file on disk?');">
                                <?= $csrfHtml ?>
                                <button type="submit" name="generate_certificate" value="1" class="btn btn-sm btn-outline-primary" <?= $certEligibleNow ? '' : 'disabled title="Not eligible"' ?>>
                                    Generate / regenerate file
                                </button>
                            </form>
                            <?php if (!$certEligibleNow): ?>
                                <p class="text-muted mb-0 mt-2">Button disabled until member is paid, approved, and inside valid-through window.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($isLegacyMember): ?>
                    <div class="card mb-3 border-dark" id="legacy-email">
                        <div class="card-header bg-light"><strong>Legacy email</strong> — certificate + ID card</div>
                        <div class="card-body small">
                            <p class="mb-2">Sends a <strong>separate</strong> message from the annual “resend confirmation” on the list screen. Uses legacy-specific wording, attaches membership certificate and I.D. card (same pipeline as paid activation), and logs with template <code><?= htmlspecialchars(membership_legacy_admin_email_template_key()) ?></code>.</p>
                            <?php if ($legacyEmailEligible): ?>
                                <button type="button" class="btn btn-sm btn-dark" data-toggle="modal" data-target="#legacyEmailModal">
                                    Send legacy membership email…
                                </button>
                                <p class="text-muted mb-0 mt-2">If dates are missing or wrong on file, enter them in the dialog. If there is no <code>membership_payments</code> row yet, the dialog asks for offline payment amount, date, and mode (same idea as Add offline member). Optionally save validity dates to the record before sending.</p>
                            <?php else: ?>
                                <p class="text-muted mb-0">Not available: requires paid legacy member, approved application, valid email, and rights not suspended.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="card mb-3">
                        <div class="card-header">Renewal history</div>
                        <div class="card-body p-0">
                            <?php if (empty($renewals)): ?>
                                <p class="p-3 small text-muted mb-0">No renewal rows yet.</p>
                            <?php else: ?>
                                <table class="table table-sm mb-0 small">
                                    <thead><tr><th>ID</th><th>Prev. valid until</th><th>New valid until</th><th>Payment id</th><th>When</th></tr></thead>
                                    <tbody>
                                    <?php foreach ($renewals as $rn): ?>
                                        <tr>
                                            <td><?= (int) $rn['id'] ?></td>
                                            <td><?= $rn['previous_valid_until'] ? htmlspecialchars($rn['previous_valid_until']) : '—' ?></td>
                                            <td><?= htmlspecialchars($rn['new_valid_until']) ?></td>
                                            <td><?= $rn['membership_payment_id'] ? (int) $rn['membership_payment_id'] : '—' ?></td>
                                            <td><?= htmlspecialchars($rn['renewed_at']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">Reminder / notification log (recent)</div>
                        <div class="card-body p-0">
                            <?php if (empty($notifLog)): ?>
                                <p class="p-3 small text-muted mb-0">No notification rows.</p>
                            <?php else: ?>
                                <table class="table table-sm mb-0 small">
                                    <thead><tr><th>ID</th><th>Channel</th><th>Template</th><th>Status</th><th>Sent</th></tr></thead>
                                    <tbody>
                                    <?php foreach ($notifLog as $nl): ?>
                                        <tr>
                                            <td><?= (int) $nl['id'] ?></td>
                                            <td><?= htmlspecialchars($nl['channel']) ?></td>
                                            <td><code><?= htmlspecialchars($nl['template_key'] ?? '') ?></code></td>
                                            <td><?= htmlspecialchars($nl['status']) ?></td>
                                            <td><?= $nl['sent_at'] ? htmlspecialchars($nl['sent_at']) : '—' ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">Certificate audit log</div>
                        <div class="card-body p-0">
                            <?php if (empty($certLog)): ?>
                                <p class="p-3 small text-muted mb-0">No certificate log entries.</p>
                            <?php else: ?>
                                <table class="table table-sm mb-0 small">
                                    <thead><tr><th>When</th><th>Action</th><th>File</th></tr></thead>
                                    <tbody>
                                    <?php foreach ($certLog as $cl): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($cl['created_at']) ?></td>
                                            <td><?= htmlspecialchars($cl['action']) ?></td>
                                            <td><small><?= htmlspecialchars($cl['file_path'] ?? '—') ?></small></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">Payment summary (membership)</div>
                        <div class="card-body small">
                            <?php if ($paidPayment): ?>
                                <p class="mb-1"><strong>Status:</strong> <?= htmlspecialchars($m['payment_status']) ?> / <?= htmlspecialchars($m['membership_status']) ?></p>
                                <p class="mb-1"><strong>Amount paid:</strong> ₹<?= number_format((float) $paidPayment['amount'], 2) ?></p>
                                <?php if ($paidPaymentOfflineMeta !== null): ?>
                                    <p class="mb-1"><strong>Payment channel:</strong> Offline (admin recorded)</p>
                                    <?php if (!empty($paidPaymentOfflineMeta['method'])): ?>
                                        <p class="mb-1"><strong>Method:</strong> <?= htmlspecialchars($paidPaymentOfflineMeta['method'] === 'cash' ? 'Cash' : 'Online (UPI / bank)') ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($paidPaymentOfflineMeta['received_on'])): ?>
                                        <p class="mb-1"><strong>Payment received on:</strong> <?= htmlspecialchars((string) $paidPaymentOfflineMeta['received_on']) ?></p>
                                    <?php endif; ?>
                                    <p class="mb-1"><strong>UTR / reference:</strong> <code><?= htmlspecialchars(trim((string) ($paidPayment['razorpay_payment_id'] ?? '')) !== '' ? (string) $paidPayment['razorpay_payment_id'] : '—') ?></code></p>
                                    <p class="mb-1"><strong>Internal reference:</strong> <code><?= htmlspecialchars($paidPayment['razorpay_order_id'] ?? '') ?></code></p>
                                <?php else: ?>
                                    <p class="mb-1"><strong>Razorpay payment id:</strong> <code><?= htmlspecialchars($paidPayment['razorpay_payment_id'] ?? '') ?></code></p>
                                    <p class="mb-1"><strong>Razorpay order id:</strong> <code><?= htmlspecialchars($paidPayment['razorpay_order_id'] ?? '') ?></code></p>
                                <?php endif; ?>
                                <p class="mb-0"><strong>Paid at:</strong> <?= $paidPayment['paid_at'] ? htmlspecialchars($paidPayment['paid_at']) : '—' ?></p>
                            <?php else: ?>
                                <p class="text-muted mb-0">No successful membership payment captured yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">Linked book order (shop) — discount evidence</div>
                        <div class="card-body small">
                            <?php if ($linkedOrder): ?>
                                <p class="mb-1"><strong>linked_order_id</strong> <?= (int) $m['linked_order_id'] ?></p>
                                <p class="mb-1"><strong>Order #</strong> <?= htmlspecialchars($linkedOrder['order_number']) ?> (internal id <?= (int) $linkedOrder['id'] ?>)</p>
                                <p class="mb-1"><strong>Status:</strong> <?= htmlspecialchars($linkedOrder['status']) ?></p>
                                <p class="mb-1"><strong>Shop Razorpay payment id:</strong> <?= htmlspecialchars($linkedOrder['razorpay_payment_id'] ?? '—') ?></p>
                                <a href="<?= $admin_base ?>/shop/orders.php" class="btn btn-sm btn-link p-0">Open shop orders (search id <?= (int) $linkedOrder['id'] ?>)</a>
                            <?php else: ?>
                                <p class="text-muted mb-0">No linked shop order — standard fee or not linked on record.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">Payment rows (membership_payments)</div>
                        <div class="card-body p-0">
                            <?php if (empty($payments)): ?>
                                <p class="p-3 small text-muted mb-0">No payment rows.</p>
                            <?php else: ?>
                                <table class="table table-sm mb-0 small">
                                    <thead><tr><th>ID</th><th>Status</th><th>Amount</th><th>Gateway order / ref</th><th>Payment id / UTR</th><th>Paid at</th></tr></thead>
                                    <tbody>
                                    <?php foreach ($payments as $p): ?>
                                        <?php
                                        $pOff = strncmp((string) ($p['razorpay_order_id'] ?? ''), 'OFFLINE-', 8) === 0;
                                        ?>
                                        <tr>
                                            <td><?= (int) $p['id'] ?></td>
                                            <td><?= htmlspecialchars($p['payment_status']) ?><?= $pOff ? ' <span class="badge badge-secondary">offline</span>' : '' ?></td>
                                            <td>₹<?= number_format((float) $p['amount'], 2) ?></td>
                                            <td><small><?= htmlspecialchars($p['razorpay_order_id'] ?? '') ?></small></td>
                                            <td><small><?= htmlspecialchars($p['razorpay_payment_id'] ?? '—') ?></small></td>
                                            <td><?= $p['paid_at'] ? htmlspecialchars($p['paid_at']) : '—' ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">Internal remarks</div>
                        <div class="card-body">
                            <form method="post">
                                <?= $csrfHtml ?>
                                <textarea name="remarks" class="form-control small" rows="5"><?= htmlspecialchars($m['remarks'] ?? '') ?></textarea>
                                <button type="submit" name="save_remarks" value="1" class="btn btn-sm btn-primary mt-2">Save remarks</button>
                            </form>
                        </div>
                    </div>

                    <div class="card mb-3 border-warning" id="member-suspend">
                        <div class="card-header bg-light text-warning"><strong>Suspend / restore rights</strong></div>
                        <div class="card-body small">
                            <?php if (!$hasRightsSuspendedCol): ?>
                                <p class="text-muted mb-0">Run <code>membership/sql/membership_rights_suspended.sql</code> to enable this feature.</p>
                            <?php elseif (membership_rights_suspended($m)): ?>
                                <p class="mb-2">Member is <strong>suspended</strong>. Unsuspend to restore verify, portal, certificate access, renewals, and email audiences.</p>
                                <form method="post" onsubmit="return confirm('Restore full member rights?');">
                                    <?= $csrfHtml ?>
                                    <button type="submit" name="unsuspend_rights" value="1" class="btn btn-sm btn-success">Unsuspend</button>
                                </form>
                            <?php else: ?>
                                <p class="mb-2">Use when renewal is unpaid or you must pause all member-facing rights without deleting the row.</p>
                                <form method="post" onsubmit="return confirm('Suspend this member? They will lose verify-as-active, portal, certificate, renewal, and email bulletins/reminders.');">
                                    <?= $csrfHtml ?>
                                    <button type="submit" name="suspend_rights" value="1" class="btn btn-sm btn-warning">Suspend rights</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card mb-3 border-danger" id="danger-delete">
                        <div class="card-header bg-danger text-white"><strong>Permanent delete</strong></div>
                        <div class="card-body small">
                            <p class="mb-2">Deletes this membership and all related DB rows (payments, renewals, notification &amp; certificate logs — FK cascade). Sends a <strong>6-digit OTP</strong> to <strong><?= htmlspecialchars(membership_delete_otp_recipient_email()) ?></strong>; enter it below to confirm. Optional certificate file under <code>membership/uploads/certificates/</code> is removed when safe.</p>
                            <form method="post" class="mb-3">
                                <?= $csrfHtml ?>
                                <button type="submit" name="request_delete_otp" value="1" class="btn btn-sm btn-outline-danger">Send OTP to gatekeeper email</button>
                            </form>
                            <form method="post" onsubmit="return confirm('PERMANENT DELETE: this cannot be undone. Continue?');">
                                <?= $csrfHtml ?>
                                <div class="form-group mb-2">
                                    <label for="delete_otp">OTP from email</label>
                                    <input type="text" class="form-control form-control-sm" name="delete_otp" id="delete_otp" maxlength="8" pattern="[0-9]{6}" placeholder="6 digits" autocomplete="one-time-code">
                                </div>
                                <button type="submit" name="confirm_permanent_delete" value="1" class="btn btn-sm btn-danger">Delete membership permanently</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php if ($isLegacyMember && $legacyEmailEligible): ?>
<div class="modal fade" id="legacyEmailModal" tabindex="-1" role="dialog" aria-labelledby="legacyEmailModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="post" action="detail.php?id=<?= (int) $id ?>#legacy-email" enctype="multipart/form-data">
                <?= $csrfHtml ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="legacyEmailModalLabel">Send legacy membership email</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body small">
                    <p class="mb-3">The member receives membership details (legacy wording) with <strong>certificate</strong> and <strong>I.D. card</strong> attachments (same HTML/PDF pipeline as annual members). Enter validity dates in <code>YYYY-MM-DD</code> if they are missing or incorrect on file.</p>

                    <div class="form-group mb-3">
                        <label class="mb-1 font-weight-bold">Member photo (I.D. card)</label>
                        <?php if ($legacyHasPhotoForIdCard): ?>
                            <div class="alert alert-success small py-2 mb-2">A photo is already on file (member upload or matched student photo). Upload below to replace it before sending.</div>
                        <?php else: ?>
                            <div class="alert alert-warning small py-2 mb-2">No photo on file — upload a clear face photo (JPEG, PNG, or WebP, max 2 MB) so the I.D. card PDF includes the picture.</div>
                        <?php endif; ?>
                        <input type="file" class="form-control-file form-control-sm" name="legacy_member_photo" id="legacy_member_photo" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp">
                        <span class="form-text text-muted">Saved as <code>membership/uploads/photos/membership_<?= (int) $id ?>.*</code> (same as online members).</span>
                    </div>

                    <div class="form-group mb-2">
                        <label for="legacy_valid_from" class="mb-0 font-weight-bold">Valid from</label>
                        <input type="date" class="form-control form-control-sm" name="legacy_valid_from" id="legacy_valid_from" value="<?= htmlspecialchars($legacyFormFrom) ?>" required>
                    </div>
                    <div class="form-group mb-2">
                        <label for="legacy_valid_until" class="mb-0 font-weight-bold">Valid until</label>
                        <input type="date" class="form-control form-control-sm" name="legacy_valid_until" id="legacy_valid_until" value="<?= htmlspecialchars($legacyFormUntil) ?>" required>
                    </div>
                    <div class="form-group mb-2">
                        <label for="legacy_renewal_due" class="mb-0 font-weight-bold">Renewal due <span class="text-muted font-weight-normal">(optional)</span></label>
                        <input type="date" class="form-control form-control-sm" name="legacy_renewal_due" id="legacy_renewal_due" value="<?= htmlspecialchars($legacyFormRenewal) ?>">
                        <span class="form-text text-muted">Leave blank to use the same date as “Valid until”.</span>
                    </div>

                    <hr class="my-3">
                    <p class="font-weight-bold mb-2">Payment (for email receipt line)</p>
                    <?php if ($legacyHasPaidPaymentRow && $legacyResolvedPay): ?>
                        <div class="alert alert-light border py-2 mb-2">
                            Using existing paid row <strong>#<?= (int) $legacyResolvedPay['id'] ?></strong>:
                            ₹<?= htmlspecialchars(number_format((float) ($legacyResolvedPay['amount'] ?? 0), 2)) ?>
                            · paid <?= !empty($legacyResolvedPay['paid_at']) ? htmlspecialchars(substr((string) $legacyResolvedPay['paid_at'], 0, 10)) : '—' ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted mb-2">No <code>membership_payments</code> row was found. Enter the offline payment you received — a paid row is created (same as “Add offline member”), then the email is sent.</p>
                        <div class="form-group mb-2">
                            <label for="legacy_pay_amount" class="mb-0 font-weight-bold">Amount received (₹)</label>
                            <input type="text" class="form-control form-control-sm" name="legacy_pay_amount" id="legacy_pay_amount" value="<?= htmlspecialchars($legacyPayAmountDefault) ?>" placeholder="e.g. 500.00" inputmode="decimal" autocomplete="off" required>
                        </div>
                        <div class="form-group mb-2">
                            <label for="legacy_pay_date" class="mb-0 font-weight-bold">Payment received on</label>
                            <input type="date" class="form-control form-control-sm" name="legacy_pay_date" id="legacy_pay_date" value="<?= htmlspecialchars($legacyPayDateDefault) ?>" required>
                        </div>
                        <div class="form-group mb-2">
                            <label for="legacy_pay_method" class="mb-0 font-weight-bold">Mode</label>
                            <select class="form-control form-control-sm" name="legacy_pay_method" id="legacy_pay_method" required>
                                <option value="cash">Cash</option>
                                <option value="online">Online (UPI / bank / etc.)</option>
                            </select>
                        </div>
                        <div class="form-group mb-0" id="legacy_pay_utr_wrap">
                            <label for="legacy_pay_utr" class="mb-0 font-weight-bold">UTR / reference <span class="text-muted font-weight-normal" id="legacy_pay_utr_hint">(required for online)</span></label>
                            <input type="text" class="form-control form-control-sm" name="legacy_pay_utr" id="legacy_pay_utr" value="" placeholder="Bank / UPI reference" autocomplete="off">
                            <span class="form-text text-muted">Leave empty for cash.</span>
                        </div>
                    <?php endif; ?>

                    <div class="form-check mt-3 mb-0">
                        <input type="checkbox" class="form-check-input" name="legacy_persist_dates" id="legacy_persist_dates" value="1" checked>
                        <label class="form-check-label" for="legacy_persist_dates">Save these dates to the membership record before sending</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancel</button>
                    <button type="submit" name="send_legacy_certificate_email" value="1" class="btn btn-dark btn-sm">Send email</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.bundle.min.js"></script>
<script src="<?= $admin_base ?>/assets/admin.js"></script>
<?php if ($isLegacyMember && $legacyEmailEligible && (($_GET['legacy_modal'] ?? '') === '1')): ?>
<script>
$(function () { $('#legacyEmailModal').modal('show'); });
</script>
<?php endif; ?>
<?php if ($isLegacyMember && $legacyEmailEligible && !$legacyHasPaidPaymentRow): ?>
<script>
$(function () {
    function syncLegacyUtr() {
        var m = $('#legacy_pay_method').val();
        var $u = $('#legacy_pay_utr');
        if (m === 'online') {
            $u.prop('required', true);
            $('#legacy_pay_utr_hint').text('(required)');
        } else {
            $u.prop('required', false).val('');
            $('#legacy_pay_utr_hint').text('(cash — leave empty)');
        }
    }
    $('#legacy_pay_method').on('change', syncLegacyUtr);
    syncLegacyUtr();
});
</script>
<?php endif; ?>
</body>
</html>
