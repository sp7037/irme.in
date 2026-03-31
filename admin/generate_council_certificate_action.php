<?php
include_once("include/config.php");

// Get student_id & course_id
$student_id = $_POST['student_id'] ?? null;
$course_id = $_POST['course_id'] ?? null;

if (!$student_id || !$course_id) {
    echo json_encode(["message" => "Invalid student or course selection."]);
    exit();
}

// Generate unique numbers
$council_reg_no = "IRME" . str_pad(mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);
$certificate_serial_no = "CERT" . str_pad(mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);
$validity_date = date('Y-m-d', strtotime('+5 years'));
$issue_date = date('Y-m-d');

mysqli_query($conn, "INSERT INTO certificate (student_id, course_id, issue_date, certificate_type, council_reg_no, certificate_serial_no, validity_date) 
    VALUES ('$student_id', '$course_id', '$issue_date', 'council', '$council_reg_no', '$certificate_serial_no', '$validity_date')");

echo json_encode(["message" => "Council Certificate generated successfully!"]);
?>
