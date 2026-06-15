<?php
// process_form.php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = htmlspecialchars($_POST['name']);
    $mobile = htmlspecialchars($_POST['mobile']);
    $address = htmlspecialchars($_POST['address']);
    $state = htmlspecialchars($_POST['state']);
    $district = htmlspecialchars($_POST['district']);
    $village = htmlspecialchars($_POST['village']);
    $pin = htmlspecialchars($_POST['pin']);
    $qualification = htmlspecialchars($_POST['qualification']);
    $experience = htmlspecialchars($_POST['experience']);
    $remarks = htmlspecialchars($_POST['remarks']);

    if (!empty($name) && !empty($mobile) && !empty($state) && !empty($district) && !empty($village) && !empty($pin)) {
        /* ---- Phase 3A/3B: guarded central lead capture (additive, non-blocking). ----
           Runs ONLY when CENTRAL_LEAD_CAPTURE_ENABLED is true. Independent of the
           email below; any failure is swallowed and logged as a safe code only. ---- */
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
                            '_handler' => 'process_telemedicine_aform',
                            'source' => 'telemedicine_application',
                            'name' => $name,
                            'mobile' => preg_replace('/\D+/', '', (string) $mobile),
                            'course' => 'Telemedicine',
                            'state' => $state,
                            'district' => $district,
                            'city' => $village,
                            'pin_code' => $pin,
                            'qualification' => $qualification,
                            'inquiry_message' => trim((string) $address . "\n" . (string) $experience . "\n" . (string) $remarks),
                            'page_url' => (string) ($_SERVER['HTTP_REFERER'] ?? ''),
                            'referrer_url' => (string) ($_SERVER['HTTP_REFERER'] ?? ''),
                        ]);
                    }
                } catch (\Throwable $clc_e) {
                    @error_log('central_lead_capture hook failed safely: process_telemedicine_aform');
                }
            }
        }
        /* ---- end guarded capture ---- */

        sendEmail('s7037444888@gmail.com', $name, $mobile, $address, $state, $district, $village, $pin, $qualification, $experience, $remarks);
    }
}

// Function to send email using PHPMailer
function sendEmail($toEmail, $name, $mobile, $address, $state, $district, $village, $pin, $qualification, $experience, $remarks) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'srworld.dev2024@gmail.com';
        $mail->Password = 'wyay iwgv efqn eodo'; // Use an app-specific password if 2FA is enabled
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('srworld.dev2024@gmail.com', 'Telemedicine Application');
        $mail->addAddress($toEmail);

        $mail->isHTML(true);
        $mail->Subject = "New Telemedicine Application";
        $mail->Body = "
        <html>
        <body>
            <h2>Telemedicine Application Details</h2>
            <p><strong>Name:</strong> $name</p>
            <p><strong>Mobile:</strong> $mobile</p>
            <p><strong>Address:</strong> $address</p>
            <p><strong>State:</strong> $state</p>
            <p><strong>District:</strong> $district</p>
            <p><strong>Village/Town:</strong> $village</p>
            <p><strong>PIN:</strong> $pin</p>
            <p><strong>Qualification:</strong> $qualification</p>
            <p><strong>Experience:</strong> $experience</p>
            <p><strong>Remarks:</strong> $remarks</p>
        </body>
        </html>";

        $mail->send();
        echo "<script>alert('Your application has been sent successfully!');</script>";
    } catch (Exception $e) {
        echo "<script>alert('Failed to send your application. Please try again later. Error: " . $mail->ErrorInfo . "');</script>";
    }
}
?>
