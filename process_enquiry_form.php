<?php
// process_enquiry_form.php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/include/lead_study_mode.php';
require_once __DIR__ . '/include/enquiry_form_helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['submit_enquiry'])) {
    return;
}

$formData = enquiry_form_collect_from_post();

if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    enquiry_form_fail('Security check failed. Please refresh and try again.', $formData, array_keys($formData));
}

$name = $formData['name'];
$mobile = $formData['mobile'];
$email = $formData['email'];
$course = $formData['course'];
$studyMode = $formData['study_mode'];
$message = $formData['message'];
$state = $formData['state'];
$district = $formData['district'];
$village = $formData['village'];
$pin = $formData['pin'];

$missingFields = enquiry_form_invalid_fields_for_data($formData);
if ($missingFields !== []) {
    enquiry_form_fail('All required fields must be filled. Please complete the highlighted fields.', $formData, $missingFields);
}

if (!irme_study_mode_is_valid($studyMode)) {
    enquiry_form_fail('Please select a valid preferred study mode.', $formData, ['study_mode']);
}

$allowedCourses = irme_fetch_form_course_names();
if ($allowedCourses !== [] && !in_array($course, $allowedCourses, true)) {
    enquiry_form_fail('Please select a valid course from the list.', $formData, ['course']);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    enquiry_form_fail('Invalid email address.', $formData, ['email']);
}

if (!preg_match('/^\d{10}$/', $mobile)) {
    enquiry_form_fail('Invalid 10-digit mobile number.', $formData, ['mobile']);
}

if (!preg_match('/^\d{6}$/', $pin)) {
    enquiry_form_fail('Invalid 6-digit PIN code.', $formData, ['pin']);
}

$leadBucket = irme_resolve_lead_bucket($course, $studyMode);
$isReferral = $leadBucket === irme_lead_bucket_campus_referral();
$stateLabel = $state !== '' ? $state : 'India';

/* ---- Phase 3A/3B: guarded central lead capture (additive, non-blocking). ----
   Runs ONLY when CENTRAL_LEAD_CAPTURE_ENABLED is true. Independent of SMTP:
   it never blocks or alters the existing email flow, redirects or messages
   below. Any failure is swallowed and logged as a safe code only. ---- */
if (is_file(__DIR__ . '/include/central_lead_capture.php')) {
    if (is_file(__DIR__ . '/include/config.php')) {
        include __DIR__ . '/include/config.php';
    }
    require_once __DIR__ . '/include/central_lead_capture.php';
    if (function_exists('central_lead_capture')) {
        try {
            $clc_conn = (isset($conn) && $conn instanceof mysqli) ? $conn : null;
            if ($clc_conn === null && isset($GLOBALS['conn']) && $GLOBALS['conn'] instanceof mysqli) {
                $clc_conn = $GLOBALS['conn'];
            }
            if ($clc_conn instanceof mysqli) {
                central_lead_capture($clc_conn, [
                    '_handler' => 'process_enquiry_form',
                    'source' => 'main_inquiry',
                    'name' => $name,
                    'mobile' => $mobile,
                    'email' => $email,
                    'course' => $course,
                    'study_mode' => $studyMode,
                    'state' => $state,
                    'district' => $district,
                    'city' => $village,
                    'pin_code' => $pin,
                    'inquiry_message' => $message,
                    'lead_bucket' => $leadBucket,
                    'page_url' => (string) ($_SERVER['HTTP_REFERER'] ?? ''),
                    'referrer_url' => (string) ($_SERVER['HTTP_REFERER'] ?? ''),
                ]);
            } elseif (function_exists('central_lead_local_diagnostic_log')) {
                central_lead_local_diagnostic_log('process_enquiry_form', false, central_lead_capture_enabled(), false, 'no_db', null);
            }
        } catch (\Throwable $clc_e) {
            @error_log('central_lead_capture hook failed safely: process_enquiry_form');
        }
    }
}
/* ---- end guarded capture ---- */

require __DIR__ . '/PHPMailer/src/Exception.php';
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';

// move these to config/env later
$SMTP_HOST = 'smtp.gmail.com';
$SMTP_USER = 'srworld.dev2024@gmail.com';
$SMTP_PASS = 'xfvq pprb kqgm ackq';
$SMTP_PORT = 587;

$ADMIN_TO = ['s7037444888@gmail.com'];

try {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = $SMTP_USER;
    $mail->Password = $SMTP_PASS;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = $SMTP_PORT;

    $mail->setFrom($SMTP_USER, $isReferral ? 'IRME Referral Lead' : 'IRME Course Inquiry');
    foreach ($ADMIN_TO as $addr) {
        $mail->addAddress($addr);
    }
    $mail->addReplyTo($email, $name);

    $mail->isHTML(true);
    if ($isReferral) {
        $mail->Subject = 'REFERRAL LEAD: ' . $course . ' - ' . $stateLabel;
    } else {
        $mail->Subject = 'New Course Inquiry - ' . $course;
    }

    $leadTypeHtml = $isReferral
        ? '<p><b>Lead type:</b> [Campus Partner Referral Lead]</p>'
        : '<p><b>Lead type:</b> Core internal enrollment lead</p>';

    $mail->Body = '
  <html><body>
    <h2>' . ($isReferral ? 'Campus Partner Referral Lead' : 'New Course Inquiry') . '</h2>'
        . $leadTypeHtml
        . '<p><b>Name:</b> ' . htmlspecialchars($name) . '</p>
    <p><b>Mobile:</b> ' . htmlspecialchars($mobile) . '</p>
    <p><b>Email:</b> ' . htmlspecialchars($email) . '</p>
    <p><b>Course:</b> ' . htmlspecialchars($course) . '</p>
    <p><b>Preferred study mode:</b> ' . htmlspecialchars($studyMode) . '</p>
    <p><b>State:</b> ' . htmlspecialchars($state) . '</p>
    <p><b>District:</b> ' . htmlspecialchars($district) . '</p>
    <p><b>Town/Village:</b> ' . htmlspecialchars($village) . '</p>
    <p><b>PIN:</b> ' . htmlspecialchars($pin) . '</p>
    <p><b>Message:</b><br>' . nl2br(htmlspecialchars($message)) . '</p>
  </body></html>';

    $mail->send();

    if (!$isReferral) {
        $confirm = new PHPMailer(true);
        $confirm->isSMTP();
        $confirm->Host = $SMTP_HOST;
        $confirm->SMTPAuth = true;
        $confirm->Username = $SMTP_USER;
        $confirm->Password = $SMTP_PASS;
        $confirm->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $confirm->Port = $SMTP_PORT;

        $confirm->setFrom($SMTP_USER, 'IRME Institute');
        $confirm->addAddress($email);
        $confirm->isHTML(true);
        $confirm->Subject = 'We received your inquiry';

        $confirm->Body = "
  <html><body style='font-family:Arial;line-height:1.6;'>
    <h3>Thank you, " . htmlspecialchars($name) . "!</h3>
    <p>We have received your inquiry for <b>" . htmlspecialchars($course) . "</b>.</p>
    <p>Our counsellor will contact you shortly on <b>" . htmlspecialchars($mobile) . "</b>.</p>
    <p style='color:#666;font-size:12px;'>This is an automated message.</p>
  </body></html>";

        $confirm->send();
    }

    enquiry_form_clear_stash();

    if ($studyMode === irme_study_mode_regular()) {
        header('Location: referral-thankyou.php', true, 303);
        exit;
    }

    $_SESSION['flash_success'] = $isReferral
        ? 'Thank you. Your enquiry has been forwarded for on-campus / partner college matching. Our team will contact you shortly.'
        : 'Inquiry submitted successfully. We will contact you soon.';
} catch (Exception $e) {
    enquiry_form_fail(
        'Failed to submit inquiry right now. Please try again in a moment or WhatsApp us at +91 7037444888.',
        $formData,
        []
    );
}

header('Location: ' . enquiry_form_redirect_url(), true, 303);
exit;
