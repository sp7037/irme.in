<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);

require __DIR__ . '/include/config.php';
require_once __DIR__ . '/include/student_application.php';
require_once __DIR__ . '/include/student_payment_resume.php';
require_once __DIR__ . '/include/student_form_guard.php';

try {
    irme_student_application_ensure_schema($conn);
} catch (Throwable $e) {
    error_log('[students.php] schema check failed: ' . $e->getMessage());
}

$pageTitle = 'Student Registration | IRME Institute';
$formMessage = '';
$formMessageType = '';

$flash = irme_student_take_flash();
if ($flash) {
    $formMessage = (string) ($flash['message'] ?? '');
    $formMessageType = (string) ($flash['type'] ?? 'info');
}

if (isset($_GET['err'])) {
    $errMap = [
        'invalid_pay' => 'Could not open the payment page. Your application may be saved — check your email or contact ' . IRME_STUDENT_CONTACT_EMAIL . '.',
        'closed' => 'This application is no longer open for payment.',
        'db' => 'Database is temporarily unavailable. Please try again in a few minutes.',
    ];
    $errKey = (string) $_GET['err'];
    if (isset($errMap[$errKey])) {
        $formMessage = $errMap[$errKey];
        $formMessageType = 'error';
    }
}

$siteRoot = __DIR__;
$registrationCourses = ($conn instanceof mysqli) ? irme_student_registration_course_options($conn) : [];
$defaultCenterId = $conn ? irme_student_default_center_id($conn) : 0;

$isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
$isApplicationPost = $isPost && (isset($_POST['application_submit']) || isset($_POST['submit']));
$regCsrf = irme_student_reg_csrf();
$otpStep = false;
$pendingApply = irme_student_apply_pending();

if ($isPost && isset($_POST['resend_apply_otp'])) {
    $pendingApply = irme_student_apply_pending();
    if (!$pendingApply || !irme_student_reg_csrf_ok((string) ($_POST['csrf_token'] ?? ''))) {
        $formMessage = 'Please start the application again.';
        $formMessageType = 'error';
    } elseif (!irme_student_form_rate_ok('apply_otp_resend', 4, 900)) {
        $formMessage = 'Too many codes were requested. Please wait a few minutes.';
        $formMessageType = 'error';
        $otpStep = true;
    } elseif (!irme_student_send_apply_otp((string) ($pendingApply['email'] ?? ''), (string) ($pendingApply['name'] ?? ''))) {
        $formMessage = 'Unable to send the email code right now. Please try again.';
        $formMessageType = 'error';
        $otpStep = true;
    } else {
        $formMessage = 'A new code was sent to your email.';
        $formMessageType = 'success';
        $otpStep = true;
        $pendingApply = irme_student_apply_pending();
    }
} elseif ($isPost && isset($_POST['verify_apply_otp'])) {
    $pendingApply = irme_student_apply_pending();
    $otp = preg_replace('/\D+/', '', (string) ($_POST['otp'] ?? '')) ?? '';
    if (!$pendingApply || !irme_student_reg_csrf_ok((string) ($_POST['csrf_token'] ?? ''))) {
        $formMessage = 'Please start the application again.';
        $formMessageType = 'error';
    } elseif ((int) ($pendingApply['otp_expires'] ?? 0) < time()) {
        unset($_SESSION['irme_student_apply']);
        $formMessage = 'That code has expired. Please submit the application again.';
        $formMessageType = 'error';
    } elseif ((int) ($pendingApply['otp_attempts'] ?? 0) >= 5) {
        unset($_SESSION['irme_student_apply']);
        $formMessage = 'Too many incorrect codes. Please submit the application again.';
        $formMessageType = 'error';
    } elseif (strlen($otp) !== 6 || !password_verify($otp, (string) ($pendingApply['otp_hash'] ?? ''))) {
        $pendingApply['otp_attempts'] = (int) ($pendingApply['otp_attempts'] ?? 0) + 1;
        $_SESSION['irme_student_apply'] = $pendingApply;
        $formMessage = 'Incorrect code. Please try again.';
        $formMessageType = 'error';
        $otpStep = true;
    } else {
        $isApplicationPost = true;
        $_POST = array_merge($_POST, is_array($pendingApply['fields'] ?? null) ? $pendingApply['fields'] : []);
        $_POST['application_submit'] = '1';
        $_POST['email_verified'] = '1';
    }
} elseif (!$isPost && isset($_GET['verify']) && is_array($pendingApply) && !empty($pendingApply['otp_hash'])) {
    $otpStep = true;
}

if ($isPost && empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    $formMessage = 'Upload too large for the server. Keep each file under 1 MB (photo under 200 KB) and try again. If this persists, ask your host to increase post_max_size and upload_max_filesize in PHP.';
    $formMessageType = 'error';
} elseif ($isApplicationPost) {
    if (!$conn) {
        $formMessage = 'Database connection failed. Please start MySQL in XAMPP and try again.';
        $formMessageType = 'error';
        error_log('[students.php] Application POST failed: no database connection.');
    } else {
    $errors = [];

    $centerid = $conn ? irme_student_default_center_id($conn) : 0;
    $courseid = (int) ($_POST['courseid'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $fathername = trim($_POST['fathername'] ?? '');
    $age = trim($_POST['age'] ?? '');
    $mobile = preg_replace('/\s+/', '', trim($_POST['phone'] ?? ''));
    $email = trim($_POST['email'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $qualification = trim($_POST['qualification'] ?? '');
    $pin = preg_replace('/\D+/', '', trim($_POST['pin'] ?? '')) ?? '';
    $state = trim($_POST['state'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $town = trim($_POST['town'] ?? '');
    if ($town === '__other__') {
        $town = trim($_POST['town_other'] ?? '');
    }
    $street = trim($_POST['street'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $pan = strtoupper(preg_replace('/\s+/', '', trim($_POST['pan'] ?? '')));
    $aadhar = preg_replace('/\s+/', '', trim($_POST['aadhar'] ?? ''));
    $emailVerified = !empty($_POST['email_verified']);

    if (!$emailVerified) {
        if (!irme_student_reg_csrf_ok((string) ($_POST['csrf_token'] ?? ''))) {
            $errors[] = 'Security check failed. Please refresh the page and try again.';
        }
        if (trim((string) ($_POST['irme_hp_extra'] ?? '')) !== '') {
            irme_student_set_flash('error', 'Please refresh this page and submit the application again.');
            irme_student_redirect('students.php');
        }
        if (!irme_student_form_rate_ok('apply_submit', 5, 3600)) {
            $errors[] = 'Too many applications were submitted from this connection. Please wait and try again.';
        }
    }

    if (!irme_student_valid_person_name($name)) {
        $errors[] = 'Please enter a valid name using letters only.';
    }
    if (!irme_student_valid_person_name($fathername)) {
        $errors[] = 'Please enter a valid father\'s or guardian\'s name using letters only.';
    }
    if ($centerid < 1) {
        $errors[] = 'Institute center is not configured. Please contact ' . IRME_STUDENT_CONTACT_EMAIL . '.';
    }
    if ($courseid < 1) {
        $errors[] = 'Please select a course.';
    }
    if ($age === '') {
        $errors[] = 'Date of birth is required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!irme_validate_mobile($mobile)) {
        $errors[] = 'Please enter a valid 10-digit mobile number.';
    }
    if ($gender === '') {
        $errors[] = 'Please select gender.';
    }
    if ($qualification === '') {
        $errors[] = 'Qualification is required.';
    }
    if ($street === '' || strlen($street) < 5) {
        $errors[] = 'Please enter your house number and street.';
    }
    if ($town === '' || strlen($town) < 2) {
        $errors[] = 'Please select or enter your town, village, or locality.';
    }
    $pinLookup = irme_student_lookup_pincode($pin);
    if (!$pinLookup['ok']) {
        $errors[] = $pinLookup['error'];
    } else {
        $state = $pinLookup['state'];
        $district = $pinLookup['district'];
        $address = irme_student_compose_address($street, $town, $district, $state, $pin);
    }
    if ($pan !== '' && !irme_validate_pan($pan)) {
        $errors[] = 'Please enter a valid PAN number (e.g. ABCDE1234F) or leave it blank.';
    }
    if (!irme_validate_aadhar($aadhar)) {
        $errors[] = 'Please enter a valid 12-digit Aadhaar number.';
    }

    $uploads = [];
    $uploadMap = [
        'photo'   => ['dir' => $siteRoot . '/simg/header', 'ext' => IRME_STUDENT_PHOTO_EXTENSIONS, 'max' => IRME_STUDENT_PHOTO_MAX_BYTES, 'required' => true],
        'pan_doc' => ['dir' => $siteRoot . '/simg/pan', 'ext' => IRME_STUDENT_DOC_EXTENSIONS, 'max' => IRME_STUDENT_DOC_MAX_BYTES, 'required' => false],
        'image'   => ['dir' => $siteRoot . '/simg/image1', 'ext' => IRME_STUDENT_DOC_EXTENSIONS, 'max' => IRME_STUDENT_DOC_MAX_BYTES, 'required' => true],
        'image1'  => ['dir' => $siteRoot . '/simg/image2', 'ext' => IRME_STUDENT_DOC_EXTENSIONS, 'max' => IRME_STUDENT_DOC_MAX_BYTES, 'required' => true],
        'image2'  => ['dir' => $siteRoot . '/simg/image3', 'ext' => IRME_STUDENT_DOC_EXTENSIONS, 'max' => IRME_STUDENT_DOC_MAX_BYTES, 'required' => false],
        'image3'  => ['dir' => $siteRoot . '/simg/image4', 'ext' => IRME_STUDENT_DOC_EXTENSIONS, 'max' => IRME_STUDENT_DOC_MAX_BYTES, 'required' => false],
    ];

    $pendingUploadDir = irme_student_pending_upload_dir();
    if ($emailVerified) {
        $pendingApply = irme_student_apply_pending();
        $uploads = is_array($pendingApply['uploads'] ?? null) ? $pendingApply['uploads'] : [];
        foreach ($uploadMap as $field => $cfg) {
            if (!empty($cfg['required']) && empty($uploads[$field])) {
                $errors[] = 'Please upload the required documents again.';
                break;
            }
        }
    } elseif (empty($errors)) {
        foreach ($uploadMap as $field => $cfg) {
            $file = $_FILES[$field] ?? ['name' => '', 'error' => UPLOAD_ERR_NO_FILE];
            $result = irme_student_upload_file($file, $pendingUploadDir, $cfg['ext'], $cfg['max'], $cfg['required']);
            if (!$result['ok']) {
                $errors[] = $result['error'];
            } else {
                $uploads[$field] = $result['filename'] ?? '';
            }
        }
    }

    $course_query = mysqli_query($conn, 'SELECT coursename FROM course WHERE id = ' . (int) $courseid . ' LIMIT 1');
    $course_data = $course_query ? mysqli_fetch_assoc($course_query) : null;
    $course = $course_data['coursename'] ?? '';

    if (empty($errors)) {
        $dupRow = irme_student_duplicate_application($conn, $email, $mobile, (int) $courseid);
        if (is_array($dupRow)) {
            if ($dupRow['application_status'] === 'pending') {
                if (($dupRow['registration_fee_status'] ?? 'pending') !== 'paid') {
                    $payUrl = irme_student_registration_pay_url((int) $dupRow['id'], (string) $dupRow['email']);
                    irme_student_set_flash('success', 'You already have a saved application. Please pay the ₹' . (int) IRME_STUDENT_REG_FEE_INR . ' registration fee to continue.');
                    irme_student_redirect($payUrl);
                }
                $errors[] = 'You already have a pending application for this course awaiting institute verification.';
            } else {
                $errors[] = 'You are already registered for this course.';
            }
        }
    }

    if (empty($errors) && !$emailVerified) {
        $_SESSION['irme_student_apply'] = [
            'email' => $email,
            'name' => $name,
            'fields' => [
                'courseid' => (string) $courseid,
                'name' => $name,
                'fathername' => $fathername,
                'age' => $age,
                'phone' => $mobile,
                'email' => $email,
                'gender' => $gender,
                'qualification' => $qualification,
                'pin' => $pin,
                'state' => $state,
                'district' => $district,
                'town' => $town,
                'street' => $street,
                'pan' => $pan,
                'aadhar' => $aadhar,
            ],
            'uploads' => $uploads,
        ];
        if (!irme_student_send_apply_otp($email, $name)) {
            $formMessage = 'Unable to send the email code right now. Please try again.';
            $formMessageType = 'error';
        } else {
            irme_student_redirect('students.php?verify=1');
        }
    } elseif (empty($errors)) {
        $finalized = irme_student_finalize_pending_uploads($uploads, $uploadMap);
        if (!$finalized['ok']) {
            $errors[] = $finalized['error'];
            $formMessage = implode(' ', $errors);
            $formMessageType = 'error';
        } else {
        $uploads = $finalized['uploads'];
        $esc = static function ($v) use ($conn) {
            return mysqli_real_escape_string($conn, $v);
        };

        $sql = "INSERT INTO students SET
            centerid = " . (int) $centerid . ",
            courseid = " . (int) $courseid . ",
            username = '',
            password = '',
            name = '" . $esc($name) . "',
            fathername = '" . $esc($fathername) . "',
            phone = '" . $esc($mobile) . "',
            email = '" . $esc($email) . "',
            age = '" . $esc($age) . "',
            gender = '" . $esc($gender) . "',
            qualification = '" . $esc($qualification) . "',
            address = '" . $esc($address) . "',
            pan = '" . $esc($pan) . "',
            aadhar = '" . $esc($aadhar) . "',
            pan_doc = '" . $esc($uploads['pan_doc']) . "',
            photo = '" . $esc($uploads['photo']) . "',
            image = '" . $esc($uploads['image']) . "',
            image1 = '" . $esc($uploads['image1']) . "',
            image2 = '" . $esc($uploads['image2'] ?? '') . "',
            image3 = '" . $esc($uploads['image3'] ?? '') . "',
            status = 0,
            application_status = 'pending',
            registration_fee_status = 'pending',
            amount = " . (int) IRME_STUDENT_REG_FEE_INR . ",
            pay_status = 0,
            created = NOW()";

        if (mysqli_query($conn, $sql)) {
            $studentId = irme_student_resolve_insert_id($conn, $email, $mobile);
            if ($studentId < 1) {
                $formMessage = 'Application could not be confirmed after save. Please contact ' . IRME_STUDENT_CONTACT_EMAIL . '.';
                if (irme_student_is_local_env()) {
                    $formMessage .= ' [Local debug: insert_id missing]';
                }
                $formMessageType = 'error';
                error_log('[students.php] INSERT ok but no student id. SQL error: ' . mysqli_error($conn));
            } else {
                $payUrl = irme_student_registration_pay_url($studentId, $email);
                irme_student_set_flash('success', 'Application saved successfully! Please pay the ₹' . (int) IRME_STUDENT_REG_FEE_INR . ' registration fee to complete your submission.');
                irme_student_queue_mail(static function () use ($email, $name, $course, $payUrl) {
                    irme_send_application_submitted_unpaid_email($email, $name, $course, $payUrl);
                });
                unset($_SESSION['irme_student_apply']);
                irme_student_redirect($payUrl);
            }
        } else {
            $dbErr = mysqli_error($conn);
            error_log('[students.php] INSERT failed: ' . $dbErr);
            $formMessage = 'Could not save your application. Please try again or contact ' . IRME_STUDENT_CONTACT_EMAIL . '.';
            if (irme_student_is_local_env() && $dbErr !== '') {
                $formMessage .= ' (Database: ' . $dbErr . ')';
            }
            $formMessageType = 'error';
        }
        }
    } else {
        $formMessage = implode(' ', $errors);
        $formMessageType = 'error';
    }
    }
}

require_once __DIR__ . '/include/seo_helpers.php';
require_once __DIR__ . '/include/head_assets.php';
if (!isset($BASE_URL) || $BASE_URL === '') {
    $BASE_URL = seo_base_path();
}
$extraHeadTags = '<link rel="stylesheet" href="' . htmlspecialchars($BASE_URL . '/assets/css/student-registration.css?v=' . IRME_CSS_VER, ENT_QUOTES) . '">';
?>
<?php include __DIR__ . '/include/head.php'; ?>
<?php include __DIR__ . '/include/header.php'; ?>

<?php if (empty($otpStep)): ?>
<section class="irme-adm-hero" aria-label="Student admission gateway">
    <div class="irme-adm-hero__mesh" aria-hidden="true"></div>
    <div class="irme-adm-hero__glow irme-adm-hero__glow--a" aria-hidden="true"></div>
    <div class="irme-adm-hero__glow irme-adm-hero__glow--b" aria-hidden="true"></div>

    <div class="container irme-adm-hero__inner">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-6">
                <nav class="irme-adm-hero__crumb" aria-label="Breadcrumb">
                    <a href="<?= htmlspecialchars($BASE_URL ?: '/') ?>">Home</a>
                    <span aria-hidden="true">/</span>
                    <span>Student Registration</span>
                </nav>

                <div class="irme-adm-hero__badge">
                    <i class="fa fa-shield-halved" aria-hidden="true"></i>
                    Official Admission Gateway · IRME Institute
                </div>

                <h1 class="irme-adm-hero__title">
                    Register. Verify.<br>
                    <span class="irme-adm-hero__title-accent">Begin Your Journey.</span>
                </h1>

                <p class="irme-adm-hero__lead">
                    Submit your details and documents online. Pay the <strong>₹<?= (int) IRME_STUDENT_REG_FEE_INR ?> registration fee</strong>.
                    Our admissions team reviews every application and approves eligible candidates with your official registration number.
                </p>

                <div class="irme-adm-hero__cta">
                    <a href="#admission-form" class="irme-adm-hero__btn irme-adm-hero__btn--primary" data-scroll-to="#admission-form">
                        <i class="fa fa-pen-to-square" aria-hidden="true"></i> Start Application
                    </a>
                    <a href="#admission-steps" class="irme-adm-hero__btn irme-adm-hero__btn--ghost" data-scroll-to="#admission-steps">
                        <i class="fa fa-route" aria-hidden="true"></i> How It Works
                    </a>
                </div>

                <ul class="irme-adm-hero__trust">
                    <li><i class="fa fa-lock" aria-hidden="true"></i> Secure Razorpay payment</li>
                    <li><i class="fa fa-file-circle-check" aria-hidden="true"></i> Document verification</li>
                    <li><i class="fa fa-user-check" aria-hidden="true"></i> Admin-approved admission</li>
                </ul>
            </div>

            <div class="col-lg-6">
                <div class="irme-adm-hero__panel" id="admission-steps">
                    <div class="irme-adm-hero__panel-head">
                        <span class="irme-adm-hero__panel-label">Admission pathway</span>
                        <span class="irme-adm-hero__fee-chip">Reg. fee ₹<?= (int) IRME_STUDENT_REG_FEE_INR ?></span>
                    </div>

                    <ol class="irme-adm-steps">
                        <li class="irme-adm-step irme-adm-step--active">
                            <div class="irme-adm-step__icon"><i class="fa fa-clipboard-list" aria-hidden="true"></i></div>
                            <div class="irme-adm-step__body">
                                <strong>Register &amp; submit</strong>
                                <p>Fill the form and upload Aadhaar, PAN, marksheets &amp; photo.</p>
                            </div>
                            <span class="irme-adm-step__num">01</span>
                        </li>
                        <li class="irme-adm-step">
                            <div class="irme-adm-step__icon"><i class="fa fa-indian-rupee-sign" aria-hidden="true"></i></div>
                            <div class="irme-adm-step__body">
                                <strong>Pay registration fee</strong>
                                <p>Complete ₹<?= (int) IRME_STUDENT_REG_FEE_INR ?> online payment to process your application.</p>
                            </div>
                            <span class="irme-adm-step__num">02</span>
                        </li>
                        <li class="irme-adm-step">
                            <div class="irme-adm-step__icon"><i class="fa fa-magnifying-glass" aria-hidden="true"></i></div>
                            <div class="irme-adm-step__body">
                                <strong>IRME admin verifies</strong>
                                <p>Our team reviews your details and uploaded documents carefully.</p>
                            </div>
                            <span class="irme-adm-step__num">03</span>
                        </li>
                        <li class="irme-adm-step">
                            <div class="irme-adm-step__icon"><i class="fa fa-graduation-cap" aria-hidden="true"></i></div>
                            <div class="irme-adm-step__body">
                                <strong>Admission approved</strong>
                                <p>Receive registration number, login credentials &amp; course access.</p>
                            </div>
                            <span class="irme-adm-step__num">04</span>
                        </li>
                    </ol>

                    <a href="#admission-form" class="irme-adm-hero__panel-cta" data-scroll-to="#admission-form">
                        Continue to application form
                        <i class="fa fa-arrow-down" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<section id="contact-page" class="pt-4 pb-120 irme-adm-form-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10">
                <div class="irme-reg-wrap" id="admission-form">
                    <div class="irme-reg-card">
                        <div class="irme-reg-card__head">
                            <?php if (!empty($otpStep)): ?>
                            <h2><i class="fa fa-envelope" aria-hidden="true"></i> Verify your email</h2>
                            <p class="irme-reg-sub">Your details were received. Enter the 6-digit code sent to your email to save the application.</p>
                            <?php else: ?>
                            <h2><i class="fa fa-file-signature" aria-hidden="true"></i> Admission Application Form</h2>
                            <p class="irme-reg-sub">All fields marked <span style="color:#dc3545;">*</span> are required. Documents: PDF, JPG or PNG (max 1 MB).</p>
                            <?php endif; ?>
                        </div>

                        <?php if ($formMessage !== ''): ?>
                        <div id="form-submit-banner" class="irme-reg-alert <?= $formMessageType === 'success' ? 'success' : 'error' ?>" role="alert">
                            <?= htmlspecialchars($formMessage) ?>
                        </div>
                        <?php else: ?>
                        <div id="form-submit-banner" class="irme-reg-alert error" role="alert" hidden></div>
                        <?php endif; ?>

                        <?php if ($otpStep && is_array($pendingApply)): ?>
                        <div class="irme-reg-otp-box" id="irme-student-otp-step">
                            <p class="irme-reg-alert success" role="status">Check your email for the verification code.</p>
                            <p class="irme-reg-sub">We sent a 6-digit code to <strong><?= htmlspecialchars((string) ($pendingApply['email'] ?? '')) ?></strong>. Enter it to save your application.</p>
                            <?php if (!empty($pendingApply['local_otp']) && irme_student_is_local_env()): ?>
                            <p class="irme-reg-hint">Local test code: <strong><?= htmlspecialchars((string) $pendingApply['local_otp']) ?></strong></p>
                            <?php endif; ?>
                            <form method="post" id="irme-student-otp-form">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($regCsrf) ?>">
                                <div class="irme-reg-field">
                                    <label class="irme-reg-label" for="apply-otp">Email code <span class="req">*</span></label>
                                    <input id="apply-otp" name="otp" type="text" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" autocomplete="one-time-code" required>
                                </div>
                                <button type="submit" class="irme-reg-submit" name="verify_apply_otp" value="1">Verify and continue</button>
                            </form>
                            <form method="post" class="mt-3">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($regCsrf) ?>">
                                <button type="submit" class="btn btn-link" name="resend_apply_otp" value="1">Resend code</button>
                            </form>
                            <p class="irme-reg-hint"><a href="students.php">Start the application again</a></p>
                        </div>
                        <?php else: ?>
                        <form method="post" enctype="multipart/form-data" id="irme-student-reg-form" novalidate>
                            <input type="hidden" name="application_submit" value="1">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($regCsrf) ?>">
                            <div class="irme-reg-hp" aria-hidden="true">
                                <label>Leave blank<input type="text" name="irme_hp_extra" value="" tabindex="-1" autocomplete="off"></label>
                            </div>

                            <div class="irme-reg-section" style="border-top:none;padding-top:0;margin-top:0;">
                                <h3><i class="fa fa-user"></i> Personal Details</h3>
                                <div class="row">
                                    <div class="col-md-6 irme-reg-field">
                                        <label class="irme-reg-label">Full Name <span class="req">*</span></label>
                                        <input name="name" type="text" placeholder="As per certificates" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                                        <div class="irme-reg-error">Name is required.</div>
                                    </div>
                                    <div class="col-md-6 irme-reg-field">
                                        <label class="irme-reg-label">Father's Name <span class="req">*</span></label>
                                        <input name="fathername" type="text" placeholder="Father's / Guardian's name" value="<?= htmlspecialchars($_POST['fathername'] ?? '') ?>" required>
                                        <div class="irme-reg-error">Required.</div>
                                    </div>
                                    <div class="col-md-6 irme-reg-field">
                                        <label class="irme-reg-label">Date of Birth <span class="req">*</span></label>
                                        <input name="age" type="date" value="<?= htmlspecialchars($_POST['age'] ?? '') ?>" required>
                                        <div class="irme-reg-error">Required.</div>
                                    </div>
                                    <div class="col-md-6 irme-reg-field">
                                        <label class="irme-reg-label">Gender <span class="req">*</span></label>
                                        <select name="gender" required>
                                            <option value="">Select Gender</option>
                                            <option value="Male" <?= ($_POST['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
                                            <option value="Female" <?= ($_POST['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                                        </select>
                                        <div class="irme-reg-error">Required.</div>
                                    </div>
                                    <div class="col-md-6 irme-reg-field">
                                        <label class="irme-reg-label">Mobile Number <span class="req">*</span></label>
                                        <input name="phone" type="tel" inputmode="numeric" maxlength="10" placeholder="10-digit mobile" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
                                        <div class="irme-reg-error">Enter valid mobile.</div>
                                    </div>
                                    <div class="col-md-6 irme-reg-field">
                                        <label class="irme-reg-label">Email <span class="req">*</span></label>
                                        <input name="email" type="email" placeholder="your@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                                        <div class="irme-reg-error">Valid email required.</div>
                                    </div>
                                    <div class="col-md-6 irme-reg-field">
                                        <label class="irme-reg-label">PAN Number <span class="opt">(Optional)</span></label>
                                        <input name="pan" type="text" maxlength="10" placeholder="ABCDE1234F" value="<?= htmlspecialchars($_POST['pan'] ?? '') ?>" style="text-transform:uppercase;">
                                        <div class="irme-reg-hint">Format: 5 letters + 4 digits + 1 letter</div>
                                        <div class="irme-reg-error">Invalid PAN.</div>
                                    </div>
                                    <div class="col-md-6 irme-reg-field">
                                        <label class="irme-reg-label">Aadhaar Number <span class="req">*</span></label>
                                        <input name="aadhar" type="text" inputmode="numeric" maxlength="12" placeholder="12-digit Aadhaar" value="<?= htmlspecialchars($_POST['aadhar'] ?? '') ?>" required>
                                        <div class="irme-reg-error">Invalid Aadhaar.</div>
                                    </div>
                                    <div class="col-md-6 irme-reg-field">
                                        <label class="irme-reg-label">Qualification <span class="req">*</span></label>
                                        <input name="qualification" type="text" placeholder="e.g. 12th Pass, Graduate" value="<?= htmlspecialchars($_POST['qualification'] ?? '') ?>" required>
                                        <div class="irme-reg-error">Required.</div>
                                    </div>
                                    <div class="col-md-4 irme-reg-field">
                                        <label class="irme-reg-label">PIN Code <span class="req">*</span></label>
                                        <input name="pin" id="reg-pin" type="text" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" placeholder="6-digit PIN" value="<?= htmlspecialchars($_POST['pin'] ?? '') ?>" required>
                                        <div class="irme-reg-hint" id="reg-pin-hint">State and district fill automatically from the PIN.</div>
                                        <div class="irme-reg-error">Enter a valid PIN.</div>
                                    </div>
                                    <div class="col-md-4 irme-reg-field">
                                        <label class="irme-reg-label">State <span class="req">*</span></label>
                                        <input name="state" id="reg-state" type="text" readonly placeholder="Filled from PIN" value="<?= htmlspecialchars($_POST['state'] ?? '') ?>" required>
                                        <div class="irme-reg-error">State will fill from the PIN.</div>
                                    </div>
                                    <div class="col-md-4 irme-reg-field">
                                        <label class="irme-reg-label">District <span class="req">*</span></label>
                                        <input name="district" id="reg-district" type="text" readonly placeholder="Filled from PIN" value="<?= htmlspecialchars($_POST['district'] ?? '') ?>" required>
                                        <div class="irme-reg-error">District will fill from the PIN.</div>
                                    </div>
                                    <div class="col-md-6 irme-reg-field">
                                        <label class="irme-reg-label">Town / Village / Locality <span class="req">*</span></label>
                                        <select name="town" id="reg-town" required>
                                            <option value="">Select after entering PIN</option>
                                            <?php if (trim((string) ($_POST['town'] ?? '')) !== ''): ?>
                                            <option value="<?= htmlspecialchars((string) $_POST['town']) ?>" selected><?= htmlspecialchars((string) $_POST['town']) ?></option>
                                            <?php endif; ?>
                                        </select>
                                        <input name="town_other" id="reg-town-other" type="text" placeholder="Type town or village" value="<?= htmlspecialchars($_POST['town_other'] ?? '') ?>" hidden>
                                        <div class="irme-reg-hint">Choose the locality for this PIN. Pick Other if yours is not listed.</div>
                                        <div class="irme-reg-error">Select or enter your locality.</div>
                                    </div>
                                    <div class="col-md-6 irme-reg-field">
                                        <label class="irme-reg-label">House No. / Street <span class="req">*</span></label>
                                        <input name="street" type="text" placeholder="House number, street, landmark" value="<?= htmlspecialchars($_POST['street'] ?? '') ?>" required>
                                        <div class="irme-reg-error">Enter house number and street.</div>
                                    </div>
                                </div>
                            </div>

                            <div class="irme-reg-section">
                                <h3><i class="fa fa-graduation-cap"></i> Course</h3>
                                <div class="row">
                                    <div class="col-md-8 irme-reg-field">
                                        <label class="irme-reg-label">Select Course <span class="req">*</span></label>
                                        <select name="courseid" required>
                                            <option value="0">Select Course</option>
                                            <?php foreach ($registrationCourses as $co): ?>
                                            <option value="<?= (int) $co['id'] ?>" <?= ((int) ($_POST['courseid'] ?? 0) > 0 && (int) ($_POST['courseid'] ?? 0) === (int) $co['id']) ? 'selected' : '' ?>><?= htmlspecialchars($co['coursename']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="irme-reg-hint">Training center: <strong>IRME Institute</strong> (assigned automatically)</div>
                                        <div class="irme-reg-error">Select a course.</div>
                                    </div>
                                </div>
                            </div>

                            <div class="irme-reg-section">
                                <h3><i class="fa fa-file-upload"></i> Document Upload</h3>
                                <p class="irme-reg-hint mb-3">Documents: PDF, JPG or PNG only. Max 1 MB each (photo max 200 KB). Drag & drop or click to upload.</p>
                                <div class="row">
                                    <?php
                                    $docFields = [
                                        ['name' => 'photo', 'label' => 'Passport Size Photo', 'req' => true, 'max' => IRME_STUDENT_PHOTO_MAX_BYTES, 'allowed' => 'jpg,jpeg,png', 'hint' => 'JPG/PNG, max 200 KB, front face color photo'],
                                        ['name' => 'pan_doc', 'label' => 'PAN Card (scan/copy)', 'req' => false, 'max' => IRME_STUDENT_DOC_MAX_BYTES, 'allowed' => 'jpg,jpeg,png,pdf', 'hint' => 'Optional — PDF/JPG/PNG, max 1 MB'],
                                        ['name' => 'image', 'label' => 'Aadhaar Card', 'req' => true, 'max' => IRME_STUDENT_DOC_MAX_BYTES, 'allowed' => 'jpg,jpeg,png,pdf', 'hint' => 'PDF/JPG/PNG, max 1 MB'],
                                        ['name' => 'image1', 'label' => '10th Marksheet / Certificate', 'req' => true, 'max' => IRME_STUDENT_DOC_MAX_BYTES, 'allowed' => 'jpg,jpeg,png,pdf', 'hint' => 'PDF/JPG/PNG, max 1 MB'],
                                        ['name' => 'image2', 'label' => '12th Marksheet / Certificate', 'req' => false, 'max' => IRME_STUDENT_DOC_MAX_BYTES, 'allowed' => 'jpg,jpeg,png,pdf', 'hint' => 'Optional'],
                                        ['name' => 'image3', 'label' => 'UG / Higher Qualification Marksheet', 'req' => false, 'max' => IRME_STUDENT_DOC_MAX_BYTES, 'allowed' => 'jpg,jpeg,png,pdf', 'hint' => 'Optional — final year or other course marksheet'],
                                    ];
                                    foreach ($docFields as $df):
                                    ?>
                                    <div class="col-md-6 irme-reg-field">
                                        <label class="irme-reg-label">
                                            <?= htmlspecialchars($df['label']) ?>
                                            <?php if ($df['req']): ?><span class="req">*</span><?php else: ?><span class="opt">(Optional)</span><?php endif; ?>
                                        </label>
                                        <div class="irme-file-zone" data-required="<?= $df['req'] ? '1' : '0' ?>" data-max-bytes="<?= (int) $df['max'] ?>" data-allowed="<?= htmlspecialchars($df['allowed']) ?>">
                                            <input type="file" name="<?= htmlspecialchars($df['name']) ?>" accept="<?= $df['name'] === 'photo' ? '.jpg,.jpeg,.png,image/jpeg,image/png' : '.jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf' ?>" <?= $df['req'] ? 'required' : '' ?>>
                                            <div class="irme-file-icon"><i class="fa fa-cloud-upload-alt"></i></div>
                                            <div class="irme-file-text">Click or drag file here</div>
                                            <div class="irme-file-status"></div>
                                            <div class="irme-file-name"></div>
                                            <img class="irme-file-preview img-preview" alt="Preview">
                                        </div>
                                        <div class="irme-reg-hint"><?= htmlspecialchars($df['hint']) ?></div>
                                        <div class="irme-reg-error">Invalid or missing file.</div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="irme-reg-submit-wrap">
                                <p class="irme-reg-hint text-center mb-2">Registration fee: <strong>₹<?= (int) IRME_STUDENT_REG_FEE_INR ?></strong> (payable after submitting the form)</p>
                                <button type="submit" class="irme-reg-submit" name="submit">Submit Application</button>
                            </div>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div id="irme-reg-processing" class="irme-reg-processing" hidden aria-live="polite" aria-busy="true">
    <div class="irme-reg-processing__backdrop" aria-hidden="true"></div>
    <div class="irme-reg-processing__panel" role="status">
        <div class="irme-reg-processing__spinner" aria-hidden="true"></div>
        <p class="irme-reg-processing__title">Processing your application</p>
        <p class="irme-reg-processing__status">Preparing upload…</p>
        <div class="irme-reg-processing__bar" aria-hidden="true">
            <div class="irme-reg-processing__bar-fill"></div>
        </div>
        <p class="irme-reg-processing__pct">0%</p>
        <p class="irme-reg-processing__hint">Please wait — do not close or refresh this page while your documents upload.</p>
    </div>
</div>

<?php include __DIR__ . '/include/footer.php'; ?>
<script>window.IRME_BASE_URL = <?= json_encode(rtrim((string) $BASE_URL, '/')) ?>;</script>
<?php if (!empty($otpStep)): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var step = document.getElementById('irme-student-otp-step');
  var input = document.getElementById('apply-otp');
  if (step) step.scrollIntoView({ behavior: 'smooth', block: 'start' });
  if (input) input.focus();
});
</script>
<?php endif; ?>
<script src="<?= htmlspecialchars($BASE_URL . '/assets/js/student-registration.js?v=' . IRME_CSS_VER) ?>"></script>
<?php include __DIR__ . '/include/foot.php'; ?>
