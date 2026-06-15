<?php
// process_telemedicine_certificate.php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (session_status() === PHP_SESSION_NONE) session_start();
error_log("Telemedicine form hit. METHOD=" . $_SERVER['REQUEST_METHOD']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  error_log("POST keys: " . implode(',', array_keys($_POST)));
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Only run on POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  return;
}


// CSRF validate
if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
  $_SESSION['flash_error'] = "Security check failed. Please refresh and try again.";
  header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
  exit;
}

function clean($v) { return trim((string)$v); }

$name = clean($_POST['name'] ?? '');
$email = clean($_POST['email'] ?? '');
$mobile = clean($_POST['mobile'] ?? '');
$pin = clean($_POST['pin'] ?? '');
$state = clean($_POST['state'] ?? '');
$district = clean($_POST['district'] ?? '');
$qualification = clean($_POST['qualification'] ?? '');
$remarks = clean($_POST['remarks'] ?? '');

// Validation
if ($name === '' || $email === '' || $mobile === '' || $pin === '' || $state === '' || $district === '') {
  $_SESSION['flash_error'] = "Please fill all required fields (Name, Email, Mobile, PIN, State, District).";
  header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
  exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  $_SESSION['flash_error'] = "Please enter a valid email address.";
  header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
  exit;
}
if (!preg_match('/^\d{10}$/', $mobile)) {
  $_SESSION['flash_error'] = "Please enter a valid 10-digit mobile number.";
  header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
  exit;
}
if (!preg_match('/^\d{6}$/', $pin)) {
  $_SESSION['flash_error'] = "Please enter a valid 6-digit PIN code.";
  header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
  exit;
}

/* ---- Phase 3A/3B: guarded central lead capture (additive, non-blocking). ----
   Runs ONLY when CENTRAL_LEAD_CAPTURE_ENABLED is true. Independent of the email
   below; any failure is swallowed and logged as a safe code only. ---- */
if (is_file(__DIR__ . '/include/central_lead_capture.php')) {
    require_once __DIR__ . '/include/central_lead_capture.php';
    if (function_exists('central_lead_capture') && central_lead_capture_enabled()) {
        try {
            $clc_conn = (isset($conn) && $conn instanceof mysqli) ? $conn : null;
            if ($clc_conn === null && is_file(__DIR__ . '/include/config.php')) {
                require_once __DIR__ . '/include/config.php';
                $clc_conn = (isset($conn) && $conn instanceof mysqli) ? $conn : null;
            }
            if ($clc_conn instanceof mysqli) {
                central_lead_capture($clc_conn, [
                    '_handler' => 'process_telemedicine_certificate',
                    'source' => 'telemedicine_certificate',
                    'name' => $name,
                    'mobile' => $mobile,
                    'email' => $email,
                    'course' => 'Telemedicine Certificate',
                    'state' => $state,
                    'district' => $district,
                    'pin_code' => $pin,
                    'qualification' => $qualification,
                    'inquiry_message' => $remarks,
                    'page_url' => (string) ($_SERVER['HTTP_REFERER'] ?? ''),
                    'referrer_url' => (string) ($_SERVER['HTTP_REFERER'] ?? ''),
                ]);
            }
        } catch (\Throwable $clc_e) {
            @error_log('central_lead_capture hook failed safely: process_telemedicine_certificate');
        }
    }
}
/* ---- end guarded capture ---- */

// Load PHPMailer
require __DIR__ . '/PHPMailer/src/Exception.php';
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';

// SMTP config
$SMTP_HOST = 'smtp.gmail.com';
$SMTP_USER = 'srworld.dev2024@gmail.com';
$SMTP_PASS = 'xfvqpprbkqgmackq'; // ✅ App password WITHOUT spaces
$SMTP_PORT = 587;

$TO_EMAIL = 's7037444888@gmail.com';

// Email content
$subject = "New Telemedicine Assistant Application";

$body = "<html><body>";
$body .= "<h2>Application Details - Certificate in Telemedicine Assistant</h2>";
$body .= "<p><strong>Name:</strong> " . htmlspecialchars($name) . "</p>";
$body .= "<p><strong>Email:</strong> " . htmlspecialchars($email) . "</p>";
$body .= "<p><strong>Mobile:</strong> " . htmlspecialchars($mobile) . "</p>";
$body .= "<p><strong>PIN:</strong> " . htmlspecialchars($pin) . "</p>";
$body .= "<p><strong>State:</strong> " . htmlspecialchars($state) . "</p>";
$body .= "<p><strong>District:</strong> " . htmlspecialchars($district) . "</p>";
$body .= "<p><strong>Qualification:</strong> " . htmlspecialchars($qualification) . "</p>";
$body .= "<p><strong>Remarks:</strong><br>" . nl2br(htmlspecialchars($remarks)) . "</p>";
$body .= "</body></html>";

try {
  $mail = new PHPMailer(true);
  $mail->isSMTP();
  $mail->Host = $SMTP_HOST;
  $mail->SMTPAuth = true;
  $mail->Username = $SMTP_USER;
  $mail->Password = $SMTP_PASS;
  $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
  $mail->Port = $SMTP_PORT;

  $mail->setFrom($SMTP_USER, 'IRME Telemedicine Application');
  $mail->addAddress($TO_EMAIL);
  $mail->addReplyTo($email, $name);

  $mail->isHTML(true);
  $mail->Subject = $subject;
  $mail->Body = $body;

  $mail->send();

  // Optional: confirmation to applicant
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
  $confirm->Subject = "We received your application";

  $confirm->Body = "
    <html><body style='font-family:Arial;line-height:1.6;'>
      <h3>Thank you, ".htmlspecialchars($name)."!</h3>
      <p>We have received your application for <b>Certificate in Telemedicine Assistant</b>.</p>
      <p>Our team will contact you shortly on <b>".htmlspecialchars($mobile)."</b>.</p>
      <p style='color:#666;font-size:12px;'>This is an automated message.</p>
    </body></html>
  ";

  $confirm->send();

  $_SESSION['flash_success'] = "Your application has been submitted successfully. We will contact you soon.";

} catch (Exception $e) {
  error_log("TELEMED APP ERROR: " . ($mail->ErrorInfo ?? '') . " | " . $e->getMessage());
  $_SESSION['flash_error'] = "Failed to send right now. Please try again later.";
}
$redirect = $_POST['redirect_to'] ?? $_SERVER['REQUEST_URI'];
header("Location: " . strtok($redirect, '?'));

exit;
