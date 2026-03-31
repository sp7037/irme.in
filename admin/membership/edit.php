<?php
/**
 * Admin: edit full membership row (including dates and statuses). Does not create Razorpay orders.
 */
session_start();
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header('location:../index.php');
    exit;
}
$activeMenu = 'membership';

include __DIR__ . '/../include/config.php';
require_once __DIR__ . '/includes/admin_membership_csrf.php';

$admin_base = $isLocal ? '/irme.in/admin' : '/admin';

$id = (int) ($_GET['id'] ?? $_POST['membership_id'] ?? 0);
$error = '';
$msg = '';

$applicantTypes = ['book_buyer', 'non_book_buyer', 'student', 'legacy_student', 'practitioner', 'other'];
$feeTypes = ['regular', 'discounted'];
$payStatuses = ['unpaid', 'pending', 'authorized', 'paid', 'failed', 'refunded'];
$appStatuses = ['draft', 'submitted', 'under_review', 'approved', 'rejected'];
$memStatuses = ['pending', 'active', 'expired', 'cancelled'];
$planTypes = ['annual', 'legacy_5_year'];
$certificateModes = ['instant', 'on_renewal'];

if (!$conn || $id <= 0) {
    header('Location: list.php');
    exit;
}

$tbl = mysqli_query($conn, "SHOW TABLES LIKE 'memberships'");
if (!$tbl || mysqli_num_rows($tbl) === 0) {
    header('Location: list.php');
    exit;
}

$m = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE id=$id LIMIT 1"));
if (!$m) {
    header('Location: list.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_member'])) {
    if (!admin_membership_csrf_validate($_POST['csrf_token'] ?? '')) {
        $error = 'Security check failed. Refresh and try again.';
    } else {
        $newNo = trim((string) ($_POST['membership_no'] ?? ''));
        if ($newNo === '') {
            $error = 'Membership number is required.';
        } else {
            $escNo = mysqli_real_escape_string($conn, $newNo);
            $dup = mysqli_query($conn, "SELECT id FROM memberships WHERE membership_no='$escNo' AND id<>$id LIMIT 1");
            if ($dup && mysqli_fetch_row($dup)) {
                $error = 'That membership number is already used by another record.';
            }
        }
        $at = $_POST['applicant_type'] ?? '';
        $ft = $_POST['fee_type'] ?? '';
        $ps = $_POST['payment_status'] ?? '';
        $as = $_POST['application_status'] ?? '';
        $ms = $_POST['membership_status'] ?? '';
        if ($error === '') {
            if (!in_array($at, $applicantTypes, true) || !in_array($ft, $feeTypes, true) || !in_array($ps, $payStatuses, true)
                || !in_array($as, $appStatuses, true) || !in_array($ms, $memStatuses, true)) {
                $error = 'Invalid status or type selection.';
            }
        }
        if ($error === '') {
            $fn = mysqli_real_escape_string($conn, trim((string) ($_POST['full_name'] ?? '')));
            $father = trim((string) ($_POST['father_name'] ?? ''));
            $fatherSql = $father === '' ? 'NULL' : "'" . mysqli_real_escape_string($conn, $father) . "'";
            $mob = mysqli_real_escape_string($conn, trim((string) ($_POST['mobile'] ?? '')));
            $em = mysqli_real_escape_string($conn, strtolower(trim((string) ($_POST['email'] ?? ''))));
            $addr = mysqli_real_escape_string($conn, trim((string) ($_POST['address'] ?? '')));
            $st = mysqli_real_escape_string($conn, trim((string) ($_POST['state'] ?? '')));
            $dist = trim((string) ($_POST['district'] ?? ''));
            $distSql = $dist === '' ? 'NULL' : "'" . mysqli_real_escape_string($conn, $dist) . "'";
            $pin = mysqli_real_escape_string($conn, trim((string) ($_POST['pin_code'] ?? '')));
            $cn = mysqli_real_escape_string($conn, trim((string) ($_POST['course_name'] ?? '')));
            $ins = mysqli_real_escape_string($conn, trim((string) ($_POST['institute_name'] ?? '')));
            $cou = mysqli_real_escape_string($conn, trim((string) ($_POST['council_name'] ?? '')));
            $amt = (float) str_replace(',', '', (string) ($_POST['amount_payable'] ?? '0'));
            $amt = max(0, min(9999999.99, $amt));
            $amtStr = mysqli_real_escape_string($conn, number_format($amt, 2, '.', ''));
            $loid = trim((string) ($_POST['linked_order_id'] ?? ''));
            $loidSql = ($loid === '' || !ctype_digit($loid)) ? 'NULL' : (int) $loid;
            $tv = mysqli_real_escape_string($conn, trim((string) ($_POST['terms_version'] ?? '')));
            $ta = trim((string) ($_POST['terms_accepted_at'] ?? ''));
            $taSql = $ta === '' ? 'NULL' : "'" . mysqli_real_escape_string($conn, $ta) . "'";
            $disc = !empty($_POST['disclaimer_acknowledged']) ? 1 : 0;
            $cp = trim((string) ($_POST['certificate_path'] ?? ''));
            $cpSql = $cp === '' ? 'NULL' : "'" . mysqli_real_escape_string($conn, $cp) . "'";
            $lp = trim((string) ($_POST['last_payment_id'] ?? ''));
            $lpSql = ($lp === '' || !ctype_digit($lp)) ? 'NULL' : (int) $lp;
            $rem = mysqli_real_escape_string($conn, (string) ($_POST['remarks'] ?? ''));
            $vf = trim((string) ($_POST['valid_from'] ?? ''));
            $vu = trim((string) ($_POST['valid_until'] ?? ''));
            $rd = trim((string) ($_POST['renewal_due_date'] ?? ''));
            $ia = trim((string) ($_POST['issued_at'] ?? ''));
            $vfSql = $vf === '' ? 'NULL' : "'" . mysqli_real_escape_string($conn, $vf) . "'";
            $vuSql = $vu === '' ? 'NULL' : "'" . mysqli_real_escape_string($conn, $vu) . "'";
            $rdSql = $rd === '' ? 'NULL' : "'" . mysqli_real_escape_string($conn, $rd) . "'";
            $iaSql = $ia === '' ? 'NULL' : "'" . mysqli_real_escape_string($conn, $ia) . "'";
            $atEsc = mysqli_real_escape_string($conn, $at);
            $ftEsc = mysqli_real_escape_string($conn, $ft);
            $psEsc = mysqli_real_escape_string($conn, $ps);
            $asEsc = mysqli_real_escape_string($conn, $as);
            $msEsc = mysqli_real_escape_string($conn, $ms);
            $plan = $_POST['membership_plan'] ?? 'annual';
            if (!in_array($plan, $planTypes, true)) {
                $plan = 'annual';
            }
            $planEsc = mysqli_real_escape_string($conn, $plan);
            $bulletin = !empty($_POST['bulletin_opt_in']) ? 1 : 0;
            $certMode = $_POST['certificate_issue_mode'] ?? 'instant';
            if (!in_array($certMode, $certificateModes, true)) {
                $certMode = 'instant';
            }
            $certModeEsc = mysqli_real_escape_string($conn, $certMode);
            $legacySource = trim((string) ($_POST['legacy_source'] ?? ''));
            $legacySourceSql = $legacySource === '' ? 'NULL' : "'" . mysqli_real_escape_string($conn, $legacySource) . "'";
            $legacySid = trim((string) ($_POST['legacy_student_id'] ?? ''));
            $legacySidSql = ($legacySid === '' || !ctype_digit($legacySid)) ? 'NULL' : (int) $legacySid;
            $rs = !empty($_POST['rights_suspended']) ? 1 : 0;
            $hasRs = mysqli_query($conn, "SHOW COLUMNS FROM memberships LIKE 'rights_suspended'");
            $rsFrag = ($hasRs && mysqli_num_rows($hasRs) > 0) ? ", rights_suspended=$rs" : '';

            if ($fn === '' || $mob === '' || $em === '' || $addr === '' || $st === '' || $pin === '' || $cn === '' || $ins === '' || $cou === '') {
                $error = 'Fill required fields (name, mobile, email, address, state, PIN, course, institute, council).';
            } else {
                $sql = "UPDATE memberships SET
                    membership_no='$escNo', full_name='$fn', father_name=$fatherSql, mobile='$mob', email='$em',
                    address='$addr', state='$st', district=$distSql, pin_code='$pin',
                    course_name='$cn', institute_name='$ins', council_name='$cou',
                    applicant_type='$atEsc', linked_order_id=$loidSql, fee_type='$ftEsc', amount_payable='$amtStr',
                    payment_status='$psEsc', application_status='$asEsc', membership_status='$msEsc',
                    issued_at=$iaSql, valid_from=$vfSql, valid_until=$vuSql, renewal_due_date=$rdSql,
                    membership_plan='$planEsc', bulletin_opt_in=$bulletin, certificate_issue_mode='$certModeEsc',
                    legacy_source=$legacySourceSql, legacy_student_id=$legacySidSql,
                    terms_version='$tv', terms_accepted_at=$taSql, disclaimer_acknowledged=$disc,
                    certificate_path=$cpSql, last_payment_id=$lpSql, remarks='$rem', updated_at=NOW()
                    $rsFrag
                    WHERE id=$id LIMIT 1";
                if (mysqli_query($conn, $sql)) {
                    header('Location: detail.php?id=' . $id . '&msg=' . rawurlencode('Membership record saved.'));
                    exit;
                }
                $error = 'Save failed: ' . mysqli_error($conn);
            }
        }
    }
    if ($error !== '') {
        $m = array_merge($m, $_POST);
        $m['id'] = $id;
    }
}

$csrf = admin_membership_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Edit membership #<?= (int) $id ?> - IRME Admin</title>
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
            <h5 class="mb-0">Edit membership</h5>
            <div>
                <a href="detail.php?id=<?= (int) $id ?>" class="btn btn-sm btn-outline-secondary">Detail</a>
                <a href="list.php" class="btn btn-sm btn-outline-secondary">List</a>
            </div>
        </div>
    </header>
    <main class="dashboard-content">
        <div class="container-fluid" style="max-width:960px">
            <?php if ($error !== ''): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <p class="text-muted small">Changes apply directly to the database. Use care with membership number uniqueness and payment-related fields.</p>

            <form method="post" class="card card-body shadow-sm">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="membership_id" value="<?= (int) $id ?>">
                <input type="hidden" name="save_member" value="1">

                <h6 class="text-primary">Identity &amp; contact</h6>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Membership no. *</label>
                        <input class="form-control" name="membership_no" required maxlength="40" value="<?= htmlspecialchars($m['membership_no'] ?? '') ?>">
                    </div>
                    <div class="form-group col-md-6">
                        <label>Applicant type *</label>
                        <select class="form-control" name="applicant_type" required>
                            <?php foreach ($applicantTypes as $t): ?>
                                <option value="<?= htmlspecialchars($t) ?>" <?= (($m['applicant_type'] ?? '') === $t) ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Membership plan *</label>
                        <select class="form-control" name="membership_plan" required>
                            <?php foreach ($planTypes as $t): ?>
                                <option value="<?= htmlspecialchars($t) ?>" <?= (($m['membership_plan'] ?? 'annual') === $t) ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label>Certificate issue mode *</label>
                        <select class="form-control" name="certificate_issue_mode" required>
                            <?php foreach ($certificateModes as $t): ?>
                                <option value="<?= htmlspecialchars($t) ?>" <?= (($m['certificate_issue_mode'] ?? 'instant') === $t) ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label>Legacy source</label>
                        <input class="form-control" name="legacy_source" maxlength="50" value="<?= htmlspecialchars((string) ($m['legacy_source'] ?? '')) ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Legacy student id</label>
                        <input class="form-control" name="legacy_student_id" value="<?= htmlspecialchars((string) ($m['legacy_student_id'] ?? '')) ?>">
                    </div>
                    <div class="form-group col-md-8 d-flex align-items-center">
                        <div class="form-check mt-4">
                            <input type="checkbox" class="form-check-input" name="bulletin_opt_in" value="1" id="bulletin_opt_in" <?= !isset($m['bulletin_opt_in']) || !empty($m['bulletin_opt_in']) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="bulletin_opt_in">Bulletin / updates opted in</label>
                        </div>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Full name *</label>
                        <input class="form-control" name="full_name" required maxlength="200" value="<?= htmlspecialchars($m['full_name'] ?? '') ?>">
                    </div>
                    <div class="form-group col-md-6">
                        <label>Father’s name</label>
                        <input class="form-control" name="father_name" maxlength="200" value="<?= htmlspecialchars($m['father_name'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Mobile *</label>
                        <input class="form-control" name="mobile" required maxlength="20" value="<?= htmlspecialchars($m['mobile'] ?? '') ?>">
                    </div>
                    <div class="form-group col-md-8">
                        <label>Email *</label>
                        <input class="form-control" type="email" name="email" required maxlength="190" value="<?= htmlspecialchars($m['email'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Address *</label>
                    <textarea class="form-control" name="address" required rows="2"><?= htmlspecialchars($m['address'] ?? '') ?></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>State *</label>
                        <input class="form-control" name="state" required maxlength="100" value="<?= htmlspecialchars($m['state'] ?? '') ?>">
                    </div>
                    <div class="form-group col-md-4">
                        <label>District</label>
                        <input class="form-control" name="district" maxlength="100" value="<?= htmlspecialchars($m['district'] ?? '') ?>">
                    </div>
                    <div class="form-group col-md-4">
                        <label>PIN *</label>
                        <input class="form-control" name="pin_code" required maxlength="10" value="<?= htmlspecialchars($m['pin_code'] ?? '') ?>">
                    </div>
                </div>

                <hr>
                <h6 class="text-primary">Course / council</h6>
                <div class="form-group">
                    <label>Course name *</label>
                    <input class="form-control" name="course_name" required maxlength="200" value="<?= htmlspecialchars($m['course_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Institute *</label>
                    <input class="form-control" name="institute_name" required maxlength="255" value="<?= htmlspecialchars($m['institute_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Council *</label>
                    <input class="form-control" name="council_name" required maxlength="255" value="<?= htmlspecialchars($m['council_name'] ?? '') ?>">
                </div>

                <hr>
                <h6 class="text-primary">Fees &amp; workflow</h6>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Fee type *</label>
                        <select class="form-control" name="fee_type" required>
                            <?php foreach ($feeTypes as $t): ?>
                                <option value="<?= htmlspecialchars($t) ?>" <?= (($m['fee_type'] ?? '') === $t) ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label>Amount payable (INR) *</label>
                        <input class="form-control" type="number" step="0.01" name="amount_payable" required value="<?= htmlspecialchars((string) ($m['amount_payable'] ?? '0')) ?>">
                    </div>
                    <div class="form-group col-md-4">
                        <label>Linked shop order id</label>
                        <input class="form-control" name="linked_order_id" placeholder="blank = none" value="<?= htmlspecialchars((string) ($m['linked_order_id'] ?? '')) ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Payment status *</label>
                        <select class="form-control" name="payment_status" required>
                            <?php foreach ($payStatuses as $t): ?>
                                <option value="<?= htmlspecialchars($t) ?>" <?= (($m['payment_status'] ?? '') === $t) ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label>Application status *</label>
                        <select class="form-control" name="application_status" required>
                            <?php foreach ($appStatuses as $t): ?>
                                <option value="<?= htmlspecialchars($t) ?>" <?= (($m['application_status'] ?? '') === $t) ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label>Membership status *</label>
                        <select class="form-control" name="membership_status" required>
                            <?php foreach ($memStatuses as $t): ?>
                                <option value="<?= htmlspecialchars($t) ?>" <?= (($m['membership_status'] ?? '') === $t) ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <?php
                $hasCol = mysqli_query($conn, "SHOW COLUMNS FROM memberships LIKE 'rights_suspended'");
                if ($hasCol && mysqli_num_rows($hasCol) > 0):
                ?>
                <div class="form-group form-check">
                    <input type="checkbox" class="form-check-input" name="rights_suspended" value="1" id="rs" <?= !empty($m['rights_suspended']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="rs"><strong>Rights suspended</strong> — blocks verify-as-active, certificate, portal, renewals, bulletins &amp; reminders</label>
                </div>
                <?php endif; ?>

                <hr>
                <h6 class="text-primary">Dates &amp; certificate</h6>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Issued at (datetime, optional)</label>
                        <input class="form-control" name="issued_at" placeholder="YYYY-MM-DD HH:MM:SS" value="<?= htmlspecialchars(trim((string) ($m['issued_at'] ?? ''))) ?>">
                    </div>
                    <div class="form-group col-md-4">
                        <label>Valid from</label>
                        <input class="form-control" name="valid_from" type="date" value="<?= !empty($m['valid_from']) ? htmlspecialchars(substr($m['valid_from'], 0, 10)) : '' ?>">
                    </div>
                    <div class="form-group col-md-4">
                        <label>Valid until</label>
                        <input class="form-control" name="valid_until" type="date" value="<?= !empty($m['valid_until']) ? htmlspecialchars(substr($m['valid_until'], 0, 10)) : '' ?>">
                    </div>
                </div>
                <div class="form-group col-md-6 pl-0">
                    <label>Renewal due date</label>
                    <input class="form-control" name="renewal_due_date" type="date" value="<?= !empty($m['renewal_due_date']) ? htmlspecialchars(substr($m['renewal_due_date'], 0, 10)) : '' ?>">
                </div>
                <div class="form-group">
                    <label>Certificate path (relative, optional)</label>
                    <input class="form-control" name="certificate_path" maxlength="500" value="<?= htmlspecialchars($m['certificate_path'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Last payment row id (membership_payments.id)</label>
                    <input class="form-control" name="last_payment_id" value="<?= htmlspecialchars((string) ($m['last_payment_id'] ?? '')) ?>">
                </div>

                <hr>
                <h6 class="text-primary">Consent &amp; remarks</h6>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Terms version</label>
                        <input class="form-control" name="terms_version" maxlength="32" value="<?= htmlspecialchars($m['terms_version'] ?? '') ?>">
                    </div>
                    <div class="form-group col-md-6">
                        <label>Terms accepted at</label>
                        <input class="form-control" name="terms_accepted_at" placeholder="YYYY-MM-DD HH:MM:SS" value="<?= htmlspecialchars(trim((string) ($m['terms_accepted_at'] ?? ''))) ?>">
                    </div>
                </div>
                <div class="form-group form-check">
                    <input type="checkbox" class="form-check-input" name="disclaimer_acknowledged" value="1" id="da" <?= !empty($m['disclaimer_acknowledged']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="da">Disclaimer acknowledged</label>
                </div>
                <div class="form-group">
                    <label>Remarks / audit log</label>
                    <textarea class="form-control" name="remarks" rows="5"><?= htmlspecialchars($m['remarks'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary"><i class="fa fa-save mr-1"></i> Save changes</button>
            </form>
        </div>
    </main>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.bundle.min.js"></script>
<script src="<?= htmlspecialchars($admin_base) ?>/assets/admin.js"></script>
</body>
</html>
