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
