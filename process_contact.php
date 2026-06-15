<?php
// process_contact.php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (session_status() === PHP_SESSION_NONE) session_start();

// -------------------------
// Logging
// -------------------------
$LOG_DIR  = __DIR__ . '/logs';
$LOG_FILE = $LOG_DIR . '/contact_mail.log';
if (!is_dir($LOG_DIR)) { @mkdir($LOG_DIR, 0755, true); }

function contact_log($msg) {
    global $LOG_FILE;
    @file_put_contents($LOG_FILE, '['.date('Y-m-d H:i:s').'] '.$msg.PHP_EOL, FILE_APPEND);
}

// -------------------------
// CSRF token
// -------------------------
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// -------------------------
// Captcha generate (GET)
// -------------------------
if (empty($_SESSION['cap_a']) || empty($_SESSION['cap_b']) || empty($_SESSION['cap_op'])) {
  $_SESSION['cap_a']  = random_int(2, 9);
  $_SESSION['cap_b']  = random_int(1, 9);
  $_SESSION['cap_op'] = (random_int(0, 1) === 0) ? '+' : '*';
}

function clean($v){ return trim((string)$v); }
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function flash_success($msg){ $_SESSION['flash_success'] = $msg; }
function flash_error($msg){ $_SESSION['flash_error'] = $msg; }

function redirect_back() {
  $to = $_POST['redirect_to'] ?? '';
  if (!$to) $to = strtok($_SERVER["REQUEST_URI"], '?');
  header("Location: " . $to);
  exit;
}

// Only run on POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  return;
}

// Optional: require a hidden flag so we only process this form
if (empty($_POST['submit_contact'])) {
  return;
}

// CSRF validate
if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
  flash_error("Security check failed. Please refresh and try again.");
  contact_log("CSRF failed | IP=" . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
  redirect_back();
}

// Captcha validate
$cap = clean($_POST['captcha_answer'] ?? '');
$a = (int)($_SESSION['cap_a'] ?? 0);
$b = (int)($_SESSION['cap_b'] ?? 0);
$op = $_SESSION['cap_op'] ?? '+';
$expected = ($op === '*') ? ($a * $b) : ($a + $b);

if ($cap === '' || !ctype_digit($cap) || (int)$cap !== $expected) {
  flash_error("Captcha answer is incorrect. Please try again.");
  contact_log("Captcha failed | expected=$expected got=$cap | IP=" . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
  unset($_SESSION['cap_a'], $_SESSION['cap_b'], $_SESSION['cap_op']);
  redirect_back();
}

// Inputs
$name    = clean($_POST['name'] ?? '');
$email   = clean($_POST['email'] ?? '');
$subject = clean($_POST['subject'] ?? '');
$phone   = clean($_POST['phone'] ?? '');
$message = clean($_POST['message'] ?? '');

if ($name==='' || $email==='' || $subject==='' || $phone==='' || $message==='') {
  flash_error("Please fill all required fields.");
  contact_log("Validation fail empty fields | IP=" . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
  redirect_back();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  flash_error("Invalid email address.");
  contact_log("Invalid email $email | IP=" . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
  redirect_back();
}

// Optional DB save (if $conn exists)
// if (isset($conn) && $conn && !mysqli_connect_errno()) {
//   $ne = mysqli_real_escape_string($conn, $name);
//   $ee = mysqli_real_escape_string($conn, $email);
//   $pe = mysqli_real_escape_string($conn, $phone);
//   $se = mysqli_real_escape_string($conn, $subject);
//   $me = mysqli_real_escape_string($conn, $message);

//   $q = "INSERT INTO enquiries (name,email,phone,subject,message,created_at)
//         VALUES ('$ne','$ee','$pe','$se','$me',NOW())";
//   if (!mysqli_query($conn, $q)) {
//     contact_log("DB insert failed: " . mysqli_error($conn));
//   }
// }
if (isset($conn) && $conn && !mysqli_connect_errno()) {

    // Check if table exists first
    $tableCheck = mysqli_query($conn, "SHOW TABLES LIKE 'enquiries'");

    if ($tableCheck && mysqli_num_rows($tableCheck) > 0) {

        $ne = mysqli_real_escape_string($conn, $name);
        $ee = mysqli_real_escape_string($conn, $email);
        $pe = mysqli_real_escape_string($conn, $phone);
        $se = mysqli_real_escape_string($conn, $subject);
        $me = mysqli_real_escape_string($conn, $message);

        $q = "INSERT INTO enquiries (name,email,phone,subject,message,created_at)
              VALUES ('$ne','$ee','$pe','$se','$me',NOW())";

        if (!mysqli_query($conn, $q)) {
            contact_log("DB insert failed: " . mysqli_error($conn));
        }

    } else {
        // Table missing → log it, but DO NOT crash
        contact_log("DB table 'enquiries' not found. Skipping DB save.");
    }
}

/* ---- Phase 3A/3B: guarded central lead capture (additive, non-blocking). ----
   Runs ONLY when CENTRAL_LEAD_CAPTURE_ENABLED is true. Never blocks the email
   flow below; any failure is swallowed and logged as a safe code only. ---- */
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
                    '_handler' => 'process_contact',
                    'source' => 'contact',
                    'name' => $name,
                    'mobile' => $phone,
                    'email' => $email,
                    'inquiry_message' => ($subject !== '' ? '[' . $subject . '] ' : '') . $message,
                    'page_url' => (string) ($_POST['redirect_to'] ?? ($_SERVER['HTTP_REFERER'] ?? '')),
                    'referrer_url' => (string) ($_SERVER['HTTP_REFERER'] ?? ''),
                ]);
            }
        } catch (\Throwable $clc_e) {
            @error_log('central_lead_capture hook failed safely: process_contact');
        }
    }
}
/* ---- end guarded capture ---- */

// -------------------------
// PHPMailer load (YOUR PATH)
// -------------------------
$ex = __DIR__ . '/PHPMailer/src/Exception.php';
$ph = __DIR__ . '/PHPMailer/src/PHPMailer.php';
$st = __DIR__ . '/PHPMailer/src/SMTP.php';

if (!file_exists($ex) || !file_exists($ph) || !file_exists($st)) {
  contact_log("PHPMailer missing: " . json_encode([
    "Exception" => file_exists($ex),
    "PHPMailer" => file_exists($ph),
    "SMTP" => file_exists($st),
  ]));
  flash_error("Server mail library missing. Please contact admin.");
  redirect_back();
}

require_once $ex;
require_once $ph;
require_once $st;

// -------------------------
// SMTP config (edit if needed)
// -------------------------
$SMTP_HOST = 'smtp.gmail.com';
$SMTP_USER = 'srworld.dev2024@gmail.com';
$SMTP_PASS = 'xfvqpprbkqgmackq'; // app password
$SMTP_PORT = 587;

$TO_EMAIL  = 's7037444888@gmail.com';
$SITE_NAME = 'IRME.in';

// Email bodies
$adminBody = "
  <h3>New Contact Enquiry ($SITE_NAME)</h3>
  <p><b>Name:</b> ".h($name)."</p>
  <p><b>Email:</b> ".h($email)."</p>
  <p><b>Phone:</b> ".h($phone)."</p>
  <p><b>Subject:</b> ".h($subject)."</p>
  <p><b>Message:</b><br>".nl2br(h($message))."</p>
  <hr>
  <p><small>IP: ".h($_SERVER['REMOTE_ADDR'] ?? '')."</small></p>
";

$userBody = "
  <p>Dear ".h($name).",</p>
  <p>Thank you for contacting <b>$SITE_NAME</b>. We have received your message and will respond soon.</p>
  <p><b>Subject:</b> ".h($subject)."</p>
  <p><b>Your Message:</b><br>".nl2br(h($message))."</p>
  <br>
  <p>Regards,<br>$SITE_NAME Team</p>
";

$adminSent = false;
$userSent  = false;

try {
  // Admin email
  $mail = new PHPMailer(true);
  $mail->isSMTP();
  $mail->Host       = $SMTP_HOST;
  $mail->SMTPAuth   = true;
  $mail->Username   = $SMTP_USER;
  $mail->Password   = $SMTP_PASS;
  $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
  $mail->Port       = $SMTP_PORT;

  $mail->setFrom($SMTP_USER, $SITE_NAME);
  $mail->addAddress($TO_EMAIL);
  $mail->addReplyTo($email, $name);

  $mail->isHTML(true);
  $mail->Subject = "Contact Enquiry: " . $subject;
  $mail->Body    = $adminBody;

  $mail->send();
  $adminSent = true;
  contact_log("Admin mail sent OK | from=$email to=$TO_EMAIL");

  // User confirmation email
  $mail2 = new PHPMailer(true);
  $mail2->isSMTP();
  $mail2->Host       = $SMTP_HOST;
  $mail2->SMTPAuth   = true;
  $mail2->Username   = $SMTP_USER;
  $mail2->Password   = $SMTP_PASS;
  $mail2->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
  $mail2->Port       = $SMTP_PORT;

  $mail2->setFrom($SMTP_USER, $SITE_NAME);
  $mail2->addAddress($email, $name);

  $mail2->isHTML(true);
  $mail2->Subject = "We received your message - $SITE_NAME";
  $mail2->Body    = $userBody;

  $mail2->send();
  $userSent = true;
  contact_log("User confirmation sent OK | to=$email");

} catch (Exception $e) {
  contact_log("EMAIL FAIL: " . $e->getMessage());
}

if ($adminSent) {
  $msg = "Thank you, $name! Your message has been sent successfully.";
  if (!$userSent) $msg .= " (Confirmation email could not be delivered.)";
  flash_success($msg);
} else {
  flash_error("Sorry, your message could not be sent right now. Please try again later.");
}

// regenerate captcha after submit
unset($_SESSION['cap_a'], $_SESSION['cap_b'], $_SESSION['cap_op']);

redirect_back();
