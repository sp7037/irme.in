<?php
/**
 * Admin: register a paid annual member when payment was received outside Razorpay (cash, UPI, bank, etc.).
 */
session_start();
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header('location:../index.php');
    exit;
}
$activeMenu = 'membership';

include __DIR__ . '/../include/config.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_constants.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_application_helpers.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_number.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_dates.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_input_normalize.php';
require_once __DIR__ . '/includes/admin_membership_csrf.php';
require_once dirname(__DIR__, 2) . '/membership/includes/send_membership_emails.php';

$admin_base = $isLocal ? '/irme.in/admin' : '/admin';
$siteBase = $isLocal ? '/irme.in' : '';

$error = '';
$msg = '';
$csrf = admin_membership_csrf_token();

$defaults = [
    'full_name' => '',
    'father_name' => '',
    'email' => '',
    'mobile' => '',
    'address' => '',
    'state' => '',
    'district' => '',
    'pin_code' => '',
    'course_name' => MEMBERSHIP_DEFAULT_COURSE,
    'institute_name' => MEMBERSHIP_DEFAULT_INSTITUTE,
    'council_name' => MEMBERSHIP_DEFAULT_COUNCIL,
    'applicant_type' => 'student',
    'fee_type' => 'regular',
    'amount_payable' => '',
    'pay_method' => 'cash',
    'payment_received_date' => date('Y-m-d'),
    'payment_utr' => '',
    'remarks' => '',
    'send_email' => '1',
];

$form = $defaults;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_offline_member'])) {
    if (!admin_membership_csrf_validate($_POST['csrf_token'] ?? '')) {
        $error = 'Security check failed. Refresh and try again.';
    } else {
        foreach (array_keys($defaults) as $k) {
            if ($k === 'send_email') {
                $form[$k] = !empty($_POST['send_email']) ? '1' : '';
                continue;
            }
            $form[$k] = isset($_POST[$k]) ? trim((string) $_POST[$k]) : '';
        }

        $payMethod = strtolower($form['pay_method']) === 'online' ? 'online' : 'cash';
        $form['pay_method'] = $payMethod;

        $fullName = $form['full_name'];
        $fatherName = $form['father_name'];
        $email = membership_normalize_email($form['email']);
        $mobile = $form['mobile'];
        $address = $form['address'];
        $state = $form['state'];
        $district = $form['district'];
        $pinRaw = membership_normalize_pin($form['pin_code']);
        $courseName = $form['course_name'] !== '' ? $form['course_name'] : MEMBERSHIP_DEFAULT_COURSE;
        $instituteName = $form['institute_name'] !== '' ? $form['institute_name'] : MEMBERSHIP_DEFAULT_INSTITUTE;
        $councilName = $form['council_name'] !== '' ? $form['council_name'] : MEMBERSHIP_DEFAULT_COUNCIL;
        $applicantType = $form['applicant_type'];
        $feeType = $form['fee_type'] === 'discounted' ? 'discounted' : 'regular';
        $form['fee_type'] = $feeType;

        $amount = (float) str_replace(',', '', (string) $form['amount_payable']);
        $amount = max(0, min(9999999.99, $amount));

        $recvDate = $form['payment_received_date'];
        $utr = trim($form['payment_utr']);

        if ($fullName === '' || $email === '' || $mobile === '' || $address === '' || $state === '' || $district === '' || strlen($pinRaw) !== 6) {
            $error = 'Please fill name, email, mobile, full address, state, district, and a valid 6-digit PIN.';
        } elseif (!membership_is_valid_email($email)) {
            $error = 'Enter a valid email address.';
        } elseif (strlen(membership_normalize_mobile_digits($mobile)) < 10) {
            $error = 'Enter a valid mobile number (at least 10 digits).';
        } elseif (!membership_is_valid_pin($pinRaw)) {
            $error = 'PIN code must be exactly 6 digits.';
        } elseif (!in_array($applicantType, ['student', 'practitioner', 'other', 'book_buyer'], true)) {
            $error = 'Invalid applicant type.';
        } elseif ($amount <= 0) {
            $error = 'Enter a payment amount greater than zero.';
        } elseif ($recvDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $recvDate)) {
            $error = 'Choose a valid payment received date.';
        } elseif ($payMethod === 'online' && $utr === '') {
            $error = 'For online payments, enter the UTR or bank reference number.';
        } elseif ($payMethod === 'cash' && $utr !== '') {
            $error = 'For cash, leave UTR empty.';
        } elseif (membership_has_overlapping_active_paid($conn, $email, $mobile)) {
            $error = 'An active paid membership already exists for this email or mobile. Use the member list to review or edit.';
        } else {
            $paidAt = $recvDate . ' 12:00:00';
            $valid = membership_compute_validity_from_anchor($paidAt);
            $membershipNo = membership_allocate_unique_number($conn);
            if (!$membershipNo) {
                $error = 'Could not allocate a membership number. Try again.';
            }
        }

        if ($error === '') {
            $now = date('Y-m-d H:i:s');
            $termsVersion = MEMBERSHIP_TERMS_VERSION_ACTIVE;
            $adminId = (int) ($_SESSION['aid'] ?? 0);
            $adminBlock = "[Admin offline payment recorded {$now}]\n"
                . "- Admin user id: {$adminId}\n"
                . '- Method: ' . ($payMethod === 'cash' ? 'Cash' : 'Online (UPI / bank transfer)') . "\n"
                . '- Amount received: ₹' . number_format($amount, 2, '.', '') . "\n"
                . "- Payment date: {$recvDate}\n"
                . ($payMethod === 'online' ? "- UTR / reference: {$utr}\n" : '')
                . "- Declarations and terms accepted on file by admin entry.\n";
            $userRemarks = trim($form['remarks']);
            $remarks = $adminBlock . ($userRemarks !== '' ? "\n[Admin remarks]\n" . $userRemarks : '');

            $fatherSql = $fatherName === '' ? 'NULL' : "'" . mysqli_real_escape_string($conn, $fatherName) . "'";
            $districtSql = $district === '' ? 'NULL' : "'" . mysqli_real_escape_string($conn, $district) . "'";

            $fn = mysqli_real_escape_string($conn, $fullName);
            $em = mysqli_real_escape_string($conn, $email);
            $mob = mysqli_real_escape_string($conn, $mobile);
            $addr = mysqli_real_escape_string($conn, $address);
            $st = mysqli_real_escape_string($conn, $state);
            $pin = mysqli_real_escape_string($conn, $pinRaw);
            $cn = mysqli_real_escape_string($conn, $courseName);
            $ins = mysqli_real_escape_string($conn, $instituteName);
            $cou = mysqli_real_escape_string($conn, $councilName);
            $at = mysqli_real_escape_string($conn, $applicantType);
            $ft = mysqli_real_escape_string($conn, $feeType);
            $remEsc = mysqli_real_escape_string($conn, $remarks);
            $mn = mysqli_real_escape_string($conn, $membershipNo);
            $tv = mysqli_real_escape_string($conn, $termsVersion);
            $amtStr = mysqli_real_escape_string($conn, number_format($amount, 2, '.', ''));
            $vf = mysqli_real_escape_string($conn, $valid['valid_from']);
            $vu = mysqli_real_escape_string($conn, $valid['valid_until']);
            $rd = mysqli_real_escape_string($conn, $valid['renewal_due']);
            $issuedEsc = mysqli_real_escape_string($conn, $paidAt);

            $sqlIns = "INSERT INTO memberships (
                membership_no, full_name, father_name, mobile, email, address, state, district, pin_code,
                course_name, institute_name, council_name, applicant_type, linked_order_id,
                fee_type, amount_payable, payment_status, application_status, membership_status,
                terms_version, terms_accepted_at, disclaimer_acknowledged, remarks,
                issued_at, valid_from, valid_until, renewal_due_date
            ) VALUES (
                '$mn', '$fn', $fatherSql, '$mob', '$em', '$addr', '$st', $districtSql, '$pin',
                '$cn', '$ins', '$cou', '$at', NULL,
                '$ft', '$amtStr', 'paid', 'approved', 'active',
                '$tv', '$now', 1, '$remEsc',
                '$issuedEsc', '$vf', '$vu', '$rd'
            )";

            mysqli_begin_transaction($conn);
            $ok = mysqli_query($conn, $sqlIns);
            $membershipId = $ok ? (int) mysqli_insert_id($conn) : 0;
            if (!$ok || $membershipId <= 0) {
                mysqli_rollback($conn);
                $error = 'Could not save membership: ' . htmlspecialchars(mysqli_error($conn));
            } else {
                $offId = 'OFFLINE-' . strtoupper(bin2hex(random_bytes(8)));
                $offId = substr($offId, 0, 40);
                $offEsc = mysqli_real_escape_string($conn, $offId);
                $rzPaySql = ($payMethod === 'online')
                    ? "'" . mysqli_real_escape_string($conn, $utr) . "'"
                    : 'NULL';
                $rawJson = json_encode([
                    'source' => 'admin_offline',
                    'method' => $payMethod,
                    'utr' => $payMethod === 'online' ? $utr : null,
                    'received_on' => $recvDate,
                    'admin_aid' => $adminId,
                ], JSON_UNESCAPED_UNICODE);
                $rawEsc = mysqli_real_escape_string($conn, $rawJson);
                $paidEsc = mysqli_real_escape_string($conn, $paidAt);

                $sqlPay = "INSERT INTO membership_payments (
                    membership_id, razorpay_order_id, amount, currency, payment_status,
                    razorpay_payment_id, paid_at, raw_response_json, updated_at
                ) VALUES (
                    $membershipId, '$offEsc', '$amtStr', 'INR', 'paid',
                    $rzPaySql, '$paidEsc', '$rawEsc', NOW()
                )";
                if (!mysqli_query($conn, $sqlPay)) {
                    mysqli_rollback($conn);
                    $error = 'Could not save payment row: ' . htmlspecialchars(mysqli_error($conn));
                } else {
                    $payId = (int) mysqli_insert_id($conn);
                    if ($payId <= 0) {
                        mysqli_rollback($conn);
                        $error = 'Payment row could not be created.';
                    } elseif (!mysqli_query($conn, "UPDATE memberships SET last_payment_id=$payId, updated_at=NOW() WHERE id=$membershipId LIMIT 1")) {
                        mysqli_rollback($conn);
                        $error = 'Could not link payment to membership: ' . htmlspecialchars(mysqli_error($conn));
                    } else {
                        mysqli_commit($conn);

                        $ch = dirname(__DIR__, 2) . '/membership/includes/certificate_helpers.php';
                        if (is_file($ch)) {
                            require_once $ch;
                        }
                        if (function_exists('membership_certificate_assign_if_empty')) {
                            try {
                                membership_certificate_assign_if_empty($conn, $membershipId);
                            } catch (Throwable $e) {
                                error_log('add_offline_member certificate: ' . $e->getMessage());
                            }
                        }

                        if (!empty($form['send_email'])) {
                            $m2 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE id=$membershipId LIMIT 1"));
                            $p2 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM membership_payments WHERE id=$payId LIMIT 1"));
                            if ($m2 && $p2) {
                                $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                                    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
                                $scheme = $https ? 'https' : 'http';
                                $host = preg_replace('/:\d+$/', '', strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost')));
                                $verifyUrl = $scheme . '://' . $host . $siteBase . '/membership/verify.php';
                                try {
                                    membership_mail_admin_success($m2, $p2);
                                    membership_mail_applicant_success($m2, $p2, $verifyUrl, $conn);
                                } catch (Throwable $e) {
                                    error_log('add_offline_member email: ' . $e->getMessage());
                                }
                            }
                        }

                        header('Location: detail.php?id=' . $membershipId . '&msg=' . rawurlencode('Member created and marked paid (offline payment).'));
                        exit;
                    }
                }
            }
        }
    }
}

$pageTitle = 'Add member (offline payment)';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?= htmlspecialchars($pageTitle) ?> - IRME Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars($admin_base) ?>/assets/admin.css">
</head>
<body>
<?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>

<div class="main-content">
    <header class="header-section">
        <div class="container-fluid d-flex justify-content-between align-items-center flex-wrap" style="gap:8px">
            <h5 class="mb-0"><?= htmlspecialchars($pageTitle) ?></h5>
            <div>
                <a href="list.php" class="btn btn-sm btn-outline-secondary">Member list</a>
                <a href="dashboard.php" class="btn btn-sm btn-outline-secondary">Summary</a>
            </div>
        </div>
    </header>
    <main class="dashboard-content">
        <div class="container-fluid" style="max-width:920px;">
            <p class="text-muted small">Use this when the member already paid outside the website (cash, UPI, bank transfer, etc.). A paid membership row and payment record are created; no Razorpay checkout is used.</p>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <form method="post" class="card shadow-sm mb-4">
                <div class="card-body">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <h6 class="text-muted mb-3">Member details</h6>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Full name <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control form-control-sm" required value="<?= htmlspecialchars($form['full_name']) ?>">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Father’s name</label>
                            <input type="text" name="father_name" class="form-control form-control-sm" value="<?= htmlspecialchars($form['father_name']) ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control form-control-sm" required value="<?= htmlspecialchars($form['email']) ?>">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Mobile <span class="text-danger">*</span></label>
                            <input type="text" name="mobile" class="form-control form-control-sm" required value="<?= htmlspecialchars($form['mobile']) ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>PIN code <span class="text-danger">*</span></label>
                            <input type="text" name="pin_code" class="form-control form-control-sm" maxlength="6" pattern="[0-9]{6}" required value="<?= htmlspecialchars($form['pin_code']) ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label>State <span class="text-danger">*</span></label>
                            <input type="text" name="state" class="form-control form-control-sm" required value="<?= htmlspecialchars($form['state']) ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label>City / district <span class="text-danger">*</span></label>
                            <input type="text" name="district" class="form-control form-control-sm" required value="<?= htmlspecialchars($form['district']) ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Street / area / landmark <span class="text-danger">*</span></label>
                        <textarea name="address" class="form-control form-control-sm" rows="2" required><?= htmlspecialchars($form['address']) ?></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>Course name</label>
                            <input type="text" name="course_name" class="form-control form-control-sm" value="<?= htmlspecialchars($form['course_name']) ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label>Institute name</label>
                            <input type="text" name="institute_name" class="form-control form-control-sm" value="<?= htmlspecialchars($form['institute_name']) ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label>Council name</label>
                            <input type="text" name="council_name" class="form-control form-control-sm" value="<?= htmlspecialchars($form['council_name']) ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Applicant type</label>
                            <select name="applicant_type" class="form-control form-control-sm">
                                <?php
                                $opts = [
                                    'student' => 'Student',
                                    'practitioner' => 'Practitioner',
                                    'other' => 'Other',
                                    'book_buyer' => 'Book buyer',
                                ];
                                foreach ($opts as $v => $label):
                                ?>
                                    <option value="<?= htmlspecialchars($v) ?>" <?= $form['applicant_type'] === $v ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Fee tier</label>
                            <select name="fee_type" class="form-control form-control-sm">
                                <option value="regular" <?= $form['fee_type'] === 'regular' ? 'selected' : '' ?>>Regular</option>
                                <option value="discounted" <?= $form['fee_type'] === 'discounted' ? 'selected' : '' ?>>Discounted (book buyer rate)</option>
                            </select>
                            <small class="text-muted">Does not auto-verify shop orders — only for your records.</small>
                        </div>
                    </div>

                    <hr>
                    <h6 class="text-muted mb-3">Payment received (offline)</h6>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>Amount received (₹) <span class="text-danger">*</span></label>
                            <input type="number" name="amount_payable" class="form-control form-control-sm" step="0.01" min="0.01" required value="<?= htmlspecialchars($form['amount_payable']) ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label>Payment method <span class="text-danger">*</span></label>
                            <select name="pay_method" id="pay_method" class="form-control form-control-sm">
                                <option value="cash" <?= $form['pay_method'] === 'cash' ? 'selected' : '' ?>>Cash</option>
                                <option value="online" <?= $form['pay_method'] === 'online' ? 'selected' : '' ?>>Online (UPI / bank transfer)</option>
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Date payment received <span class="text-danger">*</span></label>
                            <input type="date" name="payment_received_date" class="form-control form-control-sm" required value="<?= htmlspecialchars($form['payment_received_date']) ?>">
                        </div>
                    </div>
                    <div class="form-group" id="utr_wrap">
                        <label>UTR / reference no. <span class="text-danger utr-req" style="display:none">*</span></label>
                        <input type="text" name="payment_utr" id="payment_utr" class="form-control form-control-sm" value="<?= htmlspecialchars($form['payment_utr']) ?>" placeholder="Required for online payments">
                        <small class="text-muted">Required when payment method is online. Leave empty for cash.</small>
                    </div>
                    <div class="form-group mb-0">
                        <label>Internal remarks (optional)</label>
                        <textarea name="remarks" class="form-control form-control-sm" rows="2"><?= htmlspecialchars($form['remarks']) ?></textarea>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" name="send_email" id="send_email" class="form-check-input" value="1" <?= $form['send_email'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="send_email">Send membership confirmation emails (applicant + admin)</label>
                    </div>
                    <button type="submit" name="create_offline_member" value="1" class="btn btn-primary">Create paid member</button>
                </div>
            </form>
        </div>
    </main>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.bundle.min.js"></script>
<script src="<?= htmlspecialchars($admin_base) ?>/assets/admin.js"></script>
<script>
(function() {
    var sel = document.getElementById('pay_method');
    var utr = document.getElementById('payment_utr');
    var req = document.querySelector('.utr-req');
    function sync() {
        var online = sel && sel.value === 'online';
        if (utr) {
            utr.required = !!online;
            if (!online) utr.value = '';
        }
        if (req) req.style.display = online ? 'inline' : 'none';
    }
    if (sel) sel.addEventListener('change', sync);
    sync();
})();
</script>
</body>
</html>
