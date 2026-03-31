<?php
// process_enquiry_form.php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (session_status() === PHP_SESSION_NONE) session_start();

if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['submit_enquiry'])) {
  return;
}

if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
  $_SESSION['flash_error'] = "Security check failed. Please refresh and try again.";
  header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
  exit;
}

function clean($v){ return trim((string)$v); }

$name     = clean($_POST['name'] ?? '');
$mobile   = clean($_POST['mobile'] ?? '');
$email    = clean($_POST['email'] ?? '');
$course   = clean($_POST['course'] ?? '');
$message  = clean($_POST['message'] ?? '');
$state    = clean($_POST['state'] ?? '');
$district = clean($_POST['district'] ?? '');
$village  = clean($_POST['village'] ?? '');
$pin      = clean($_POST['pin'] ?? '');

if ($name==='' || $mobile==='' || $email==='' || $course==='' || $state==='' || $district==='' || $village==='' || $pin==='') {
  $_SESSION['flash_error'] = "All required fields must be filled.";
  header("Location: " . strtok($_SERVER["REQUEST_URI"], '?')); exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  $_SESSION['flash_error'] = "Invalid email address.";
  header("Location: " . strtok($_SERVER["REQUEST_URI"], '?')); exit;
}

if (!preg_match('/^\d{10}$/', $mobile)) {
  $_SESSION['flash_error'] = "Invalid 10-digit mobile number.";
  header("Location: " . strtok($_SERVER["REQUEST_URI"], '?')); exit;
}

if (!preg_match('/^\d{6}$/', $pin)) {
  $_SESSION['flash_error'] = "Invalid 6-digit PIN code.";
  header("Location: " . strtok($_SERVER["REQUEST_URI"], '?')); exit;
}

require __DIR__ . '/PHPMailer/src/Exception.php';
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';

// ✅ move these to config/env later
$SMTP_HOST = 'smtp.gmail.com';
$SMTP_USER = 'srworld.dev2024@gmail.com';
$SMTP_PASS = 'xfvq pprb kqgm ackq';
$SMTP_PORT = 587;

$ADMIN_TO = ['s7037444888@gmail.com', 'adeelsadar@gmail.com'];

try {
  $mail = new PHPMailer(true);
  $mail->isSMTP();
  $mail->Host = $SMTP_HOST;
  $mail->SMTPAuth = true;
  $mail->Username = $SMTP_USER;
  $mail->Password = $SMTP_PASS;
  $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
  $mail->Port = $SMTP_PORT;

  $mail->setFrom($SMTP_USER, 'IRME Course Inquiry');
  foreach ($ADMIN_TO as $addr) $mail->addAddress($addr);
  $mail->addReplyTo($email, $name);

  $mail->isHTML(true);
  $mail->Subject = "New Course Inquiry - " . $course;

  $mail->Body = "
  <html><body>
    <h2>New Course Inquiry</h2>
    <p><b>Name:</b> ".htmlspecialchars($name)."</p>
    <p><b>Mobile:</b> ".htmlspecialchars($mobile)."</p>
    <p><b>Email:</b> ".htmlspecialchars($email)."</p>
    <p><b>Course:</b> ".htmlspecialchars($course)."</p>
    <p><b>State:</b> ".htmlspecialchars($state)."</p>
    <p><b>District:</b> ".htmlspecialchars($district)."</p>
    <p><b>Town/Village:</b> ".htmlspecialchars($village)."</p>
    <p><b>PIN:</b> ".htmlspecialchars($pin)."</p>
    <p><b>Message:</b><br>".nl2br(htmlspecialchars($message))."</p>
  </body></html>";

  $mail->send();

  // Optional: send user confirmation (simple)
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
  $confirm->Subject = "We received your inquiry";

  $confirm->Body = "
  <html><body style='font-family:Arial;line-height:1.6;'>
    <h3>Thank you, ".htmlspecialchars($name)."!</h3>
    <p>We have received your inquiry for <b>".htmlspecialchars($course)."</b>.</p>
    <p>Our counsellor will contact you shortly on <b>".htmlspecialchars($mobile)."</b>.</p>
    <p style='color:#666;font-size:12px;'>This is an automated message.</p>
  </body></html>";

  $confirm->send();

  $_SESSION['flash_success'] = "Inquiry submitted successfully. We will contact you soon.";
} catch (Exception $e) {
  $_SESSION['flash_error'] = "Failed to submit inquiry right now. Please try again later.";
}

header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
exit;
