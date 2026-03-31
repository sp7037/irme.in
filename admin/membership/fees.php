<?php
/**
 * Admin: edit membership fee amounts + flat coupon config.
 */
session_start();
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header('location:../index.php');
    exit;
}
$activeMenu = 'membership';

include __DIR__ . '/../include/config.php';
require_once __DIR__ . '/includes/admin_membership_csrf.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_fee_config_helpers.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_coupon_helpers.php';

$admin_base = $isLocal ? '/irme.in/admin' : '/admin';

$msg = $_GET['msg'] ?? '';
$error = '';
$tableOk = $conn && membership_fee_config_table_exists($conn);
$couponTableOk = $conn && membership_coupon_table_exists($conn);
$row = $tableOk ? membership_fee_config_fetch_row($conn) : null;
$couponRow = $couponTableOk ? membership_coupon_fetch_active_row($conn) : null;

$displayRegular = $row ? $row['fee_regular_inr'] : membership_fee_regular_inr(null);
$displayBook = $row ? $row['fee_book_buyer_inr'] : membership_fee_book_buyer_inr(null);
$displayRenewal = $row ? $row['fee_renewal_inr'] : membership_fee_renewal_inr(null);
$updatedAt = $row['updated_at'] ?? null;

$displayCouponCode = $couponRow['coupon_code'] ?? '';
$displayCouponDiscount = $couponRow['flat_discount_inr'] ?? 0.0;
$displayCouponActive = !empty($couponRow['is_active']);
$displayCouponMaxUses = $couponRow['max_uses'] ?? null;
$displayCouponUsedCount = (int) ($couponRow['used_count'] ?? 0);
$couponUpdatedAt = $couponRow['updated_at'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn) {
    $token = $_POST['csrf_token'] ?? '';
    if (!admin_membership_csrf_validate($token)) {
        $error = 'Security check failed. Refresh the page and try again.';
    } elseif (!$tableOk) {
        $error = 'Table missing. Run membership/sql/membership_fee_config.sql in phpMyAdmin, then reload.';
    } else {
        $r = filter_var($_POST['fee_regular_inr'] ?? '', FILTER_VALIDATE_FLOAT);
        $b = filter_var($_POST['fee_book_buyer_inr'] ?? '', FILTER_VALIDATE_FLOAT);
        $n = filter_var($_POST['fee_renewal_inr'] ?? '', FILTER_VALIDATE_FLOAT);
        if ($r === false || $b === false || $n === false) {
            $error = 'Enter valid numbers for all three fees.';
        } else {
            $saveErr = membership_fee_config_save($conn, round((float) $r, 2), round((float) $b, 2), round((float) $n, 2));
            if ($saveErr !== null) {
                $error = $saveErr;
            } else {
                if ($couponTableOk) {
                    $couponCode = (string) ($_POST['coupon_code'] ?? '');
                    $couponFlat = filter_var($_POST['coupon_flat_discount_inr'] ?? '', FILTER_VALIDATE_FLOAT);
                    $couponMaxRaw = trim((string) ($_POST['coupon_max_uses'] ?? ''));
                    $couponMaxUses = ($couponMaxRaw === '' || !ctype_digit($couponMaxRaw)) ? null : (int) $couponMaxRaw;
                    $couponActive = !empty($_POST['coupon_is_active']);
                    if ($couponFlat === false) {
                        $error = 'Fee saved but coupon not saved: invalid coupon discount value.';
                    } else {
                        $couponErr = membership_coupon_save($conn, $couponCode, round((float) $couponFlat, 2), $couponActive, $couponMaxUses);
                        if ($couponErr !== null) {
                            $error = 'Fee saved but coupon not saved: ' . $couponErr;
                        }
                    }
                }
                if ($error === '') {
                    header('Location: fees.php?msg=saved');
                    exit;
                }
            }
        }
    }
    if ($error !== '') {
        $displayRegular = isset($_POST['fee_regular_inr']) ? (float) str_replace(',', '', (string) $_POST['fee_regular_inr']) : $displayRegular;
        $displayBook = isset($_POST['fee_book_buyer_inr']) ? (float) str_replace(',', '', (string) $_POST['fee_book_buyer_inr']) : $displayBook;
        $displayRenewal = isset($_POST['fee_renewal_inr']) ? (float) str_replace(',', '', (string) $_POST['fee_renewal_inr']) : $displayRenewal;
        $displayCouponCode = isset($_POST['coupon_code']) ? membership_coupon_normalize_code((string) $_POST['coupon_code']) : $displayCouponCode;
        $displayCouponDiscount = isset($_POST['coupon_flat_discount_inr']) ? (float) str_replace(',', '', (string) $_POST['coupon_flat_discount_inr']) : $displayCouponDiscount;
        $displayCouponActive = !empty($_POST['coupon_is_active']);
        $couponMaxRaw = trim((string) ($_POST['coupon_max_uses'] ?? ''));
        $displayCouponMaxUses = ($couponMaxRaw === '' || !ctype_digit($couponMaxRaw)) ? null : (int) $couponMaxRaw;
    }
}

$csrf = admin_membership_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Membership fees - IRME Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($admin_base) ?>/assets/admin.css">
</head>
<body>
<?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>

<div class="main-content">
    <header class="header-section">
        <div class="container-fluid d-flex justify-content-between align-items-center flex-wrap" style="gap:8px">
            <h5 class="mb-0">Membership fees</h5>
            <div>
                <a href="dashboard.php" class="btn btn-sm btn-outline-secondary">Summary</a>
                <a href="list.php" class="btn btn-sm btn-outline-secondary">Members</a>
            </div>
        </div>
    </header>
    <main class="dashboard-content">
        <div class="container-fluid" style="max-width:720px">
            <?php if ($msg === 'saved'): ?>
                <div class="alert alert-success">Fees saved. New applications and renewals will use these amounts on the next checkout.</div>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if (!$conn): ?>
                <div class="alert alert-warning">No database connection.</div>
            <?php elseif (!$tableOk): ?>
                <div class="alert alert-warning">
                    <strong>Table not found.</strong> Run <code>membership/sql/membership_fee_config.sql</code> on your database, then refresh this page.
                    Until then, the site uses defaults from code / environment variables.
                </div>
            <?php endif; ?>
            <?php if ($conn && !$couponTableOk): ?>
                <div class="alert alert-warning">
                    <strong>Coupon table not found.</strong> Run <code>membership/sql/membership_coupon_config.sql</code> to enable flat-discount coupons.
                </div>
            <?php endif; ?>

            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <p class="text-muted small mb-3">
                        These amounts drive <strong>new</strong> Razorpay orders only. Existing unpaid rows keep the amount already stored on the membership record until the applicant starts a fresh checkout.
                        Priority: <strong>this form (database)</strong> → server env vars → defaults in <code>membership_constants.php</code>.
                    </p>
                    <?php if ($tableOk && $updatedAt): ?>
                        <p class="small text-muted mb-3">Last updated: <?= htmlspecialchars($updatedAt) ?></p>
                    <?php endif; ?>
                    <?php if ($couponTableOk && $couponUpdatedAt): ?>
                        <p class="small text-muted mb-3">Coupon updated: <?= htmlspecialchars($couponUpdatedAt) ?></p>
                    <?php endif; ?>

                    <form method="post" action="fees.php">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

                        <div class="form-group">
                            <label for="fee_regular_inr">Standard annual fee (INR)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="fee_regular_inr" name="fee_regular_inr"
                                   value="<?= htmlspecialchars((string) $displayRegular) ?>" required>
                            <small class="form-text text-muted">For applicants who are not verified CMS ED book buyers.</small>
                        </div>

                        <div class="form-group">
                            <label for="fee_book_buyer_inr">Book buyer discounted fee (INR)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="fee_book_buyer_inr" name="fee_book_buyer_inr"
                                   value="<?= htmlspecialchars((string) $displayBook) ?>" required>
                            <small class="form-text text-muted">When a verified shop purchase is matched to the applicant.</small>
                        </div>

                        <div class="form-group">
                            <label for="fee_renewal_inr">Renewal fee (INR)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="fee_renewal_inr" name="fee_renewal_inr"
                                   value="<?= htmlspecialchars((string) $displayRenewal) ?>" required>
                            <small class="form-text text-muted">Charged for annual membership renewal.</small>
                        </div>

                        <hr>
                        <h6 class="text-primary">Flat discount coupon (regular fee only)</h6>
                        <div class="form-group">
                            <label for="coupon_code">Coupon code</label>
                            <input type="text" class="form-control" id="coupon_code" name="coupon_code" maxlength="40"
                                   value="<?= htmlspecialchars((string) $displayCouponCode) ?>" placeholder="e.g. IRME100">
                            <small class="form-text text-muted">Only A-Z, 0-9, underscore, dash. This coupon never applies to Book buyer discounted fee.</small>
                        </div>
                        <div class="form-group">
                            <label for="coupon_flat_discount_inr">Flat discount amount (INR)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="coupon_flat_discount_inr" name="coupon_flat_discount_inr"
                                   value="<?= htmlspecialchars((string) $displayCouponDiscount) ?>">
                        </div>
                        <div class="form-group">
                            <label for="coupon_max_uses">Max coupon users (optional)</label>
                            <input type="number" step="1" min="1" class="form-control" id="coupon_max_uses" name="coupon_max_uses"
                                   value="<?= $displayCouponMaxUses !== null ? htmlspecialchars((string) $displayCouponMaxUses) : '' ?>" placeholder="blank = unlimited">
                            <small class="form-text text-muted">Used count: <?= (int) $displayCouponUsedCount ?></small>
                        </div>
                        <div class="form-check mb-3">
                            <input type="checkbox" class="form-check-input" id="coupon_is_active" name="coupon_is_active" value="1" <?= $displayCouponActive ? 'checked' : '' ?>>
                            <label class="form-check-label" for="coupon_is_active">Enable coupon</label>
                        </div>

                        <button type="submit" class="btn btn-primary" <?= (!$conn || !$tableOk) ? 'disabled' : '' ?>>
                            <i class="fa fa-save mr-1"></i> Save fees
                        </button>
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
